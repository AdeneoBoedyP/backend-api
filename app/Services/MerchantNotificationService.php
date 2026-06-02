<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MerchantNotificationService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
        private readonly MerchantOrderService $merchantOrderService,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function notifications(User $user): array
    {
        $merchant = $this->merchantContext->requireMerchant($user);
        $userId = (string) $merchant->user_id;
        $merchantId = (string) $merchant->id;

        $items = [];
        $seenOrderIds = [];

        if (Schema::hasTable('app_notifications')) {
            $query = DB::table('app_notifications')
                ->where('user_id', $userId)
                ->select($this->selectColumns())
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(20);

            foreach ($query->get() as $row) {
                $payload = $this->appNotificationPayload($row);
                $items[] = $payload;

                $actionUrl = (string) ($payload['actionUrl'] ?? '');
                if ($actionUrl !== '' && str_starts_with($actionUrl, 'order:')) {
                    $seenOrderIds[] = substr($actionUrl, 6);
                }
            }
        }

        foreach ($this->merchantOrderService->recentOrders($user, 5) as $order) {
            $orderId = (string) ($order['id'] ?? '');
            if ($orderId === '' || in_array($orderId, $seenOrderIds, true)) {
                continue;
            }

            $items[] = $this->orderNotificationPayload($order);
        }

        usort(
            $items,
            fn (array $a, array $b): int => strtotime((string) $b['createdAt']) <=> strtotime((string) $a['createdAt']),
        );

        return array_slice($items, 0, 30);
    }

    public function markRead(User $user, string $id): int
    {
        if (! Schema::hasTable('app_notifications')) {
            return 0;
        }

        $trimmed = trim($id);
        if ($trimmed === '' || str_starts_with($trimmed, 'order-')) {
            return 0;
        }

        $merchant = $this->merchantContext->requireMerchant($user);
        $userId = (string) $merchant->user_id;
        $notificationId = $this->normalizeNotificationId($trimmed);
        if ($notificationId === '') {
            return 0;
        }

        return DB::table('app_notifications')
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->update([
                'read_at' => DB::raw('COALESCE(read_at, NOW())'),
                'updated_at' => now(),
            ]);
    }

    public function markAllRead(User $user): int
    {
        if (! Schema::hasTable('app_notifications')) {
            return 0;
        }

        $merchant = $this->merchantContext->requireMerchant($user);
        $userId = (string) $merchant->user_id;

        return DB::table('app_notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function appNotificationPayload(object $row): array
    {
        $type = isset($row->type) && $row->type !== null && $row->type !== ''
            ? (string) $row->type
            : 'info';

        return [
            'id' => 'notif-'.(string) $row->id,
            'title' => (string) ($row->title ?? ''),
            'message' => (string) ($row->message ?? ''),
            'type' => $type,
            'status' => empty($row->read_at) ? 'baru' : 'dibaca',
            'createdAt' => Carbon::parse((string) ($row->created_at ?? now()))->toAtomString(),
            'actionButtonText' => isset($row->action_text) ? $row->action_text : null,
            'actionUrl' => isset($row->action_url) ? $row->action_url : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $order
     * @return array<string, mixed>
     */
    private function orderNotificationPayload(array $order): array
    {
        $status = strtolower((string) ($order['status'] ?? ''));
        $total = number_format((float) ($order['totalAmount'] ?? 0), 0, ',', '.');

        return [
            'id' => 'order-'.(string) ($order['id'] ?? ''),
            'title' => $status === 'pending'
                ? 'Pesanan baru menunggu diproses'
                : 'Update pesanan '.(string) ($order['statusLabel'] ?? $status),
            'message' => (string) ($order['code'] ?? '')
                .' dari '
                .(string) ($order['customerName'] ?? '')
                .' senilai Rp '
                .$total,
            'type' => $status === 'pending' ? 'payment' : 'order',
            'status' => $status === 'pending' ? 'baru' : 'dibaca',
            'createdAt' => (string) ($order['createdAt'] ?? Carbon::now()->toAtomString()),
            'actionButtonText' => 'Lihat Pesanan',
            'actionUrl' => 'order:'.(string) ($order['id'] ?? ''),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function selectColumns(): array
    {
        $columns = ['id', 'title', 'message', 'read_at', 'created_at'];

        foreach (['type', 'action_text', 'action_url'] as $column) {
            if (Schema::hasColumn('app_notifications', $column)) {
                $columns[] = $column;
            }
        }

        return $columns;
    }

    private function normalizeNotificationId(string $id): string
    {
        if (str_starts_with($id, 'notif-')) {
            return substr($id, 6);
        }

        return preg_replace('/\D+/', '', $id) ?? '';
    }
}
