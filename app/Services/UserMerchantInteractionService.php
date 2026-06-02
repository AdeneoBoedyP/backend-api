<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class UserMerchantInteractionService
{
    /**
     * @return array<string, mixed>
     */
    public function favoritePayload(User $user): array
    {
        $this->ensureTable('user_favorite_merchants');

        $rows = DB::table('user_favorite_merchants')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get(['merchant_type', 'merchant_id']);

        $items = $rows->map(fn (object $row): array => [
            'type' => (string) $row->merchant_type,
            'merchantId' => (string) $row->merchant_id,
            'key' => $this->favoriteKey((string) $row->merchant_type, (string) $row->merchant_id),
        ])->all();

        return [
            'keys' => array_map(fn (array $row): string => $row['key'], $items),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function toggleFavorite(User $user, array $data, bool $forceDelete = false): array
    {
        $this->ensureTable('user_favorite_merchants');
        $this->ensureTable('merchants');

        $merchantInput = trim((string) ($data['merchant_id'] ?? $data['merchantId'] ?? ''));
        $type = strtolower(trim((string) ($data['type'] ?? '')));
        $action = strtolower(trim((string) ($data['action'] ?? 'toggle')));

        if (! in_array($type, ['laundry', 'catering'], true)) {
            throw new RuntimeException('Tipe merchant tidak valid', 400);
        }

        $merchant = $this->resolveMerchant($merchantInput);
        if (! $merchant) {
            throw new RuntimeException('Merchant tidak ditemukan', 404);
        }

        $merchantId = (string) $merchant->id;
        $merchantType = strtolower((string) ($merchant->merchant_type ?? ''));
        if (in_array($merchantType, ['laundry', 'catering'], true)) {
            $type = $merchantType;
        }

        $exists = DB::table('user_favorite_merchants')
            ->where('user_id', $user->id)
            ->where('merchant_id', $merchantId)
            ->where('merchant_type', $type)
            ->exists();

        $shouldFavorite = ! $forceDelete;
        if (! $forceDelete) {
            $shouldFavorite = match ($action) {
                'add', 'favorite', 'save' => true,
                'remove', 'delete', 'unfavorite' => false,
                default => ! $exists,
            };
        }

        if ($shouldFavorite && ! $exists) {
            DB::table('user_favorite_merchants')->insert([
                'user_id' => $user->id,
                'merchant_id' => $merchantId,
                'merchant_type' => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif (! $shouldFavorite && $exists) {
            DB::table('user_favorite_merchants')
                ->where('user_id', $user->id)
                ->where('merchant_id', $merchantId)
                ->where('merchant_type', $type)
                ->delete();
        }

        return [
            'favorite' => $shouldFavorite,
            'type' => $type,
            'merchantId' => $merchantId,
            'key' => $this->favoriteKey($type, $merchantId),
            'keys' => $this->favoritePayload($user)['keys'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function reviewState(User $user, string $type, string $merchantInput): array
    {
        $merchant = $this->validMerchant($type, $merchantInput);

        return [
            'reviewableProducts' => $this->purchasedProducts((string) $user->id, (string) $merchant->id),
            'myReviews' => $this->myReviews((string) $user->id, (string) $merchant->id),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createReview(User $user, array $data): array
    {
        [$merchant, $productId, $rating, $comment] = $this->normalizeReviewInput($data);
        $userId = (string) $user->id;
        $merchantId = (string) $merchant->id;

        if (! $this->canReviewProduct($userId, $merchantId, $productId)) {
            throw new RuntimeException('Ulasan hanya bisa dikirim setelah produk pernah dibeli dan pesanan selesai', 403);
        }

        if ($this->activeReview($userId, $merchantId, $productId)) {
            throw new RuntimeException('Produk ini sudah pernah Anda ulas. Gunakan edit untuk memperbarui ulasan.', 409);
        }

        $this->ensureTable('merchant_reviews');
        DB::table('merchant_reviews')->insert([
            'merchant_id' => $merchantId,
            'user_id' => $userId,
            'product_id' => $productId,
            'rating' => $rating,
            'comment' => $comment,
            'edit_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->syncPlace($merchant);
        $this->createNotification(
            (string) ($merchant->user_id ?? ''),
            'Ulasan baru diterima',
            ((string) ($user->display_name ?? 'User')).' memberi rating '.$rating.' untuk produk merchant Anda.',
        );

        return $this->reviewState($user, (string) $data['type'], $merchantId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateReview(User $user, array $data): array
    {
        [$merchant, $productId, $rating, $comment] = $this->normalizeReviewInput($data);
        $userId = (string) $user->id;
        $merchantId = (string) $merchant->id;

        if (! $this->canReviewProduct($userId, $merchantId, $productId)) {
            throw new RuntimeException('Ulasan hanya bisa dikirim setelah produk pernah dibeli dan pesanan selesai', 403);
        }

        $existing = $this->activeReview($userId, $merchantId, $productId);
        if (! $existing) {
            throw new RuntimeException('Ulasan aktif tidak ditemukan', 404);
        }
        if ((int) ($existing->edit_count ?? 0) >= 3) {
            throw new RuntimeException('Batas edit ulasan telah tercapai', 403);
        }

        DB::table('merchant_reviews')
            ->where('id', $existing->id)
            ->where('user_id', $userId)
            ->where('merchant_id', $merchantId)
            ->where('product_id', $productId)
            ->whereNull('deleted_at')
            ->update([
                'rating' => $rating,
                'comment' => $comment,
                'updated_at' => now(),
                'edit_count' => DB::raw('edit_count + 1'),
            ]);

        $this->syncPlace($merchant);
        $this->createNotification(
            (string) ($merchant->user_id ?? ''),
            'Ulasan diperbarui',
            ((string) ($user->display_name ?? 'User')).' memberi rating '.$rating.' untuk produk merchant Anda.',
        );

        return $this->reviewState($user, (string) $data['type'], $merchantId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function deleteReview(User $user, array $data): array
    {
        $type = strtolower(trim((string) ($data['type'] ?? '')));
        $merchant = $this->validMerchant($type, trim((string) ($data['merchant_id'] ?? $data['merchantId'] ?? '')));
        $productId = (int) ($data['product_id'] ?? $data['productId'] ?? 0);
        if ($productId <= 0) {
            throw new RuntimeException('Pilih produk yang pernah dibeli', 400);
        }

        $existing = $this->activeReview((string) $user->id, (string) $merchant->id, $productId);
        if (! $existing) {
            throw new RuntimeException('Ulasan aktif tidak ditemukan', 404);
        }

        DB::table('merchant_reviews')
            ->where('id', $existing->id)
            ->where('user_id', $user->id)
            ->where('merchant_id', $merchant->id)
            ->where('product_id', $productId)
            ->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

        $this->syncPlace($merchant);

        return $this->reviewState($user, $type, (string) $merchant->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function receipt(User $user, int $orderId, bool $storeReceipt): array
    {
        foreach (['orders', 'merchants', 'users'] as $table) {
            $this->ensureTable($table);
        }

        $row = DB::table('orders as o')
            ->join('merchants as m', 'm.id', '=', 'o.merchant_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->where('o.id', $orderId)
            ->where('o.user_id', $user->id)
            ->select('o.*', 'm.business_name', 'm.address as merchant_address', 'u.display_name', 'u.email')
            ->first();

        if (! $row) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        $data = [
            'orderId' => (string) $orderId,
            'orderCode' => (string) ($row->order_code ?? ('#'.$orderId)),
            'merchantName' => (string) ($row->business_name ?? ''),
            'merchantAddress' => (string) ($row->merchant_address ?? ''),
            'customerName' => (string) ($row->customer_name ?? $row->display_name ?? ''),
            'customerEmail' => (string) ($row->email ?? ''),
            'serviceType' => (string) ($row->service_type ?? ''),
            'paymentMethod' => (string) ($row->payment_method ?? ''),
            'paymentStatus' => (string) ($row->payment_status ?? ''),
            'totalAmount' => (float) ($row->total_harga ?? 0),
            'createdAt' => isset($row->created_at) ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : date('d/m/Y H:i'),
            'items' => $this->orderItems($orderId),
            'deliveryAddress' => (string) ($row->delivery_address ?? ''),
        ];

        if ($storeReceipt && Schema::hasTable('transaction_receipts')) {
            DB::table('transaction_receipts')->updateOrInsert(
                ['order_id' => $orderId],
                [
                    'id' => (string) Str::uuid(),
                    'receipt_url' => 'receipt://order/'.$orderId,
                    'receipt_type' => 'json',
                    'generated_at' => now(),
                ],
            );
        }

        return $data;
    }

    private function favoriteKey(string $type, string $merchantId): string
    {
        return $type.':'.$merchantId;
    }

    private function validMerchant(string $type, string $merchantInput): object
    {
        if (! in_array($type, ['laundry', 'catering'], true)) {
            throw new RuntimeException('Merchant tidak valid', 400);
        }

        $merchant = $this->resolveMerchant($merchantInput);
        if (! $merchant) {
            throw new RuntimeException('Merchant tidak valid', 400);
        }

        return $merchant;
    }

    private function resolveMerchant(string $id): ?object
    {
        $id = trim($id);
        if ($id === '' || ! Schema::hasTable('merchants')) {
            return null;
        }

        $merchant = DB::table('merchants')->where('id', $id)->first();
        if ($merchant) {
            return $merchant;
        }

        foreach (['laundry_places', 'catering_places'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'merchant_id')) {
                continue;
            }

            $merchantId = DB::table($table)->where('id', $id)->value('merchant_id');
            if ($merchantId) {
                $merchant = DB::table('merchants')->where('id', $merchantId)->first();
                if ($merchant) {
                    return $merchant;
                }
            }
        }

        return null;
    }

    /**
     * @return array{0: object, 1: int, 2: int, 3: string}
     */
    private function normalizeReviewInput(array $data): array
    {
        $type = strtolower(trim((string) ($data['type'] ?? '')));
        $merchant = $this->validMerchant($type, trim((string) ($data['merchant_id'] ?? $data['merchantId'] ?? '')));
        $productId = (int) ($data['product_id'] ?? $data['productId'] ?? 0);
        $rating = (int) ($data['rating'] ?? 0);
        $comment = trim((string) ($data['comment'] ?? ''));

        if ($productId <= 0) {
            throw new RuntimeException('Pilih produk yang pernah dibeli', 400);
        }
        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException('Rating harus 1 sampai 5', 400);
        }
        if ($comment === '') {
            throw new RuntimeException('Komentar wajib diisi', 400);
        }

        return [$merchant, $productId, $rating, $comment];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function purchasedProducts(string $userId, string $merchantId): array
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('order_items') || ! Schema::hasTable('products')) {
            return [];
        }

        return DB::table('orders as o')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->where('o.user_id', $userId)
            ->where('o.merchant_id', $merchantId)
            ->where('o.status', 'done')
            ->distinct()
            ->orderBy('p.nama_produk')
            ->get(['p.id', 'p.nama_produk'])
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'name' => (string) ($row->nama_produk ?? 'Produk'),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function myReviews(string $userId, string $merchantId): array
    {
        if (! Schema::hasTable('merchant_reviews')) {
            return [];
        }

        return DB::table('merchant_reviews as mr')
            ->leftJoin('users as u', 'u.id', '=', 'mr.user_id')
            ->leftJoin('products as p', 'p.id', '=', 'mr.product_id')
            ->where('mr.user_id', $userId)
            ->where('mr.merchant_id', $merchantId)
            ->orderByRaw('COALESCE(mr.deleted_at, mr.updated_at, mr.created_at) DESC')
            ->orderByDesc('mr.id')
            ->get(['mr.*', 'u.display_name', 'p.nama_produk'])
            ->map(fn (object $row): array => $this->reviewPayload($row))
            ->all();
    }

    private function activeReview(string $userId, string $merchantId, int $productId): ?object
    {
        $this->ensureTable('merchant_reviews');

        return DB::table('merchant_reviews')
            ->where('user_id', $userId)
            ->where('merchant_id', $merchantId)
            ->where('product_id', $productId)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();
    }

    private function canReviewProduct(string $userId, string $merchantId, int $productId): bool
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('order_items')) {
            return false;
        }

        return DB::table('orders as o')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->where('o.user_id', $userId)
            ->where('o.merchant_id', $merchantId)
            ->where('o.status', 'done')
            ->where('oi.product_id', $productId)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function reviewPayload(object $row): array
    {
        $editCount = (int) ($row->edit_count ?? 0);

        return [
            'id' => (string) ($row->id ?? ''),
            'merchantId' => (string) ($row->merchant_id ?? ''),
            'productId' => isset($row->product_id) ? (string) $row->product_id : '',
            'productName' => (string) ($row->nama_produk ?? ''),
            'reviewer' => (string) ($row->display_name ?? 'Anda'),
            'rating' => (float) ($row->rating ?? 0),
            'comment' => (string) ($row->comment ?? ''),
            'timeLabel' => isset($row->created_at) ? date('d M Y H:i', strtotime((string) $row->created_at)) : '',
            'createdAt' => (string) ($row->created_at ?? ''),
            'updatedAt' => (string) ($row->updated_at ?? ''),
            'deletedAt' => (string) ($row->deleted_at ?? ''),
            'isDeleted' => ! empty($row->deleted_at),
            'editCount' => $editCount,
            'remainingEditAttempts' => max(0, 3 - $editCount),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orderItems(int $orderId): array
    {
        if (! Schema::hasTable('order_items')) {
            return [];
        }

        return DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->where('oi.order_id', $orderId)
            ->orderBy('oi.id')
            ->get(['oi.product_id', 'oi.qty', 'oi.harga', 'p.nama_produk', 'p.deskripsi'])
            ->map(function (object $item): array {
                $quantity = (int) ($item->qty ?? 0);
                $price = (float) ($item->harga ?? 0);

                return [
                    'product_id' => (string) ($item->product_id ?? ''),
                    'name' => (string) ($item->nama_produk ?? 'Item Pesanan'),
                    'description' => (string) ($item->deskripsi ?? ''),
                    'quantity' => $quantity,
                    'price' => $price,
                    'subtotal' => $quantity * $price,
                ];
            })
            ->all();
    }

    private function syncPlace(object $merchant): void
    {
        $type = strtolower((string) ($merchant->merchant_type ?? 'laundry'));
        $table = $type === 'catering' ? 'catering_places' : 'laundry_places';
        if (! Schema::hasTable($table)) {
            return;
        }

        $rating = 0.0;
        if (Schema::hasTable('merchant_reviews')) {
            $rating = round((float) (DB::table('merchant_reviews')
                ->where('merchant_id', $merchant->id)
                ->whereNull('deleted_at')
                ->avg('rating') ?? 0), 1);
        }

        DB::table($table)
            ->where(function ($query) use ($merchant): void {
                $query->where('merchant_id', $merchant->id)->orWhere('id', $merchant->id);
            })
            ->update(['rating' => $rating]);
    }

    private function createNotification(string $userId, string $title, string $message): void
    {
        if ($userId === '' || ! Schema::hasTable('app_notifications')) {
            return;
        }

        $row = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('app_notifications', 'type')) {
            $row['type'] = 'review';
        }
        if (Schema::hasColumn('app_notifications', 'action_text')) {
            $row['action_text'] = 'Lihat Profil';
        }

        DB::table('app_notifications')->insert($row);
    }

    private function ensureTable(string $table): void
    {
        if (! Schema::hasTable($table)) {
            throw new RuntimeException('Tabel '.$table.' belum tersedia', 500);
        }
    }
}
