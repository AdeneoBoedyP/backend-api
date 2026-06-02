<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
}
