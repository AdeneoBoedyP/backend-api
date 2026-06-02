<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class MerchantContextService
{
    public function requireMerchant(User $user): object
    {
        if (strtolower((string) ($user->role ?? '')) !== 'merchant') {
            throw new RuntimeException('Akses khusus merchant', 403);
        }

        return $this->currentMerchant($user);
    }

    public function currentMerchant(User $user): object
    {
        if (! Schema::hasTable('merchants')) {
            throw new RuntimeException('Tabel merchants belum tersedia', 500);
        }

        $merchant = DB::table('merchants as m')
            ->where('m.user_id', $user->id)
            ->first();

        if ($merchant) {
            return $merchant;
        }

        $merchantId = (string) Str::uuid();
        $type = strtolower((string) ($user->merchant_type ?? 'laundry'));
        if (! in_array($type, ['laundry', 'catering'], true)) {
            $type = 'laundry';
        }

        $businessName = trim((string) ($user->display_name ?? '')) ?: 'Merchant';
        $code = 'M-' . strtoupper(substr(str_replace('-', '', $merchantId), 0, 8));
        $categories = $type === 'laundry' ? 'Laundry Kiloan,Antar Jemput' : 'Paket Bulanan,Menu Harian';
        $now = now();

        DB::table('merchants')->insert([
            'id' => $merchantId,
            'user_id' => $user->id,
            'business_name' => $businessName,
            'merchant_type' => $type,
            'merchant_code' => $code,
            'service_categories' => $categories,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $merchant = DB::table('merchants')->where('id', $merchantId)->first();
        if (! $merchant) {
            throw new RuntimeException('Gagal membuat profil merchant', 500);
        }

        return $merchant;
    }

    public function expireFinishedCateringSubscriptions(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'subscription_end_date')) {
            return;
        }

        DB::table('orders')
            ->where('service_type', 'catering')
            ->whereNotNull('subscription_end_date')
            ->whereDate('subscription_end_date', '<', now()->toDateString())
            ->whereIn('subscription_status', ['active', 'cancel_requested'])
            ->where('status', '<>', 'done')
            ->update([
                'subscription_status' => 'ended',
                'status' => 'done',
                'updated_at' => now(),
            ]);

        if (! Schema::hasTable('catering_subscribers')) {
            return;
        }

        DB::table('catering_subscribers as cs')
            ->join('orders as o', 'o.id', '=', 'cs.order_id')
            ->whereNotNull('o.subscription_end_date')
            ->whereDate('o.subscription_end_date', '<', now()->toDateString())
            ->whereIn('cs.subscription_status', ['active', 'cancel_requested'])
            ->update([
                'cs.subscription_status' => 'expired',
                'cs.updated_at' => now(),
            ]);
    }
}
