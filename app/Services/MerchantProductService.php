<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MerchantProductService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function products(User $user, bool $includeInactive = false): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureProductsTable();

        $query = DB::table('products')
            ->where('merchant_id', (string) $merchant->id);

        if (! $includeInactive && Schema::hasColumn('products', 'is_active')) {
            $query->where('is_active', 1);
        }

        $this->applyProductOrdering($query);

        return $query
            ->get()
            ->map(fn (object $row): array => $this->productPayload($row, (string) $merchant->id))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function product(User $user, string $id): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureProductsTable();

        $row = $this->findProductRow((string) $merchant->id, $id);
        if (! $row) {
            throw new RuntimeException('Produk tidak ditemukan', 404);
        }

        return $this->productPayload($row, (string) $merchant->id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createProduct(User $user, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureProductsTable();

        $merchantId = (string) $merchant->id;
        $merchantType = $this->merchantType($merchant);
        $normalized = $this->normalizeInput($data, $merchantType);

        $productId = (int) DB::table('products')->insertGetId(
            $this->buildProductAttributes($merchantId, $merchantType, $normalized, true),
        );

        $this->syncMerchantPlace($merchant);

        $row = $this->findProductRow($merchantId, (string) $productId);
        if (! $row) {
            throw new RuntimeException('Produk tidak ditemukan', 404);
        }

        return $this->productPayload($row, $merchantId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateProduct(User $user, string $id, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureProductsTable();

        $merchantId = (string) $merchant->id;
        $merchantType = $this->merchantType($merchant);

        $existing = $this->findProductRow($merchantId, $id);
        if (! $existing) {
            throw new RuntimeException('Produk tidak ditemukan', 404);
        }

        $normalized = $this->normalizeInput($data, $merchantType);

        DB::table('products')
            ->where('id', (int) $existing->id)
            ->where('merchant_id', $merchantId)
            ->update($this->buildProductAttributes($merchantId, $merchantType, $normalized, false));

        $this->syncMerchantPlace($merchant);

        $row = $this->findProductRow($merchantId, (string) $existing->id);
        if (! $row) {
            throw new RuntimeException('Produk tidak ditemukan', 404);
        }

        return $this->productPayload($row, $merchantId);
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteProduct(User $user, string $id): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensureProductsTable();

        $merchantId = (string) $merchant->id;
        $existing = $this->findProductRow($merchantId, $id);
        if (! $existing) {
            throw new RuntimeException('Produk tidak ditemukan', 404);
        }

        if (Schema::hasColumn('products', 'is_active')) {
            DB::table('products')
                ->where('id', (int) $existing->id)
                ->where('merchant_id', $merchantId)
                ->update([
                    'is_active' => 0,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('products')
                ->where('id', (int) $existing->id)
                ->where('merchant_id', $merchantId)
                ->delete();
        }

        $this->syncMerchantPlace($merchant);

        return ['id' => (string) $existing->id];
    }

    private function findProductRow(string $merchantId, string $id): ?object
    {
        return DB::table('products')
            ->where('merchant_id', $merchantId)
            ->whereRaw('CAST(id AS CHAR) = ?', [$id])
            ->first();
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyProductOrdering($query): void
    {
        if (Schema::hasColumn('products', 'is_active')) {
            $query->orderByDesc('is_active');
        }

        if (Schema::hasColumn('products', 'updated_at')) {
            $query->orderByDesc('updated_at');
        }

        $query->orderByDesc('id');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeInput(array $data, string $merchantType): array
    {
        $name = trim((string) ($data['name'] ?? $data['nama_produk'] ?? ''));
        $description = trim((string) ($data['description'] ?? $data['deskripsi'] ?? ''));
        $price = (float) ($data['price'] ?? $data['harga'] ?? 0);
        $price20Days = (float) ($data['price_20_days'] ?? $data['price20Days'] ?? 0);
        $category = trim((string) ($data['category'] ?? ''));
        $defaultUnit = $merchantType === 'laundry' ? '/kg' : '';
        $unit = trim((string) ($data['unit'] ?? $defaultUnit));
        $imageUrl = trim((string) ($data['image_url'] ?? $data['imageUrl'] ?? ''));

        $isActive = true;
        if (array_key_exists('is_active', $data)) {
            $isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        } elseif (array_key_exists('isActive', $data)) {
            $isActive = filter_var($data['isActive'], FILTER_VALIDATE_BOOLEAN);
        }

        if ($name === '') {
            throw new RuntimeException('Nama layanan/produk wajib diisi', 400);
        }

        if ($price <= 0) {
            throw new RuntimeException('Harga wajib lebih dari 0', 400);
        }

        return [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'price_20_days' => $merchantType === 'catering' ? $price20Days : 0.0,
            'category' => $category,
            'unit' => $unit,
            'image_url' => $imageUrl,
            'is_active' => $isActive ? 1 : 0,
            'service_type' => $merchantType,
            'package_delivery_type' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $normalized
     * @return array<string, mixed>
     */
    private function buildProductAttributes(
        string $merchantId,
        string $merchantType,
        array $normalized,
        bool $isCreate,
    ): array {
        $attributes = [
            'merchant_id' => $merchantId,
            'nama_produk' => $normalized['name'],
            'harga' => $normalized['price'],
        ];

        $this->assignIfColumnExists($attributes, 'deskripsi', $normalized['description']);
        $this->assignIfColumnExists($attributes, 'category', $normalized['category']);
        $this->assignIfColumnExists($attributes, 'unit', $normalized['unit']);
        $this->assignIfColumnExists($attributes, 'image_url', $normalized['image_url']);
        $this->assignIfColumnExists($attributes, 'is_active', $normalized['is_active']);
        $this->assignIfColumnExists($attributes, 'service_type', $normalized['service_type'] ?? $merchantType);
        $this->assignIfColumnExists($attributes, 'price_20_days', $normalized['price_20_days']);
        $this->assignIfColumnExists($attributes, 'package_delivery_type', $normalized['package_delivery_type']);

        $now = now();
        if ($isCreate && Schema::hasColumn('products', 'created_at')) {
            $attributes['created_at'] = $now;
        }
        if (Schema::hasColumn('products', 'updated_at')) {
            $attributes['updated_at'] = $now;
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(object $row, string $merchantId): array
    {
        $price20Days = Schema::hasColumn('products', 'price_20_days') && isset($row->price_20_days)
            ? (float) $row->price_20_days
            : null;

        $isActive = true;
        if (Schema::hasColumn('products', 'is_active')) {
            $isActive = (int) ($row->is_active ?? 1) === 1;
        }

        $serviceType = '';
        if (Schema::hasColumn('products', 'service_type') && isset($row->service_type)) {
            $serviceType = (string) $row->service_type;
        }

        $packageDeliveryType = null;
        if (Schema::hasColumn('products', 'package_delivery_type') && isset($row->package_delivery_type)) {
            $packageDeliveryType = $row->package_delivery_type;
        }

        return [
            'id' => (string) $row->id,
            'merchantId' => (string) ($row->merchant_id ?? $merchantId),
            'name' => (string) ($row->nama_produk ?? ''),
            'description' => (string) ($row->deskripsi ?? ''),
            'price' => (float) ($row->harga ?? 0),
            'price20Days' => $price20Days,
            'category' => Schema::hasColumn('products', 'category') ? (string) ($row->category ?? '') : '',
            'unit' => Schema::hasColumn('products', 'unit') ? (string) ($row->unit ?? '') : '',
            'imageUrl' => Schema::hasColumn('products', 'image_url') ? (string) ($row->image_url ?? '') : '',
            'isActive' => $isActive,
            'serviceType' => $serviceType,
            'packageDeliveryType' => $packageDeliveryType,
        ];
    }

    private function merchantType(object $merchant): string
    {
        $type = strtolower(trim((string) ($merchant->merchant_type ?? 'laundry')));

        return in_array($type, ['laundry', 'catering'], true) ? $type : 'laundry';
    }

    private function assignIfColumnExists(array &$attributes, string $column, mixed $value): void
    {
        if (Schema::hasColumn('products', $column)) {
            $attributes[$column] = $value;
        }
    }

    private function syncMerchantPlace(object $merchant): void
    {
        $type = $this->merchantType($merchant);
        $merchantId = (string) $merchant->id;
        $name = trim((string) ($merchant->business_name ?? 'Merchant'));
        $address = Schema::hasColumn('merchants', 'address')
            ? trim((string) ($merchant->address ?? ''))
            : '';
        $rating = $this->merchantRating($merchantId);
        $image = Schema::hasColumn('merchants', 'photo_url')
            ? (string) ($merchant->photo_url ?? '')
            : '';
        $placeImage = strlen($image) > 60000 ? '' : $image;
        $openTime = Schema::hasColumn('merchants', 'open_time')
            ? (string) ($merchant->open_time ?? '08:00')
            : '08:00';
        $closeTime = Schema::hasColumn('merchants', 'close_time')
            ? (string) ($merchant->close_time ?? '21:00')
            : '21:00';
        $openHours = $openTime . ' - ' . $closeTime;
        $latitude = Schema::hasColumn('merchants', 'latitude') && isset($merchant->latitude)
            ? (float) $merchant->latitude
            : null;
        $longitude = Schema::hasColumn('merchants', 'longitude') && isset($merchant->longitude)
            ? (float) $merchant->longitude
            : null;
        $now = now();

        if ($type === 'laundry' && Schema::hasTable('laundry_places')) {
            $payload = [
                'id' => $merchantId,
                'name' => $name,
                'address' => $address,
                'rating' => $rating,
                'distance_km' => 0,
                'open_hours' => $openHours,
                'merchant_id' => $merchantId,
                'updated_at' => $now,
            ];
            $this->assignPlaceColumn($payload, 'laundry_places', 'image_url', $placeImage);
            $this->assignPlaceColumn($payload, 'laundry_places', 'latitude', $latitude);
            $this->assignPlaceColumn($payload, 'laundry_places', 'longitude', $longitude);
            if (Schema::hasColumn('laundry_places', 'created_at') && ! DB::table('laundry_places')->where('id', $merchantId)->exists()) {
                $payload['created_at'] = $now;
            }
            DB::table('laundry_places')->updateOrInsert(['id' => $merchantId], $payload);
        }

        if ($type === 'catering' && Schema::hasTable('catering_places')) {
            $categories = Schema::hasColumn('merchants', 'service_categories')
                ? $this->merchantCategories($merchant->service_categories ?? null, $type)
                : [];
            $specialty = is_array($categories) ? implode(', ', $categories) : (string) $categories;

            $payload = [
                'id' => $merchantId,
                'name' => $name,
                'address' => $address,
                'specialty' => $specialty,
                'rating' => $rating,
                'distance_km' => 0,
                'min_order_portion' => 1,
                'merchant_id' => $merchantId,
                'updated_at' => $now,
            ];
            $this->assignPlaceColumn($payload, 'catering_places', 'image_url', $placeImage);
            $this->assignPlaceColumn($payload, 'catering_places', 'latitude', $latitude);
            $this->assignPlaceColumn($payload, 'catering_places', 'longitude', $longitude);
            if (Schema::hasColumn('catering_places', 'created_at') && ! DB::table('catering_places')->where('id', $merchantId)->exists()) {
                $payload['created_at'] = $now;
            }
            DB::table('catering_places')->updateOrInsert(['id' => $merchantId], $payload);
        }
    }

    private function assignPlaceColumn(array &$payload, string $table, string $column, mixed $value): void
    {
        if (Schema::hasColumn($table, $column)) {
            $payload[$column] = $value;
        }
    }

    private function merchantRating(string $merchantId): float
    {
        if (! Schema::hasTable('merchant_reviews')) {
            return 0.0;
        }

        $query = DB::table('merchant_reviews')->where('merchant_id', $merchantId);
        if (Schema::hasColumn('merchant_reviews', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $rating = $query->avg('rating');

        return round((float) ($rating ?? 0), 1);
    }

    /**
     * @return array<int, string>|string
     */
    private function merchantCategories(?string $raw, string $type): array|string
    {
        if ($raw === null || trim($raw) === '') {
            return $type === 'laundry'
                ? ['Laundry Kiloan', 'Antar Jemput']
                : ['Paket Bulanan', 'Menu Harian'];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('strval', $decoded)));
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    private function ensureProductsTable(): void
    {
        if (! Schema::hasTable('products')) {
            throw new RuntimeException('Tabel products belum tersedia', 500);
        }
    }
}
