<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MerchantOrderService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function orders(User $user, ?string $statusGroup = null, ?string $search = null): array
    {
        $this->ensureOrderTables();
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->merchantContext->expireFinishedCateringSubscriptions();

        $statusGroup = $this->normalizeStatusGroup($statusGroup);

        return $this->orderQuery((string) $merchant->id, null, $statusGroup, $search)
            ->map(fn (object $row): array => $this->merchantOrderPayload($row))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentOrders(User $user, int $limit = 4): array
    {
        $this->ensureOrderTables();
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->merchantContext->expireFinishedCateringSubscriptions();

        $limit = max(1, $limit);

        return $this->orderQuery((string) $merchant->id, null, null, null, $limit)
            ->map(fn (object $row): array => $this->merchantOrderPayload($row))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function order(User $user, string $id): array
    {
        $this->ensureOrderTables();
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->merchantContext->expireFinishedCateringSubscriptions();

        $row = $this->findMerchantOrderRow((string) $merchant->id, $id);
        if (! $row) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        return $this->merchantOrderPayload($row);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateOrder(User $user, string $id, array $data): array
    {
        $this->ensureOrderTables();
        $merchant = $this->merchantContext->requireMerchant($user);
        $this->merchantContext->expireFinishedCateringSubscriptions();

        $orderId = trim($id);
        if ($orderId === '') {
            $orderId = trim((string) ($data['id'] ?? ''));
        }
        if ($orderId === '') {
            throw new RuntimeException('ID pesanan wajib diisi', 400);
        }

        $current = $this->findMerchantOrderRow((string) $merchant->id, $orderId);
        if (! $current) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        $action = strtolower(trim((string) ($data['action'] ?? '')));
        $status = strtolower(trim((string) ($data['status'] ?? '')));
        $estimatedTime = trim((string) ($data['estimated_time'] ?? $data['estimatedTime'] ?? ''));

        if ($action === 'set_laundry_total') {
            $weightKg = (float) ($data['weight_kg'] ?? $data['weightKg'] ?? 0);
            $totalAmount = (float) ($data['total_amount'] ?? $data['totalAmount'] ?? 0);

            return $this->finalizeLaundryOrder(
                (int) $current->id,
                (string) $merchant->id,
                $weightKg,
                $totalAmount,
                $orderId,
                (string) ($merchant->merchant_type ?? 'laundry'),
            );
        }

        if ($action === 'next') {
            $status = $this->nextStatus(
                (string) ($current->status ?? 'pending'),
                $this->isCateringOrder($current),
            );
        }

        if (($current->status ?? '') === 'pending' &&
            in_array($status, ['accepted', 'processing', 'delivered', 'done'], true) &&
            ! $this->canApprove($current)) {
            throw new RuntimeException(
                'Pembayaran belum masuk. Pesanan non-COD baru bisa di-approve setelah user mengonfirmasi pembayaran.',
                400,
            );
        }

        $isCateringOrder = $this->isCateringOrder($current);
        $allowed = $isCateringOrder
            ? ['pending', 'accepted', 'done']
            : ['pending', 'accepted', 'processing', 'delivered', 'done'];

        if ($status !== '' && ! in_array($status, $allowed, true)) {
            throw new RuntimeException('Status pesanan tidak valid', 400);
        }

        $updates = [];
        if ($status !== '') {
            $updates['status'] = $status;
        }
        if ($estimatedTime !== '' && Schema::hasColumn('orders', 'estimated_time')) {
            $updates['estimated_time'] = $estimatedTime;
        }

        if ($updates === []) {
            throw new RuntimeException('Tidak ada perubahan yang dikirim', 400);
        }

        $updates['updated_at'] = now();

        DB::table('orders')
            ->where('id', (int) $current->id)
            ->where('merchant_id', (string) $merchant->id)
            ->update($updates);

        if (in_array($status, ['accepted', 'processing', 'delivered', 'done'], true) && $isCateringOrder) {
            $this->activateCateringSubscription((int) $current->id);
        }

        $updated = $this->findMerchantOrderRow((string) $merchant->id, $orderId);
        $payload = $this->merchantOrderPayload($updated ?? $current);

        if ($status !== '' && ! empty($current->user_id)) {
            $this->createNotification(
                (string) $current->user_id,
                'Status pesanan diperbarui',
                ($payload['code'] ?? '') . ' sekarang ' . $this->statusLabel($status) . '.',
                'order',
                'Lihat Detail',
                'order:' . (string) ($payload['id'] ?? $current->id),
            );
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function finalizeLaundryOrder(
        int $orderId,
        string $merchantId,
        float $weightKg,
        float $totalAmount,
        string $lookupId,
        string $merchantType,
    ): array {
        if ($weightKg <= 0 || $totalAmount <= 0) {
            throw new RuntimeException('Berat dan total bayar wajib diisi', 400);
        }

        $order = DB::table('orders')
            ->where('id', $orderId)
            ->where('merchant_id', $merchantId)
            ->first();

        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        if (! $this->isLaundryWeighableOrder($order, $merchantType)) {
            throw new RuntimeException('Pesanan laundry tidak ditemukan', 404);
        }

        if (! $this->canSetLaundryTotal($order)) {
            throw new RuntimeException('Total laundry sudah ditetapkan', 400);
        }

        DB::transaction(function () use ($orderId, $merchantId, $weightKg, $totalAmount, $order): void {
            $item = DB::table('order_items')
                ->where('order_id', $orderId)
                ->orderBy('id')
                ->first();

            if ($item) {
                $unitPrice = $weightKg > 0 ? round($totalAmount / $weightKg, 2) : (float) $item->harga;
                $qty = max(1, (int) round($weightKg));
                DB::table('order_items')
                    ->where('id', (int) $item->id)
                    ->update([
                        'qty' => $qty,
                        'harga' => $unitPrice,
                        'updated_at' => now(),
                    ]);
            }

            $methodText = strtolower((string) ($order->payment_method ?? ''));
            $nextPayment = str_contains($methodText, 'cod') || str_contains($methodText, 'cash')
                ? 'cod'
                : 'waiting_payment';

            DB::table('orders')
                ->where('id', $orderId)
                ->where('merchant_id', $merchantId)
                ->update([
                    'total_harga' => $totalAmount,
                    'payment_status' => $nextPayment,
                    'updated_at' => now(),
                ]);

            $orderCode = $this->orderCodeFromId($orderId, $order);
            $userId = (string) ($order->user_id ?? '');
            if ($userId !== '') {
                $amountText = number_format($totalAmount, 0, ',', '.');
                $this->createNotification(
                    $userId,
                    'Total laundry sudah ditetapkan',
                    'Pesanan ' . $orderCode .
                        ' sebesar Rp ' . $amountText . ' siap dibayar. Silakan buka detail pesanan.',
                    'payment',
                    'Bayar sekarang',
                    'order:' . $orderId,
                );
            }
        });

        $row = $this->findMerchantOrderRow($merchantId, $lookupId);
        if (! $row) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        return $this->merchantOrderPayload($row);
    }

    private function findMerchantOrderRow(string $merchantId, string $id): ?object
    {
        return $this->orderQuery($merchantId, $id)->first();
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function orderQuery(
        string $merchantId,
        ?string $id = null,
        ?string $statusGroup = null,
        ?string $search = null,
        int $limit = 0,
    ) {
        $hasUserPhone = Schema::hasColumn('users', 'phone');

        $customerPhoneSelect = $hasUserPhone
            ? 'u.phone as customer_phone'
            : DB::raw("'' as customer_phone");

        $query = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('merchants as m', 'm.id', '=', 'o.merchant_id')
            ->where('o.merchant_id', $merchantId)
            ->select([
                'o.*',
                'u.display_name as customer_name',
                'u.email as customer_email',
                $customerPhoneSelect,
                'm.merchant_type',
            ]);

        if ($id !== null && $id !== '') {
            $query->where(function ($builder) use ($id): void {
                $builder->where('o.id', $id);
                if (Schema::hasColumn('orders', 'order_code')) {
                    $builder->orWhere('o.order_code', $id);
                }
            });
        }

        if ($statusGroup === 'pending') {
            $query->where('o.status', 'pending');
        } elseif ($statusGroup === 'processing') {
            $query->whereIn('o.status', ['accepted', 'processing', 'delivered']);
        } elseif ($statusGroup === 'done') {
            $query->where('o.status', 'done');
        }

        if ($search !== null && trim($search) !== '') {
            $needle = '%' . trim($search) . '%';
            $query->where(function ($builder) use ($needle): void {
                $builder->where('u.display_name', 'like', $needle);
                if (Schema::hasColumn('orders', 'order_code')) {
                    $builder->orWhere('o.order_code', 'like', $needle);
                } else {
                    $builder->orWhere('o.id', 'like', $needle);
                }
            });
        }

        $query->orderByDesc('o.created_at')->orderByDesc('o.id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function merchantOrderPayload(object $row): array
    {
        $orderId = (int) $row->id;
        $items = $this->merchantOrderItems($orderId);
        $createdAt = $row->created_at ?? now();
        $code = $this->orderCodeFromId($orderId, $row);
        $status = (string) ($row->status ?? 'pending');
        $serviceType = $this->resolveServiceType($row);
        $firstItem = $items[0]['name'] ?? ($serviceType === 'laundry' ? 'Layanan Laundry' : 'Paket Catering');
        $totalAmount = (float) ($row->total_harga ?? 0);
        $paymentMethod = (string) ($row->payment_method ?? '');
        $paymentStatus = (string) ($row->payment_status ?? '');

        return [
            'id' => (string) $orderId,
            'code' => $code,
            'customerName' => (string) ($row->customer_name ?? 'Pelanggan'),
            'customerPhone' => (string) ($row->customer_phone ?? ''),
            'customerEmail' => (string) ($row->customer_email ?? ''),
            'serviceType' => $serviceType,
            'serviceName' => $firstItem,
            'createdAt' => Carbon::parse($createdAt)->toAtomString(),
            'estimatedTime' => Schema::hasColumn('orders', 'estimated_time')
                ? (string) ($row->estimated_time ?? '')
                : '',
            'status' => $status,
            'statusLabel' => $this->statusLabel($status),
            'statusGroup' => $this->statusGroup($status),
            'deliveryAddress' => (string) ($row->delivery_address ?? ''),
            'deliveryLatitude' => isset($row->delivery_latitude) ? (float) $row->delivery_latitude : null,
            'deliveryLongitude' => isset($row->delivery_longitude) ? (float) $row->delivery_longitude : null,
            'totalAmount' => $totalAmount,
            'paymentMethod' => $paymentMethod,
            'paymentStatus' => $paymentStatus,
            'paymentMethodLabel' => $this->paymentMethodLabel($paymentMethod),
            'paymentStatusLabel' => $this->merchantPaymentStatusLabel(
                $paymentStatus,
                $paymentMethod,
                $totalAmount,
                $serviceType,
            ),
            'serviceEstimateLabel' => $serviceType === 'laundry' && Schema::hasColumn('orders', 'estimated_time')
                ? (string) ($row->estimated_time ?? '')
                : '',
            'midtransOrderId' => $row->midtrans_order_id ?? null,
            'subscriptionDays' => Schema::hasColumn('orders', 'subscription_days') && isset($row->subscription_days)
                ? (int) $row->subscription_days
                : null,
            'subscriptionStartDate' => Schema::hasColumn('orders', 'subscription_start_date') && ! empty($row->subscription_start_date)
                ? Carbon::parse($row->subscription_start_date)->toAtomString()
                : null,
            'subscriptionEndDate' => Schema::hasColumn('orders', 'subscription_end_date') && ! empty($row->subscription_end_date)
                ? Carbon::parse($row->subscription_end_date)->toAtomString()
                : null,
            'subscriptionStatus' => Schema::hasColumn('orders', 'subscription_status')
                ? ($row->subscription_status ?? null)
                : null,
            'cancellationRequestedAt' => Schema::hasColumn('orders', 'cancellation_requested_at') && ! empty($row->cancellation_requested_at)
                ? Carbon::parse($row->cancellation_requested_at)->toAtomString()
                : null,
            'canApprove' => $this->canApprove($row),
            'notes' => (string) ($row->notes ?? ''),
            'items' => $items,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function merchantOrderItems(int $orderId): array
    {
        if (! Schema::hasTable('order_items')) {
            return [];
        }

        $select = [
            'oi.id',
            'oi.product_id',
            'oi.qty',
            'oi.harga',
            'p.nama_produk',
            'p.deskripsi',
        ];

        if (Schema::hasColumn('products', 'image_url')) {
            $select[] = 'p.image_url';
        } else {
            $select[] = DB::raw("'' as image_url");
        }

        return DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->where('oi.order_id', $orderId)
            ->orderBy('oi.id')
            ->select($select)
            ->get()
            ->map(function (object $item): array {
                $qty = (int) $item->qty;
                $price = (float) $item->harga;

                return [
                    'id' => (string) $item->id,
                    'productId' => (string) $item->product_id,
                    'name' => $item->nama_produk ?? 'Item Pesanan',
                    'description' => $item->deskripsi ?? '',
                    'quantity' => $qty,
                    'price' => $price,
                    'subtotal' => $qty * $price,
                    'imageUrl' => $item->image_url ?? '',
                ];
            })
            ->all();
    }

    private function canApprove(object $row): bool
    {
        $status = strtolower(trim((string) ($row->status ?? 'pending')));
        if ($status !== 'pending') {
            return true;
        }

        $method = strtolower(trim((string) ($row->payment_method ?? '')));
        $paymentStatus = strtolower(trim((string) ($row->payment_status ?? 'waiting_payment')));

        if ($paymentStatus === 'awaiting_weighing') {
            return true;
        }

        if (str_contains($method, 'cod') || str_contains($method, 'cash')) {
            return true;
        }

        return in_array($paymentStatus, ['paid', 'payment_submitted'], true);
    }

    private function nextStatus(string $status, bool $catering): string
    {
        if ($catering) {
            return match ($status) {
                'pending' => 'accepted',
                'accepted' => 'done',
                default => 'done',
            };
        }

        return match ($status) {
            'pending' => 'accepted',
            'accepted' => 'processing',
            'processing' => 'delivered',
            'delivered' => 'done',
            default => 'done',
        };
    }

    private function activateCateringSubscription(int $orderId): void
    {
        if (! Schema::hasColumn('orders', 'subscription_days')) {
            return;
        }

        $query = DB::table('orders')->where('id', $orderId)->whereNotNull('subscription_days');
        if (Schema::hasColumn('orders', 'service_type')) {
            $query->where('service_type', 'catering');
        }

        $row = $query->first(['subscription_days', 'subscription_status']);
        if (! $row) {
            return;
        }

        $days = (int) ($row->subscription_days ?? 30);
        if (! in_array($days, [20, 30], true)) {
            $days = 30;
        }

        $start = now()->addDay()->startOfDay();
        $end = $start->copy()->addDays(max(0, $days - 1));

        $updates = ['updated_at' => now()];
        if (Schema::hasColumn('orders', 'subscription_status')) {
            $updates['subscription_status'] = 'active';
        }
        if (Schema::hasColumn('orders', 'subscription_start_date')) {
            $updates['subscription_start_date'] = $start->toDateString();
        }
        if (Schema::hasColumn('orders', 'subscription_end_date')) {
            $updates['subscription_end_date'] = $end->toDateString();
        }

        DB::table('orders')->where('id', $orderId)->update($updates);

        $this->syncCateringSubscriber($orderId);
    }

    private function syncCateringSubscriber(int $orderId): void
    {
        if (! Schema::hasTable('catering_subscribers') || ! Schema::hasColumn('orders', 'subscription_days')) {
            return;
        }

        $query = DB::table('orders')->where('id', $orderId);
        if (Schema::hasColumn('orders', 'service_type')) {
            $query->where('service_type', 'catering');
        }

        $select = ['id', 'merchant_id', 'user_id', 'subscription_days'];
        foreach (['subscription_start_date', 'subscription_end_date', 'subscription_status', 'cancellation_requested_at'] as $column) {
            if (Schema::hasColumn('orders', $column)) {
                $select[] = $column;
            }
        }

        $row = $query->first($select);
        if (! $row) {
            return;
        }

        $packageType = ((int) ($row->subscription_days ?? 30)) . '_days';
        $status = strtolower((string) ($row->subscription_status ?? 'active'));
        if ($status === 'pending_payment') {
            $status = 'pending';
        }

        $existingId = DB::table('catering_subscribers')
            ->where('order_id', $orderId)
            ->value('id');

        $payload = [
            'package_type' => $packageType,
            'start_date' => $row->subscription_start_date,
            'end_date' => $row->subscription_end_date,
            'subscription_status' => $status,
            'cancellation_requested_at' => $row->cancellation_requested_at,
            'updated_at' => now(),
        ];

        if ($existingId) {
            DB::table('catering_subscribers')
                ->where('order_id', $orderId)
                ->update($payload);

            return;
        }

        DB::table('catering_subscribers')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'order_id' => $orderId,
            'merchant_id' => $row->merchant_id,
            'user_id' => $row->user_id,
            ...$payload,
            'created_at' => now(),
        ]);
    }

    private function createNotification(
        string $userId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $actionText = null,
        ?string $actionUrl = null,
    ): void {
        if (! Schema::hasTable('app_notifications')) {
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
            $row['type'] = $type;
        }
        if (Schema::hasColumn('app_notifications', 'action_text')) {
            $row['action_text'] = $actionText;
        }
        if (Schema::hasColumn('app_notifications', 'action_url')) {
            $row['action_url'] = $actionUrl;
        }

        DB::table('app_notifications')->insert($row);
    }

    private function normalizeStatusGroup(?string $status): ?string
    {
        $status = strtolower(trim((string) $status));

        return in_array($status, ['pending', 'processing', 'done'], true) ? $status : null;
    }

    private function statusGroup(string $status): string
    {
        return match ($status) {
            'pending' => 'pending',
            'done' => 'done',
            default => 'processing',
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Pending',
            'accepted' => 'Diterima',
            'processing' => 'Diproses',
            'delivered' => 'Pengiriman',
            'done' => 'Selesai',
            default => ucfirst($status),
        };
    }

    private function paymentMethodLabel(?string $method): string
    {
        $key = strtolower(trim((string) $method));

        return match ($key) {
            'bca' => 'Transfer Bank BCA',
            'mandiri' => 'Transfer Bank Mandiri',
            'bni' => 'Transfer Bank BNI',
            'cimb' => 'Transfer Bank CIMB Niaga',
            'gopay' => 'GoPay',
            'ovo' => 'OVO',
            'dana' => 'DANA',
            'shopeepay' => 'ShopeePay',
            'linkaja' => 'LinkAja',
            'qris' => 'QRIS',
            'cod', 'cash' => 'Bayar di Tempat (COD)',
            default => $key !== '' ? ucwords(str_replace('_', ' ', $key)) : 'Belum dipilih',
        };
    }

    private function merchantPaymentStatusLabel(
        ?string $status,
        ?string $method = null,
        ?float $totalAmount = null,
        ?string $serviceType = null,
    ): string {
        $normalized = strtolower(trim((string) $status));
        $methodNormalized = strtolower(trim((string) $method));

        if (str_contains($methodNormalized, 'cod') || str_contains($methodNormalized, 'cash')) {
            return 'COD';
        }

        if ($serviceType === 'laundry' &&
            in_array($normalized, ['waiting_payment', 'unpaid'], true) &&
            $totalAmount !== null &&
            $totalAmount > 0) {
            return 'Siap dibayar user';
        }

        return match ($normalized) {
            'paid', 'payment_submitted' => 'Pembayaran masuk',
            'awaiting_weighing' => 'Menunggu penimbangan',
            'waiting_payment', 'unpaid' => 'Menunggu pembayaran',
            'cancelled' => 'Pembayaran batal',
            default => 'Menunggu pembayaran',
        };
    }

    private function ensureOrderTables(): void
    {
        foreach (['orders', 'order_items', 'merchants', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia", 500);
            }
        }
    }

    private function resolveServiceType(object $row): string
    {
        if (Schema::hasColumn('orders', 'service_type')) {
            $serviceType = strtolower(trim((string) ($row->service_type ?? '')));
            if ($serviceType !== '') {
                return $serviceType;
            }
        }

        $merchantType = strtolower(trim((string) ($row->merchant_type ?? '')));
        if (in_array($merchantType, ['laundry', 'catering'], true)) {
            return $merchantType;
        }

        return 'laundry';
    }

    private function isCateringOrder(object $row): bool
    {
        return $this->resolveServiceType($row) === 'catering';
    }

    private function isLaundryWeighableOrder(object $order, string $merchantType): bool
    {
        if (strtolower(trim($merchantType)) !== 'laundry') {
            return false;
        }

        if (Schema::hasColumn('orders', 'service_type')) {
            $serviceType = strtolower(trim((string) ($order->service_type ?? '')));
            if ($serviceType !== '' && $serviceType !== 'laundry') {
                return false;
            }
        }

        return true;
    }

    private function canSetLaundryTotal(object $order): bool
    {
        if (! Schema::hasColumn('orders', 'payment_status')) {
            return (float) ($order->total_harga ?? 0) <= 0;
        }

        $paymentStatus = strtolower(trim((string) ($order->payment_status ?? '')));
        if ($paymentStatus === 'awaiting_weighing') {
            return true;
        }

        return (float) ($order->total_harga ?? 0) <= 0
            && ! in_array($paymentStatus, ['paid', 'payment_submitted', 'waiting_payment', 'cod'], true);
    }

    private function orderCodeFromId(int $orderId, object $row): string
    {
        if (Schema::hasColumn('orders', 'order_code')) {
            $code = trim((string) ($row->order_code ?? ''));
            if ($code !== '') {
                return $code;
            }
        }

        return 'SR-ORDER-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
    }
}
