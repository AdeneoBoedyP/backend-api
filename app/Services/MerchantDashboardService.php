<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MerchantDashboardService
{
    public function __construct(
        private readonly MerchantContextService $merchantContext,
        private readonly MerchantOrderService $merchantOrderService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        if (! Schema::hasTable('orders')) {
            throw new RuntimeException('Tabel orders belum tersedia', 500);
        }

        $merchant = $this->merchantContext->requireMerchant($user);
        $this->merchantContext->expireFinishedCateringSubscriptions();

        $merchantId = (string) $merchant->id;
        $merchantName = trim((string) ($merchant->business_name ?? '')) ?: 'Merchant';
        $merchantType = strtolower((string) ($merchant->merchant_type ?? 'laundry'));
        if (! in_array($merchantType, ['laundry', 'catering'], true)) {
            $merchantType = 'laundry';
        }

        return [
            'merchantName' => $merchantName,
            'merchantType' => $merchantType,
            'totalOrders' => $this->countTotalOrders($merchantId),
            'processingOrders' => $this->countProcessingOrders($merchantId),
            'activeProducts' => $this->countActiveProducts($merchantId),
            'activePromos' => $this->countActivePromos($merchantId),
            'recentOrders' => $this->merchantOrderService->recentOrders($user, 4),
        ];
    }

    private function countTotalOrders(string $merchantId): int
    {
        return (int) DB::table('orders')
            ->where('merchant_id', $merchantId)
            ->count();
    }

    private function countProcessingOrders(string $merchantId): int
    {
        return (int) DB::table('orders')
            ->where('merchant_id', $merchantId)
            ->whereIn('status', ['accepted', 'processing', 'delivered'])
            ->count();
    }

    private function countActiveProducts(string $merchantId): int
    {
        if (! Schema::hasTable('products')) {
            return 0;
        }

        $query = DB::table('products')->where('merchant_id', $merchantId);

        if (Schema::hasColumn('products', 'is_active')) {
            $query->where('is_active', 1);
        }

        return (int) $query->count();
    }

    private function countActivePromos(string $merchantId): int
    {
        if (! Schema::hasTable('merchant_promos')) {
            return 0;
        }

        $query = DB::table('merchant_promos')->where('merchant_id', $merchantId);

        if (Schema::hasColumn('merchant_promos', 'is_active')) {
            $query->where('is_active', 1);
        }

        if (Schema::hasColumn('merchant_promos', 'start_at')) {
            $query->where(function ($builder): void {
                $builder->whereNull('start_at')
                    ->orWhere('start_at', '<=', now());
            });
        }

        if (Schema::hasColumn('merchant_promos', 'end_at')) {
            $query->where(function ($builder): void {
                $builder->whereNull('end_at')
                    ->orWhere('end_at', '>=', now());
            });
        }

        return (int) $query->count();
    }
}
