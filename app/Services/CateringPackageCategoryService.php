<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class CateringPackageCategoryService
{
    public function __construct(private readonly MerchantContextService $merchantContext)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(User $user): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();

        return DB::table('catering_package_categories')
            ->where(function ($query) use ($merchant): void {
                $query->where('merchant_id', (string) $merchant->id)
                    ->orWhere('scope', 'global')
                    ->orWhereNull('merchant_id');
            })
            ->orderByDesc('is_active')
            ->orderBy('scope')
            ->orderBy('category_name')
            ->get()
            ->map(fn (object $row): array => $this->payload($row))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function create(User $user, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();
        [$name, $description, $isActive] = $this->normalize($data);

        $id = (string) Str::uuid();
        DB::table('catering_package_categories')->insert([
            'id' => $id,
            'merchant_id' => (string) $merchant->id,
            'created_by' => (string) $user->id,
            'scope' => 'merchant',
            'category_name' => $name,
            'description' => $description,
            'is_active' => $isActive,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['id' => $id];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function update(User $user, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();
        $id = trim((string) ($data['id'] ?? ''));
        [$name, $description, $isActive] = $this->normalize($data);

        if ($id === '') {
            throw new RuntimeException('ID dan nama kategori wajib diisi', 400);
        }

        DB::table('catering_package_categories')
            ->where('id', $id)
            ->where('merchant_id', (string) $merchant->id)
            ->update([
                'category_name' => $name,
                'description' => $description,
                'is_active' => $isActive,
                'updated_at' => now(),
            ]);

        return ['id' => $id];
    }

    /**
     * @return array<string, string>
     */
    public function delete(User $user, string $id): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureTable();
        $id = trim($id);
        if ($id === '') {
            throw new RuntimeException('ID kategori wajib diisi', 400);
        }

        DB::table('catering_package_categories')
            ->where('id', $id)
            ->where('merchant_id', (string) $merchant->id)
            ->update([
                'is_active' => 0,
                'updated_at' => now(),
            ]);

        return ['id' => $id];
    }

    /**
     * @return array{0: string, 1: string, 2: int}
     */
    private function normalize(array $data): array
    {
        $name = trim((string) ($data['category_name'] ?? $data['categoryName'] ?? $data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $isActive = ! array_key_exists('is_active', $data) && ! array_key_exists('isActive', $data)
            ? 1
            : (filter_var($data['is_active'] ?? $data['isActive'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0);

        if ($name === '') {
            throw new RuntimeException('Nama kategori wajib diisi', 400);
        }

        return [$name, $description, $isActive];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'categoryName' => (string) ($row->category_name ?? ''),
            'description' => (string) ($row->description ?? ''),
            'isActive' => (int) ($row->is_active ?? 1) === 1,
            'scope' => (string) ($row->scope ?? 'merchant'),
            'createdBy' => (string) ($row->created_by ?? ''),
        ];
    }

    private function ensureTable(): void
    {
        if (! Schema::hasTable('catering_package_categories')) {
            throw new RuntimeException('Tabel kategori belum tersedia. Jalankan migrasi database.', 500);
        }
    }
}
