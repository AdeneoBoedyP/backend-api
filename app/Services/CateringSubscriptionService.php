<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CateringSubscriptionService
{
    public function __construct(private readonly MerchantContextService $merchantContext)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function subscriptions(User $user, string $status = 'all'): array
    {
        $this->merchantContext->expireFinishedCateringSubscriptions();

        if (! Schema::hasTable('catering_subscribers')) {
            return [];
        }

        $role = strtolower((string) ($user->role ?? ''));
        $query = DB::table('catering_subscribers as cs')
            ->join('orders as o', 'o.id', '=', 'cs.order_id')
            ->join('users as u', 'u.id', '=', 'cs.user_id')
            ->join('merchants as m', 'm.id', '=', 'cs.merchant_id')
            ->select([
                'cs.id as subscriber_id',
                'cs.*',
                'o.order_code',
                'o.total_harga',
                'o.subscription_start_date',
                'o.subscription_end_date',
                'u.display_name',
                'u.phone',
                'm.business_name',
            ]);

        if ($role === 'merchant') {
            $merchant = $this->merchantContext->requireMerchant($user);
            $query->where('cs.merchant_id', (string) $merchant->id);
        } else {
            $this->syncForUser((string) $user->id);
            $query->where('cs.user_id', (string) $user->id);
        }

        $filter = strtolower(trim($status));
        if ($filter === 'active') {
            $query->whereIn('cs.subscription_status', ['active', 'cancel_requested'])
                ->where(function ($nested): void {
                    $nested->whereNull('cs.end_date')->orWhereDate('cs.end_date', '>=', now()->toDateString());
                });
        } elseif ($filter === 'expired') {
            $query->where(function ($nested): void {
                $nested->where('cs.subscription_status', 'expired')
                    ->orWhere(function ($inner): void {
                        $inner->whereNotNull('cs.end_date')->whereDate('cs.end_date', '<', now()->toDateString());
                    });
            });
        }

        return $query
            ->orderByDesc('cs.end_date')
            ->orderByDesc('cs.created_at')
            ->get()
            ->map(fn (object $row): array => $this->payload($row))
            ->all();
    }

    private function syncForUser(string $userId): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('catering_subscribers')) {
            return;
        }

        DB::table('orders')
            ->where('user_id', $userId)
            ->where('service_type', 'catering')
            ->whereNotNull('subscription_days')
            ->orderBy('id')
            ->get()
            ->each(function (object $order): void {
                if (DB::table('catering_subscribers')->where('order_id', $order->id)->exists()) {
                    return;
                }

                DB::table('catering_subscribers')->insert([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'order_id' => $order->id,
                    'merchant_id' => $order->merchant_id,
                    'user_id' => $order->user_id,
                    'package_type' => ((int) ($order->subscription_days ?? 30)).'_days',
                    'start_date' => $order->subscription_start_date ?? null,
                    'end_date' => $order->subscription_end_date ?? null,
                    'subscription_status' => $order->subscription_status ?? 'active',
                    'cancellation_requested_at' => $order->cancellation_requested_at ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(object $row): array
    {
        $productName = '';
        $productDescription = '';
        $orderId = (int) ($row->order_id ?? 0);

        if ($orderId > 0 && Schema::hasTable('order_items')) {
            $item = DB::table('order_items as oi')
                ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
                ->where('oi.order_id', $orderId)
                ->orderBy('oi.id')
                ->first(['p.nama_produk', 'p.deskripsi']);
            if ($item) {
                $productName = (string) ($item->nama_produk ?? '');
                $productDescription = (string) ($item->deskripsi ?? '');
            }
        }

        $status = strtolower((string) ($row->subscription_status ?? 'active'));
        $endDate = $row->end_date ?? $row->subscription_end_date ?? null;
        if ($endDate && strtotime((string) $endDate) < strtotime('today') && $status === 'active') {
            $status = 'expired';
        }

        return [
            'id' => (string) ($row->subscriber_id ?? $row->id ?? ''),
            'orderId' => (string) $orderId,
            'orderCode' => (string) ($row->order_code ?? ''),
            'userId' => (string) ($row->user_id ?? ''),
            'userName' => (string) ($row->display_name ?? 'User'),
            'userPhone' => (string) ($row->phone ?? ''),
            'merchantId' => (string) ($row->merchant_id ?? ''),
            'merchantName' => (string) ($row->business_name ?? ''),
            'packageType' => (string) ($row->package_type ?? ''),
            'packageLabel' => str_contains((string) ($row->package_type ?? ''), '20') ? 'Paket 20 Hari' : 'Paket 30 Hari',
            'productName' => $productName,
            'productDescription' => $productDescription,
            'startDate' => $row->start_date ?? $row->subscription_start_date ?? null,
            'endDate' => $endDate,
            'subscriptionStatus' => $status,
            'totalAmount' => (float) ($row->total_harga ?? 0),
            'cancellationRequestedAt' => $row->cancellation_requested_at ?? null,
        ];
    }
}
