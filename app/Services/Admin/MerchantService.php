<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use stdClass;

class MerchantService
{
    public function paginateMerchants(): LengthAwarePaginator
    {
        $search = request('search');

        return DB::table('merchants')
            ->join('users', 'users.id', '=', 'merchants.user_id')
            ->select([
                'merchants.id',
                'merchants.business_name',
                'merchants.merchant_type',
                'merchants.phone',
                'merchants.created_at',
                'users.email',
                'users.display_name',
            ])
            ->selectSub(function ($query) {
                $query->from('products')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('products.merchant_id', 'merchants.id');
            }, 'total_products')
            ->selectSub(function ($query) {
                $query->from('orders')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('orders.merchant_id', 'merchants.id');
            }, 'total_orders')
            ->selectSub(function ($query) {
                $query->from('merchant_reviews')
                    ->selectRaw('AVG(rating)')
                    ->whereColumn('merchant_reviews.merchant_id', 'merchants.id');
            }, 'average_rating')
            ->where('users.role', 'merchant')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('merchants.business_name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%");
                });
            })
            ->latest('merchants.created_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function getMerchant(string $id): stdClass
    {
        return DB::table('merchants')
            ->join('users', 'users.id', '=', 'merchants.user_id')
            ->select([
                'merchants.id',
                'merchants.business_name',
                'merchants.merchant_type',
                'merchants.phone',
                'merchants.address',
                'merchants.created_at',
                'users.email',
                'users.display_name',
            ])
            ->where('users.role', 'merchant')
            ->where('merchants.id', $id)
            ->firstOrFail();
    }

    public function getMerchantStats(string $id): array
    {
        return [
            'totalProducts' => DB::table('products')
                ->where('merchant_id', $id)
                ->count(),

            'totalOrders' => DB::table('orders')
                ->where('merchant_id', $id)
                ->count(),

            'totalRevenue' => DB::table('orders')
                ->where('merchant_id', $id)
                ->sum('total_harga'),

            'activePromos' => DB::table('merchant_promos')
                ->where('merchant_id', $id)
                ->where('is_active', 1)
                ->count(),

            'averageRating' => DB::table('merchant_reviews')
                ->where('merchant_id', $id)
                ->avg('rating'),
        ];
    }

    public function getMerchantProducts(string $id): Collection
    {
        return DB::table('products')
            ->select([
                'nama_produk',
                'harga',
                'created_at',
            ])
            ->where('merchant_id', $id)
            ->latest('created_at')
            ->get();
    }

    public function getMerchantPromos(string $id): Collection
    {
        return DB::table('merchant_promos')
            ->select([
                'name',
                'discount_type',
                'discount_value',
                'is_active',
                'start_at',
                'end_at',
            ])
            ->where('merchant_id', $id)
            ->latest('created_at')
            ->get();
    }

    public function getRecentOrders(string $id): Collection
    {
        return DB::table('orders')
            ->select([
                'id',
                'total_harga',
                'status',
                'payment_status',
                'created_at',
            ])
            ->where('merchant_id', $id)
            ->latest('created_at')
            ->limit(10)
            ->get();
    }

    public function paginateCateringCategories(): LengthAwarePaginator
    {
        $this->ensureCateringCategoryTable();

        $search = request('search');
        $scope = request('scope', 'all');

        return DB::table('catering_package_categories as cpc')
            ->leftJoin('merchants as m', 'm.id', '=', 'cpc.merchant_id')
            ->leftJoin('users as creator', 'creator.id', '=', 'cpc.created_by')
            ->select([
                'cpc.id',
                'cpc.merchant_id',
                'cpc.category_name',
                'cpc.description',
                'cpc.is_active',
                'cpc.scope',
                'cpc.created_at',
                'm.business_name as merchant_name',
                'creator.display_name as created_by_name',
            ])
            ->selectSub(function ($query) {
                $query->from('products')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('products.catering_package_category_id', 'cpc.id');
            }, 'product_usage_count')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('cpc.category_name', 'like', "%{$search}%")
                        ->orWhere('m.business_name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($scope, ['global', 'merchant'], true), function ($query) use ($scope) {
                $query->where('cpc.scope', $scope);
            })
            ->orderByDesc('cpc.is_active')
            ->orderBy('cpc.scope')
            ->orderBy('cpc.category_name')
            ->paginate(10)
            ->withQueryString();
    }

    public function cateringMerchants(): Collection
    {
        return DB::table('merchants')
            ->where('merchant_type', 'catering')
            ->orderBy('business_name')
            ->select(['id', 'business_name'])
            ->get();
    }

    public function getCateringCategory(string $id): stdClass
    {
        $this->ensureCateringCategoryTable();

        return DB::table('catering_package_categories')
            ->where('id', $id)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCateringCategory(array $data, ?string $adminId): string
    {
        $this->ensureCateringCategoryTable();
        [$name, $description, $scope, $merchantId, $isActive] = $this->normalizeCateringCategory($data);
        $this->ensureUniqueCateringCategory($name, $merchantId);

        $id = (string) Str::uuid();
        DB::table('catering_package_categories')->insert([
            'id' => $id,
            'merchant_id' => $merchantId,
            'category_name' => $name,
            'description' => $description,
            'is_active' => $isActive,
            'scope' => $scope,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCateringCategory(string $id, array $data): void
    {
        $this->ensureCateringCategoryTable();
        $this->getCateringCategory($id);
        [$name, $description, $scope, $merchantId, $isActive] = $this->normalizeCateringCategory($data);
        $this->ensureUniqueCateringCategory($name, $merchantId, $id);

        DB::table('catering_package_categories')
            ->where('id', $id)
            ->update([
                'merchant_id' => $merchantId,
                'category_name' => $name,
                'description' => $description,
                'is_active' => $isActive,
                'scope' => $scope,
                'updated_at' => now(),
            ]);
    }

    public function deleteCateringCategory(string $id): bool
    {
        $this->ensureCateringCategoryTable();

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'catering_package_category_id')) {
            $used = DB::table('products')
                ->where('catering_package_category_id', $id)
                ->exists();

            if ($used) {
                return false;
            }
        }

        DB::table('catering_package_categories')
            ->where('id', $id)
            ->delete();

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: ?string, 2: string, 3: ?string, 4: int}
     */
    private function normalizeCateringCategory(array $data): array
    {
        $name = trim((string) ($data['category_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $scope = (string) ($data['scope'] ?? 'global');
        $merchantId = $scope === 'merchant' ? trim((string) ($data['merchant_id'] ?? '')) : null;
        $isActive = array_key_exists('is_active', $data)
            ? (filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
            : 0;

        if ($name === '') {
            throw new RuntimeException('Nama kategori wajib diisi', 400);
        }

        if (! in_array($scope, ['global', 'merchant'], true)) {
            throw new RuntimeException('Scope kategori tidak valid', 400);
        }

        if ($scope === 'merchant') {
            if ($merchantId === '') {
                throw new RuntimeException('Merchant catering wajib dipilih untuk kategori merchant', 400);
            }

            $merchantExists = DB::table('merchants')
                ->where('id', $merchantId)
                ->where('merchant_type', 'catering')
                ->exists();

            if (! $merchantExists) {
                throw new RuntimeException('Merchant catering tidak ditemukan', 404);
            }
        }

        return [$name, $description === '' ? null : $description, $scope, $merchantId, $isActive];
    }

    private function ensureUniqueCateringCategory(string $name, ?string $merchantId, ?string $ignoreId = null): void
    {
        $exists = DB::table('catering_package_categories')
            ->where('category_name', $name)
            ->where(function ($query) use ($merchantId): void {
                $merchantId === null
                    ? $query->whereNull('merchant_id')
                    : $query->where('merchant_id', $merchantId);
            })
            ->when($ignoreId, fn ($query) => $query->where('id', '<>', $ignoreId))
            ->exists();

        if ($exists) {
            throw new RuntimeException('Nama kategori sudah ada pada scope yang sama', 409);
        }
    }

    private function ensureCateringCategoryTable(): void
    {
        if (! Schema::hasTable('catering_package_categories')) {
            throw new RuntimeException('Tabel kategori paket catering belum tersedia.', 500);
        }
    }
}
