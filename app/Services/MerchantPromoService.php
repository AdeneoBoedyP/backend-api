<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MerchantPromoService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function promos(User $user): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensurePromosTable();

        return $this->promoQuery((string) $merchant->id)
            ->get()
            ->map(fn (object $row): array => $this->promoPayload($row))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function promo(User $user, string $id): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensurePromosTable();

        $row = $this->findPromoRow((string) $merchant->id, $id);
        if (! $row) {
            throw new RuntimeException('Promo tidak ditemukan', 404);
        }

        return $this->promoPayload($row);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createPromo(User $user, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensurePromosTable();

        $merchantId = (string) $merchant->id;
        $normalized = $this->normalizeInput($data, $merchantId);
        $now = now();

        $attributes = [
            'merchant_id' => $merchantId,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $this->mergePromoAttributes($attributes, $normalized);

        $promoId = (int) DB::table('merchant_promos')->insertGetId($attributes);

        return $this->finalizeSavedPromo($merchant, (string) $promoId, $normalized['name']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updatePromo(User $user, string $id, array $data): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensurePromosTable();

        $merchantId = (string) $merchant->id;
        $existing = $this->findPromoRow($merchantId, $id);
        if (! $existing) {
            throw new RuntimeException('Promo tidak ditemukan', 404);
        }

        $normalized = $this->normalizeInput($data, $merchantId);
        $attributes = [
            'updated_at' => now(),
        ];
        $this->mergePromoAttributes($attributes, $normalized);

        DB::table('merchant_promos')
            ->where('id', (int) $existing->id)
            ->where('merchant_id', $merchantId)
            ->update($attributes);

        return $this->finalizeSavedPromo($merchant, (string) $existing->id, $normalized['name']);
    }

    /**
     * @return array<string, mixed>
     */
    public function deletePromo(User $user, string $id): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->ensurePromosTable();

        $merchantId = (string) $merchant->id;
        $existing = $this->findPromoRow($merchantId, $id);
        if (! $existing) {
            throw new RuntimeException('Promo tidak ditemukan', 404);
        }

        $update = [
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('merchant_promos', 'is_active')) {
            $update['is_active'] = 0;
        }

        DB::table('merchant_promos')
            ->where('id', (int) $existing->id)
            ->where('merchant_id', $merchantId)
            ->update($update);

        return ['id' => (string) $existing->id];
    }

    /**
     * @return array<string, mixed>
     */
    private function finalizeSavedPromo(object $merchant, string $promoId, string $promoName): array
    {
        $merchantId = (string) $merchant->id;
        $row = $this->findPromoRow($merchantId, $promoId);
        if (! $row) {
            throw new RuntimeException('Promo tidak ditemukan', 404);
        }

        $payload = $this->promoPayload($row);

        if (($payload['status'] ?? '') === 'active') {
            $this->notifyUsersAboutActivePromo($merchant, $promoName);
        }

        return $payload;
    }

    private function notifyUsersAboutActivePromo(object $merchant, string $promoName): void
    {
        if (! Schema::hasTable('app_notifications') || ! Schema::hasTable('users')) {
            return;
        }

        $businessName = trim((string) ($merchant->business_name ?? 'merchant'));
        $title = 'Promo baru dari '.$businessName;
        $message = $promoName.' sudah aktif. Cek produk yang sedang promo sebelum periode berakhir.';
        $now = now();

        $userQuery = DB::table('users');
        if (Schema::hasColumn('users', 'role')) {
            $userQuery->where('role', 'user');
        }

        $userIds = $userQuery->pluck('id');
        foreach ($userIds as $userId) {
            $row = [
                'user_id' => (string) $userId,
                'title' => $title,
                'message' => $message,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (Schema::hasColumn('app_notifications', 'type')) {
                $row['type'] = 'promo';
            }
            if (Schema::hasColumn('app_notifications', 'action_text')) {
                $row['action_text'] = 'Lihat Promo';
            }

            DB::table('app_notifications')->insert($row);
        }
    }

    private function promoQuery(string $merchantId): Builder
    {
        $query = DB::table('merchant_promos as mp')
            ->where('mp.merchant_id', $merchantId)
            ->select('mp.*');

        if (Schema::hasTable('products')) {
            $query->leftJoin('products as p', 'p.id', '=', 'mp.product_id')
                ->addSelect('p.nama_produk');
        }

        if (Schema::hasColumn('merchant_promos', 'is_active')) {
            $query->orderByDesc('mp.is_active');
        }
        if (Schema::hasColumn('merchant_promos', 'end_at')) {
            $query->orderByDesc('mp.end_at');
        }
        $query->orderByDesc('mp.id');

        return $query;
    }

    private function findPromoRow(string $merchantId, string $id): ?object
    {
        return $this->promoQuery($merchantId)
            ->whereRaw('CAST(mp.id AS CHAR) = ?', [$id])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeInput(array $data, string $merchantId): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $productId = trim((string) ($data['product_id'] ?? $data['productId'] ?? ''));
        $discountType = strtolower(trim((string) ($data['discount_type'] ?? $data['discountType'] ?? 'percentage')));
        $discountValue = (float) ($data['discount_value'] ?? $data['discountValue'] ?? 0);
        $minOrder = (float) ($data['min_order_amount'] ?? $data['minOrderAmount'] ?? 0);
        $maxDiscount = (float) ($data['max_discount_amount'] ?? $data['maxDiscountAmount'] ?? 0);
        $startAt = $this->normalizeDate($data['start_at'] ?? $data['startAt'] ?? null);
        $endAt = $this->normalizeDate($data['end_at'] ?? $data['endAt'] ?? null);

        $isActive = 1;
        if (array_key_exists('is_active', $data)) {
            $isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        } elseif (array_key_exists('isActive', $data)) {
            $isActive = filter_var($data['isActive'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        $usageLimit = null;
        if (array_key_exists('usage_limit', $data) && $data['usage_limit'] !== '') {
            $usageLimit = (int) $data['usage_limit'];
        } elseif (array_key_exists('usageLimit', $data) && $data['usageLimit'] !== '') {
            $usageLimit = (int) $data['usageLimit'];
        }

        if ($name === '') {
            throw new RuntimeException('Nama promo wajib diisi', 400);
        }
        if (! in_array($discountType, ['percentage', 'fixed'], true)) {
            throw new RuntimeException('Tipe diskon tidak valid', 400);
        }
        if ($discountValue <= 0) {
            throw new RuntimeException('Nilai promo wajib lebih dari 0', 400);
        }
        if ($discountType === 'percentage' && $discountValue > 35) {
            throw new RuntimeException('Diskon persentase maksimal 35% agar margin merchant tetap aman', 400);
        }
        if ($minOrder <= 0) {
            throw new RuntimeException('Minimal transaksi wajib diisi supaya promo tetap terkendali', 400);
        }
        if ($discountType === 'fixed' && $discountValue > ($minOrder * 0.35)) {
            throw new RuntimeException('Potongan nominal tidak boleh melebihi 35% dari minimal transaksi', 400);
        }
        if ($discountType === 'percentage' && $maxDiscount <= 0) {
            throw new RuntimeException('Batas maksimal diskon wajib diisi untuk promo persentase', 400);
        }
        if ($discountType === 'percentage' && $maxDiscount > ($minOrder * 0.35)) {
            throw new RuntimeException('Batas diskon maksimal terlalu tinggi untuk minimal transaksi tersebut', 400);
        }
        if ($endAt !== null && $startAt !== null && strtotime($endAt) <= strtotime($startAt)) {
            throw new RuntimeException('Tanggal berakhir harus setelah tanggal mulai', 400);
        }

        $product = $this->findPromoProduct($merchantId, $productId !== '' ? $productId : null);
        if ($productId !== '' && ! $product) {
            throw new RuntimeException('Produk promo tidak ditemukan', 404);
        }
        if ($product && $minOrder < (float) ($product->harga ?? 0)) {
            throw new RuntimeException('Minimal transaksi harus setidaknya sama dengan harga produk yang dipilih', 400);
        }

        return [
            'name' => $name,
            'description' => $description,
            'product_id' => $product ? (int) $product->id : null,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'min_order_amount' => $minOrder,
            'max_discount_amount' => $maxDiscount,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'is_active' => $isActive,
            'usage_limit' => $usageLimit,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $normalized
     */
    private function mergePromoAttributes(array &$attributes, array $normalized): void
    {
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'product_id', $normalized['product_id']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'name', $normalized['name']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'description', $normalized['description']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'discount_type', $normalized['discount_type']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'discount_value', $normalized['discount_value']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'min_order_amount', $normalized['min_order_amount']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'max_discount_amount', $normalized['max_discount_amount']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'start_at', $normalized['start_at']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'end_at', $normalized['end_at']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'is_active', $normalized['is_active']);
        $this->assignIfColumnExists($attributes, 'merchant_promos', 'usage_limit', $normalized['usage_limit']);
    }

    private function findPromoProduct(string $merchantId, ?string $productId): ?object
    {
        if ($productId === null || $productId === '' || ! Schema::hasTable('products')) {
            return null;
        }

        $query = DB::table('products')
            ->where('id', $productId)
            ->where('merchant_id', $merchantId);

        if (Schema::hasColumn('products', 'is_active')) {
            $query->where('is_active', 1);
        }

        return $query->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function promoPayload(object $row): array
    {
        $startAtRaw = property_exists($row, 'start_at') ? $row->start_at : null;
        $endAtRaw = property_exists($row, 'end_at') ? $row->end_at : null;
        $isActive = ! Schema::hasColumn('merchant_promos', 'is_active')
            || (int) ($row->is_active ?? 1) === 1;

        $now = now();
        $startAt = $this->parseDateTime($startAtRaw);
        $endAt = $this->parseDateTime($endAtRaw);

        $isLive = $isActive
            && ($startAt === null || $startAt->lte($now))
            && ($endAt === null || $endAt->gte($now));

        if (! $isActive) {
            $status = 'paused';
        } elseif ($isLive) {
            $status = 'active';
        } elseif ($endAt !== null && $endAt->lt($now)) {
            $status = 'expired';
        } else {
            $status = 'scheduled';
        }

        $productName = 'Semua produk';
        if (isset($row->nama_produk) && trim((string) $row->nama_produk) !== '') {
            $productName = (string) $row->nama_produk;
        }

        return [
            'id' => (string) ($row->id ?? ''),
            'merchantId' => (string) ($row->merchant_id ?? ''),
            'productId' => isset($row->product_id) && $row->product_id !== null
                ? (string) $row->product_id
                : '',
            'productName' => $productName,
            'name' => (string) ($row->name ?? ''),
            'description' => (string) ($row->description ?? ''),
            'discountType' => (string) ($row->discount_type ?? 'percentage'),
            'discountValue' => (float) ($row->discount_value ?? 0),
            'minOrderAmount' => (float) ($row->min_order_amount ?? 0),
            'maxDiscountAmount' => (float) ($row->max_discount_amount ?? 0),
            'startAt' => $startAtRaw ? Carbon::parse((string) $startAtRaw)->toAtomString() : null,
            'endAt' => $endAtRaw ? Carbon::parse((string) $endAtRaw)->toAtomString() : null,
            'isActive' => $isActive,
            'status' => $status,
            'usageLimit' => isset($row->usage_limit) ? (int) $row->usage_limit : null,
            'usedCount' => (int) ($row->used_count ?? 0),
        ];
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseDateTime(mixed $value): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assignIfColumnExists(array &$attributes, string $table, string $column, mixed $value): void
    {
        if (Schema::hasColumn($table, $column)) {
            $attributes[$column] = $value;
        }
    }

    private function ensurePromosTable(): void
    {
        if (! Schema::hasTable('merchant_promos')) {
            throw new RuntimeException('Tabel merchant_promos belum tersedia', 500);
        }
    }
}
