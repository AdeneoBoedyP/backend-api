<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class OrderService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function orders(User $user): array
    {
        $this->ensureOrderTables();

        return $this->baseOrderQuery()
            ->where('o.user_id', $user->id)
            ->orderByDesc('o.created_at')
            ->orderByDesc('o.id')
            ->get()
            ->map(fn (object $order): array => $this->orderPayload($order))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function order(User $user, string $id): array
    {
        $this->ensureOrderTables();

        $order = $this->baseOrderQuery()
            ->where('o.user_id', $user->id)
            ->where(function ($query) use ($id): void {
                $query->where('o.id', $id);
                if (Schema::hasColumn('orders', 'order_code')) {
                    $query->orWhere('o.order_code', $id);
                }
            })
            ->first();

        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        return $this->orderPayload($order);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(User $user, array $data): array
    {
        $this->ensureOrderTables();

        $merchant = $this->resolveMerchant((string) $data['merchant_id']);

        if (! $merchant) {
            throw new RuntimeException('Merchant tidak ditemukan', 404);
        }

        $service = strtolower(trim((string) ($data['service'] ?? '')))
            ?: strtolower((string) ($merchant->merchant_type ?? 'laundry'));
        $paymentMethod = trim((string) ($data['payment_method'] ?? ''))
            ?: ($service === 'catering' ? 'GoPay/QRIS' : 'Cash on Delivery');
        $isLaundry = $service === 'laundry';
        $paymentStatus = $isLaundry
            ? 'awaiting_weighing'
            : $this->initialPaymentStatus($paymentMethod);

        $items = $this->normalizeItems((string) $merchant->id, $data['items'], $isLaundry);
        if ($items === []) {
            throw new RuntimeException('Item pesanan tidak valid', 422);
        }

        $total = $isLaundry
            ? 0.0
            : array_sum(array_map(fn (array $item): float => $item['quantity'] * $item['price'], $items));

        if (! $isLaundry && $total <= 0) {
            throw new RuntimeException('Item pesanan tidak valid', 422);
        }

        $orderId = DB::transaction(function () use ($user, $data, $merchant, $service, $paymentMethod, $paymentStatus, $total, $items): int {
            $now = now();
            $order = [
                'user_id' => $user->id,
                'merchant_id' => $merchant->id,
                'total_harga' => $total,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $optionalColumns = [
                'service_type' => $service,
                'delivery_address' => $data['delivery_address'],
                'delivery_latitude' => $data['delivery_latitude'] ?? null,
                'delivery_longitude' => $data['delivery_longitude'] ?? null,
                'estimated_time' => $data['estimated_time'] ?? null,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'notes' => $data['notes'] ?? null,
                'subscription_days' => $data['subscription_days'] ?? null,
                'subscription_status' => isset($data['subscription_days']) ? 'pending_payment' : null,
            ];

            foreach ($optionalColumns as $column => $value) {
                if (Schema::hasColumn('orders', $column)) {
                    $order[$column] = $value;
                }
            }

            if (Schema::hasColumn('orders', 'cancellation_window_until')) {
                $order['cancellation_window_until'] = $now->copy()->addSeconds(5);
            }

            $orderId = (int) DB::table('orders')->insertGetId($order);

            if (Schema::hasColumn('orders', 'order_code')) {
                DB::table('orders')
                    ->where('id', $orderId)
                    ->update([
                        'order_code' => 'SR-' . Str::upper($service ?: 'ORDER') . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT),
                    ]);
            }

            foreach ($items as $item) {
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'qty' => $item['quantity'],
                    'harga' => $item['price'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $orderId;
        });

        return $this->order($user, (string) $orderId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createMidtransPayment(User $user, array $data): array
    {
        $this->ensureOrderTables();

        $orderId = trim((string) ($data['order_id'] ?? ''));
        if ($orderId === '') {
            throw new RuntimeException('order_id wajib diisi', 400);
        }

        $order = $this->findUserOrder($user, $orderId);
        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        $currentPaymentStatus = strtolower((string) ($order->payment_status ?? ''));
        if (in_array($currentPaymentStatus, ['paid', 'payment_submitted'], true)) {
            throw new RuntimeException('Pembayaran pesanan sudah tercatat', 400);
        }

        $serviceType = strtolower((string) ($order->service_type ?? $order->merchant_type ?? ''));
        $paymentMethod = trim((string) ($data['payment_method'] ?? ''));
        if ($paymentMethod === '') {
            $paymentMethod = trim((string) ($order->payment_method ?? ''));
        }
        if ($paymentMethod === '') {
            $paymentMethod = $serviceType === 'catering' ? 'GoPay/QRIS' : 'Transfer Bank';
        }

        if ($serviceType === 'catering' && (str_contains(strtolower($paymentMethod), 'cod') || str_contains(strtolower($paymentMethod), 'cash'))) {
            throw new RuntimeException('Catering tidak mendukung pembayaran COD', 400);
        }

        $enabledPayments = $this->midtransEnabledPayments($paymentMethod);

        $amount = (int) round((float) ($order->total_harga ?? 0));
        if ($amount <= 0) {
            throw new RuntimeException('Total pesanan tidak valid', 400);
        }

        $items = $this->buildMidtransItems((int) $order->id, $amount, (string) ($order->order_code ?? 'Pembayaran Pesanan'));

        $orderSuffix = date('His') . mt_rand(100, 999);
        $midtransOrderId = 'ORD-' . (int) $order->id . '-' . $orderSuffix;
        $customerName = trim((string) ($order->customer_name ?? ''));
        if ($customerName === '') {
            $customerName = (string) ($user->display_name ?? 'User');
        }
        $customerEmail = $this->validCustomerEmail((string) ($user->email ?? ''), (string) $user->id);

        $transactionParams = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $customerName,
                'email' => $customerEmail,
            ],
            'item_details' => $items,
            'enabled_payments' => $enabledPayments,
        ];

        $paymentData = $this->createMidtransTransaction($transactionParams);
        $redirectUrl = $paymentData['redirect_url'] ?? null;
        if (! is_string($redirectUrl) || $redirectUrl === '') {
            throw new RuntimeException('Gagal membuat transaksi Midtrans', 500);
        }

        DB::table('orders')
            ->where('id', (int) $order->id)
            ->where('user_id', $user->id)
            ->update([
                'payment_method' => $paymentMethod,
                'payment_status' => 'waiting_payment',
                'midtrans_order_id' => $midtransOrderId,
                'updated_at' => now(),
            ]);

        return [
            'payment_url' => $redirectUrl,
            'redirect_url' => $redirectUrl,
            'token' => isset($paymentData['token']) ? (string) $paymentData['token'] : null,
            'payment_status' => 'waiting_payment',
            'midtrans_order_id' => $midtransOrderId,
            'order_id' => (string) $order->id,
            'payment_method' => $paymentMethod,
            'enabled_payments' => $enabledPayments,
            'midtrans_config' => $this->midtransConfig(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function syncMidtransStatus(User $user, array $data): array
    {
        $this->ensureOrderTables();

        $midtransOrderId = trim((string) ($data['midtrans_order_id'] ?? ''));
        if ($midtransOrderId === '') {
            throw new RuntimeException('midtrans_order_id wajib diisi', 400);
        }

        $order = $this->findUserOrderByMidtransOrderId($user, $midtransOrderId);
        if (! $order) {
            throw new RuntimeException('Pesanan Midtrans tidak ditemukan', 404);
        }

        $statusData = $this->getMidtransTransactionStatus($midtransOrderId);
        $this->applyMidtransStatusToOrder($order, $statusData);

        return $this->reloadOrderPayload((int) $order->id);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handleMidtransNotification(array $payload): array
    {
        $this->ensureOrderTables();

        $midtransOrderId = trim((string) ($payload['order_id'] ?? ''));
        $statusCode = trim((string) ($payload['status_code'] ?? ''));
        $grossAmount = trim((string) ($payload['gross_amount'] ?? ''));
        $signatureKey = trim((string) ($payload['signature_key'] ?? ''));

        if ($midtransOrderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            throw new RuntimeException('Payload notifikasi Midtrans tidak lengkap', 400);
        }

        if (! $this->verifyMidtransSignature($midtransOrderId, $statusCode, $grossAmount, $signatureKey)) {
            throw new RuntimeException('Signature notifikasi Midtrans tidak valid', 403);
        }

        $order = $this->findOrderByMidtransOrderId($midtransOrderId);
        if (! $order) {
            throw new RuntimeException('Pesanan Midtrans tidak ditemukan', 404);
        }

        $expectedAmount = (int) round((float) ($order->total_harga ?? 0));
        $notificationAmount = (int) round((float) $grossAmount);
        if ($expectedAmount <= 0 || $expectedAmount !== $notificationAmount) {
            throw new RuntimeException('Jumlah pembayaran tidak sesuai dengan pesanan', 400);
        }

        $statusData = $this->getMidtransTransactionStatus($midtransOrderId);

        return $this->applyMidtransStatusToOrder($order, $statusData);
    }

    /**
     * @param  array<string, mixed>  $statusData
     * @return array<string, mixed>
     */
    private function applyMidtransStatusToOrder(object $order, array $statusData): array
    {
        $transactionStatus = strtolower((string) ($statusData['transaction_status'] ?? ''));
        $paymentStatus = $this->mapMidtransTransactionToPaymentStatus($transactionStatus, (string) ($order->payment_status ?? ''));

        if ($paymentStatus !== (string) ($order->payment_status ?? '')) {
            DB::table('orders')
                ->where('id', (int) $order->id)
                ->update([
                    'payment_status' => $paymentStatus,
                    'updated_at' => now(),
                ]);
        }

        return [
            'order_id' => (string) $order->id,
            'midtrans_order_id' => (string) ($order->midtrans_order_id ?? ''),
            'payment_status' => $paymentStatus,
            'transaction_status' => $transactionStatus,
        ];
    }

    private function mapMidtransTransactionToPaymentStatus(string $transactionStatus, string $currentPaymentStatus): string
    {
        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            return 'paid';
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            return 'cancelled';
        }

        if (in_array($transactionStatus, ['pending', 'challenge'], true)) {
            return 'waiting_payment';
        }

        return $currentPaymentStatus !== '' ? $currentPaymentStatus : 'waiting_payment';
    }

    private function verifyMidtransSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = trim((string) config('midtrans.server_key'));
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi', 500);
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    private function findOrderByMidtransOrderId(string $midtransOrderId): ?object
    {
        return $this->baseOrderQuery()
            ->where('o.midtrans_order_id', $midtransOrderId)
            ->first();
    }

    private function findUserOrderByMidtransOrderId(User $user, string $midtransOrderId): ?object
    {
        return $this->baseOrderQuery()
            ->where('o.user_id', $user->id)
            ->where('o.midtrans_order_id', $midtransOrderId)
            ->first();
    }

    private function getMidtransTransactionStatus(string $midtransOrderId): array
    {
        $serverKey = config('midtrans.server_key');
        if (trim((string) $serverKey) === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi', 500);
        }

        $endpoint = config('midtrans.is_production')
            ? 'https://api.midtrans.com/v2/' . rawurlencode($midtransOrderId) . '/status'
            : 'https://api.sandbox.midtrans.com/v2/' . rawurlencode($midtransOrderId) . '/status';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(30)
            ->get($endpoint);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengambil status Midtrans', 500);
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Respons status Midtrans tidak valid', 500);
        }

        return $data;
    }

    /**
     * @param  string  $paymentMethod
     * @return array<int, string>
     */
    private function midtransEnabledPayments(string $paymentMethod): array
    {
        $normalizedMethod = strtolower($paymentMethod);

        if (str_contains($normalizedMethod, 'cod') || str_contains($normalizedMethod, 'cash')) {
            throw new RuntimeException('COD tidak diproses melalui Midtrans', 400);
        }

        if (str_contains($normalizedMethod, 'shopeepay')) {
            return ['shopeepay', 'qris'];
        }

        if (str_contains($normalizedMethod, 'bca') || str_contains($normalizedMethod, 'mandiri') || str_contains($normalizedMethod, 'virtual account') || str_contains($normalizedMethod, 'bank') || str_contains($normalizedMethod, 'transfer')) {
            return ['bank_transfer'];
        }

        if (str_contains($normalizedMethod, 'qris') || str_contains($normalizedMethod, 'gopay') || str_contains($normalizedMethod, 'ovo') || str_contains($normalizedMethod, 'dana') || str_contains($normalizedMethod, 'e-wallet') || str_contains($normalizedMethod, 'ewallet')) {
            return ['gopay', 'qris', 'shopeepay'];
        }

        if (str_contains($normalizedMethod, 'credit') || str_contains($normalizedMethod, 'debit') || str_contains($normalizedMethod, 'kartu')) {
            return ['credit_card'];
        }

        throw new RuntimeException('Payment method tidak didukung: ' . $paymentMethod, 400);
    }

    /**
     * @param  int  $orderId
     * @param  int  $amount
     * @param  string  $orderCode
     * @return array<int, array<string, mixed>>
     */
    private function buildMidtransItems(int $orderId, int $amount, string $orderCode): array
    {
        $items = $this->orderItems($orderId);
        $details = [];

        foreach ($items as $index => $item) {
            $price = (int) round($item['price']);
            $quantity = max(1, (int) $item['quantity']);
            if ($price <= 0 || $quantity <= 0) {
                continue;
            }

            $details[] = [
                'id' => (string) ($item['product_id'] ?? 'item-' . ($index + 1)),
                'price' => $price,
                'quantity' => $quantity,
                'name' => substr((string) ($item['name'] ?? 'Item Pesanan'), 0, 50),
            ];
        }

        $itemsTotal = array_reduce($details, fn ($sum, array $item) => $sum + ($item['price'] * $item['quantity']), 0);
        if (empty($details) || $itemsTotal !== $amount) {
            return [[
                'id' => 'order-' . $orderId,
                'price' => $amount,
                'quantity' => 1,
                'name' => substr($orderCode, 0, 50),
            ]];
        }

        return $details;
    }

    /**
     * @param  array<string, mixed>  $transactionParams
     * @return array<string, mixed>
     */
    private function createMidtransTransaction(array $transactionParams): array
    {
        $serverKey = config('midtrans.server_key');
        if (trim((string) $serverKey) === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi', 500);
        }

        $endpoint = config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($endpoint, $transactionParams);

        if (! $response->successful()) {
            $message = $response->json('message') ?? $response->body();
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . $message, 500);
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['redirect_url'])) {
            throw new RuntimeException('Response Midtrans tidak valid', 500);
        }

        return $payload;
    }

    private function validCustomerEmail(string $email, string $userId): string
    {
        $email = trim($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        $safeId = preg_replace('/[^A-Za-z0-9]/', '', $userId) ?: 'guest';

        return 'user-' . strtolower($safeId) . '@example.com';
    }

    /**
     * @return array<string, mixed>
     */
    private function midtransConfig(): array
    {
        return [
            'merchant_id' => config('midtrans.merchant_id'),
            'client_key' => config('midtrans.client_key'),
            'is_production' => config('midtrans.is_production'),
            'is_sanitized' => config('midtrans.is_sanitized'),
            'is_3ds' => config('midtrans.is_3ds'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function cancelOrder(User $user, string $id): array
    {
        $this->ensureOrderTables();

        $order = $this->findUserOrder($user, $id);
        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        $serviceType = strtolower((string) ($order->service_type ?? $order->merchant_type ?? ''));
        if ($serviceType === 'catering') {
            throw new RuntimeException('Gunakan menu batalkan langganan untuk catering', 400);
        }

        if (($order->status ?? '') !== 'pending') {
            throw new RuntimeException('Pesanan tidak bisa dibatalkan', 400);
        }

        if (! $this->canCancel($order, (string) ($order->payment_status ?? ''))) {
            throw new RuntimeException('Waktu pembatalan (5 detik) sudah habis', 400);
        }

        $notes = trim((string) ($order->notes ?? ''));
        $notes = $notes !== '' ? $notes . "\n[Dibatalkan user]" : '[Dibatalkan user]';

        DB::table('orders')
            ->where('id', (int) $order->id)
            ->where('user_id', $user->id)
            ->update([
                'payment_status' => 'cancelled',
                'notes' => $notes,
                'updated_at' => now(),
            ]);

        return $this->reloadOrderPayload((int) $order->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function confirmPayment(User $user, string $id): array
    {
        $this->ensureOrderTables();

        $order = $this->findUserOrder($user, $id);
        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        $paymentMethod = strtolower((string) ($order->payment_method ?? ''));
        if (str_contains($paymentMethod, 'cod') || str_contains($paymentMethod, 'cash')) {
            throw new RuntimeException('Pesanan COD tidak perlu konfirmasi pembayaran di awal', 400);
        }

        DB::table('orders')
            ->where('id', (int) $order->id)
            ->where('user_id', $user->id)
            ->update([
                'payment_status' => 'payment_submitted',
                'updated_at' => now(),
            ]);

        return $this->reloadOrderPayload((int) $order->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function cancelSubscription(User $user, string $id): array
    {
        $this->ensureOrderTables();

        $order = $this->findUserOrder($user, $id);
        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        $serviceType = strtolower((string) ($order->service_type ?? $order->merchant_type ?? ''));
        if ($serviceType !== 'catering') {
            throw new RuntimeException('Hanya langganan catering yang bisa dibatalkan dari menu ini', 400);
        }

        $subscriptionStatus = strtolower((string) ($order->subscription_status ?? ''));
        if (in_array($subscriptionStatus, ['cancel_requested', 'ended'], true)) {
            throw new RuntimeException('Langganan sudah dibatalkan atau selesai', 400);
        }

        DB::table('orders')
            ->where('id', (int) $order->id)
            ->where('user_id', $user->id)
            ->update([
                'subscription_status' => 'cancel_requested',
                'cancellation_requested_at' => now(),
                'updated_at' => now(),
            ]);

        return $this->reloadOrderPayload((int) $order->id);
    }

    private function findUserOrder(User $user, string $id): ?object
    {
        return $this->baseOrderQuery()
            ->where('o.user_id', $user->id)
            ->where(function ($query) use ($id): void {
                $query->where('o.id', $id);
                if (Schema::hasColumn('orders', 'order_code')) {
                    $query->orWhere('o.order_code', $id);
                }
            })
            ->first();
    }

    private function reloadOrderPayload(int $orderId): array
    {
        $order = $this->baseOrderQuery()
            ->where('o.id', $orderId)
            ->first();

        if (! $order) {
            throw new RuntimeException('Pesanan tidak ditemukan', 404);
        }

        return $this->orderPayload($order);
    }

    private function baseOrderQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('orders as o')
            ->leftJoin('merchants as m', 'm.id', '=', 'o.merchant_id')
            ->select([
                'o.*',
                'm.business_name',
                'm.merchant_type',
            ]);
    }

    private function resolveMerchant(string $id): ?object
    {
        $id = trim($id);
        if ($id === '') {
            return null;
        }

        $merchant = DB::table('merchants')
            ->where('id', $id)
            ->first();

        if ($merchant) {
            return $merchant;
        }

        foreach (['laundry_places', 'catering_places'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'merchant_id')) {
                continue;
            }

            $merchantId = DB::table($table)
                ->where('id', $id)
                ->value('merchant_id');

            if (! $merchantId) {
                continue;
            }

            $merchant = DB::table('merchants')
                ->where('id', $merchantId)
                ->first();

            if ($merchant) {
                return $merchant;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(object $order): array
    {
        $items = $this->orderItems((int) $order->id);
        $serviceType = isset($order->service_type) ? (string) $order->service_type : '';
        $service = $serviceType ?: ($order->merchant_type ?: '');
        $code = isset($order->order_code) && $order->order_code !== null
            ? (string) $order->order_code
            : ('SR-ORDER-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT));
        $paymentStatus = (string) ($order->payment_status ?? '');
        $status = $this->flutterStatus((string) $order->status, $paymentStatus);

        return [
            'id' => $code,
            'database_id' => (string) $order->id,
            'merchant_name' => $order->business_name ?? 'Merchant',
            'merchant_type' => $order->merchant_type ?? $service,
            'service' => $service,
            'order_date' => $order->created_at,
            'delivery_date' => null,
            'total_amount' => (float) ($order->total_harga ?? 0),
            'payment_status' => $paymentStatus,
            'order_status' => $order->status,
            'status' => $status,
            'items' => $items,
            'notes' => $order->notes ?? null,
            'payment_method' => $order->payment_method ?? null,
            'payment_status_label' => $this->paymentStatusLabel($paymentStatus),
            'delivery_address' => $order->delivery_address ?? null,
            'delivery_latitude' => isset($order->delivery_latitude) ? (float) $order->delivery_latitude : null,
            'delivery_longitude' => isset($order->delivery_longitude) ? (float) $order->delivery_longitude : null,
            'estimated_time' => $order->estimated_time ?? null,
            'midtrans_order_id' => $order->midtrans_order_id ?? null,
            'subscription_days' => isset($order->subscription_days) ? (int) $order->subscription_days : null,
            'subscription_start_date' => $order->subscription_start_date ?? null,
            'subscription_end_date' => $order->subscription_end_date ?? null,
            'subscription_status' => $order->subscription_status ?? null,
            'cancellation_requested_at' => $order->cancellation_requested_at ?? null,
            'can_cancel' => $this->canCancel($order, $paymentStatus),
            'merchant_status' => $order->status,
            'awaiting_weighing' => $service === 'laundry' && (float) ($order->total_harga ?? 0) <= 0 && $paymentStatus === 'awaiting_weighing',
            'ready_to_pay' => $service === 'laundry' && (float) ($order->total_harga ?? 0) > 0 && in_array($paymentStatus, ['waiting_payment', 'unpaid'], true),
            'display_status_label' => $this->displayStatusLabel($service, (string) $order->status, $paymentStatus, (float) ($order->total_harga ?? 0)),
            'payment_method_label' => $this->paymentMethodLabel($order->payment_method ?? null),
            'service_estimate_label' => $service === 'laundry' ? ($order->estimated_time ?? null) : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orderItems(int $orderId): array
    {
        return DB::table('order_items as oi')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->where('oi.order_id', $orderId)
            ->orderBy('oi.id')
            ->select([
                'oi.product_id',
                'oi.qty',
                'oi.harga',
                'p.nama_produk',
                'p.deskripsi',
            ])
            ->get()
            ->map(function (object $item): array {
                $quantity = (int) $item->qty;
                $price = (float) $item->harga;

                return [
                    'product_id' => (string) $item->product_id,
                    'name' => $item->nama_produk ?? 'Item Pesanan',
                    'description' => $item->deskripsi ?? '',
                    'quantity' => $quantity,
                    'price' => $price,
                    'subtotal' => $quantity * $price,
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function normalizeItems(string $merchantId, array $items, bool $isLaundry): array
    {
        $normalized = [];

        foreach ($items as $item) {
            $productId = trim((string) ($item['product_id'] ?? ''));
            if ($productId === '') {
                continue;
            }

            $product = DB::table('products')
                ->where('id', $productId)
                ->where('merchant_id', $merchantId)
                ->first();

            if (! $product) {
                continue;
            }

            $normalized[] = [
                'product_id' => $productId,
                'quantity' => $isLaundry ? 1 : max(1, (int) ($item['quantity'] ?? 1)),
                'price' => (float) ($item['price'] ?? $product->harga ?? 0),
            ];
        }

        return $normalized;
    }

    private function initialPaymentStatus(string $paymentMethod): string
    {
        $method = strtolower($paymentMethod);

        return str_contains($method, 'cod') || str_contains($method, 'cash')
            ? 'cod'
            : 'waiting_payment';
    }

    private function flutterStatus(string $merchantStatus, string $paymentStatus): string
    {
        if ($paymentStatus === 'cancelled') {
            return 'cancelled';
        }

        return match ($merchantStatus) {
            'accepted' => 'confirmed',
            'processing', 'delivered' => 'in_progress',
            'done' => 'completed',
            default => 'pending',
        };
    }

    private function canCancel(object $order, string $paymentStatus): bool
    {
        if ($paymentStatus === 'cancelled' || ($order->status ?? '') !== 'pending') {
            return false;
        }

        if (empty($order->cancellation_window_until)) {
            return false;
        }

        return strtotime((string) $order->cancellation_window_until) > time();
    }

    private function paymentStatusLabel(string $paymentStatus): string
    {
        return match ($paymentStatus) {
            'cod' => 'Bayar di Tempat',
            'paid' => 'Lunas',
            'payment_submitted' => 'Menunggu konfirmasi pembayaran',
            'awaiting_weighing' => 'Menunggu penimbangan',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu pembayaran',
        };
    }

    private function displayStatusLabel(string $service, string $status, string $paymentStatus, float $total): ?string
    {
        if ($service !== 'laundry') {
            return null;
        }

        if ($paymentStatus === 'awaiting_weighing') {
            return 'Menunggu penimbangan';
        }

        if (in_array($paymentStatus, ['waiting_payment', 'unpaid'], true) && $total > 0) {
            return 'Siap dibayar';
        }

        return match ($status) {
            'accepted' => 'Diterima merchant',
            'processing', 'delivered' => 'Sedang diproses',
            'done' => 'Selesai',
            default => 'Menunggu konfirmasi merchant',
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
            default => $key !== '' ? ucwords(str_replace('_', ' ', $key)) : 'Metode pembayaran',
        };
    }

    private function ensureOrderTables(): void
    {
        foreach (['orders', 'order_items', 'merchants', 'products'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia", 500);
            }
        }
    }
}
