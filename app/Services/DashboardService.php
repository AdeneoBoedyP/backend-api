<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        $this->activatePaidRegistrations($user);

        $activeRent = $this->activeRent($user);
        $billingSummary = $this->billingSummary($user, $activeRent);

        return [
            'display_name' => $user->display_name,
            'active_bill_amount' => $billingSummary['active_bill_amount'],
            'active_bill_label' => $billingSummary['active_bill_label'],
            'due_date_text' => $billingSummary['due_date_text'],
            'bill_progress' => $billingSummary['bill_progress'],
            'announcement_title' => '',
            'announcement_subtitle' => '',
            'recommendations' => $this->recommendations($user),
            'profile_summary' => $this->profileSummary($user),
            'active_kos_info' => $this->activeKosInfo($activeRent),
            'active_room_info' => $this->activeRoomInfo($activeRent),
            'billing_summary' => $billingSummary,
            'recent_notifications_summary' => $this->recentNotificationsSummary($user),
            'recent_order_summary' => $this->recentOrderSummary($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function profileSummary(User $user): array
    {
        return [
            'id' => $user->id,
            'email' => $user->email,
            'display_name' => $user->display_name,
            'phone' => $user->phone,
            'address' => $user->address,
            'latitude' => $user->latitude === null ? null : (float) $user->latitude,
            'longitude' => $user->longitude === null ? null : (float) $user->longitude,
            'role' => $user->role,
            'photo_url' => $user->photo_url,
        ];
    }

    private function activeRent(User $user): ?object
    {
        if (! $this->hasKosTables()) {
            return null;
        }

        $query = DB::table('room_registrations as rr')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('rr.user_id', $user->id)
            ->whereIn('rr.status', ['active', 'approved', 'pending'])
            ->orderByRaw("CASE WHEN rr.status IN ('active', 'approved') THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN rr.end_date IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('rr.registered_at');

        $select = [
            'rr.id as registration_id',
            'rr.status as registration_status',
            'rr.start_date',
            'rr.end_date',
            'rr.registered_at',
            'k.id as kos_id',
            'k.title as kos_name',
            'k.access_code as kos_access_code',
            'r.id as room_id',
            'r.room_number',
            'r.room_type',
            'r.rental_type',
        ];

        foreach (['price_per_month', 'status'] as $column) {
            if (Schema::hasColumn('kos_rooms', $column)) {
                $select[] = "r.$column as room_$column";
            }
        }

        if (Schema::hasColumn('kos_listings', 'address')) {
            $select[] = 'k.address as kos_address';
        }

        return $query->select($select)->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function activeKosInfo(?object $activeRent): ?array
    {
        if (! $activeRent) {
            return null;
        }

        return [
            'id' => $activeRent->kos_id,
            'name' => $activeRent->kos_name,
            'access_code' => $activeRent->kos_access_code,
            'address' => $activeRent->kos_address ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function activeRoomInfo(?object $activeRent): ?array
    {
        if (! $activeRent) {
            return null;
        }

        return [
            'id' => $activeRent->room_id,
            'number' => $activeRent->room_number,
            'type' => $activeRent->room_type,
            'rental_type' => $activeRent->rental_type,
            'price' => isset($activeRent->room_price_per_month)
                ? (float) $activeRent->room_price_per_month
                : null,
            'status' => $activeRent->room_status ?? null,
            'registration_id' => $activeRent->registration_id,
            'registration_status' => $activeRent->registration_status,
            'start_date' => $activeRent->start_date,
            'end_date' => $activeRent->end_date,
            'active_until' => $this->activeUntil($activeRent),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function billingSummary(User $user, ?object $activeRent): array
    {
        $summary = [
            'active_bill_amount' => 0.0,
            'active_bill_label' => 'Belum ada tagihan aktif',
            'due_date_text' => '-',
            'bill_progress' => 0.0,
            'active_billing_id' => null,
            'active_until' => $activeRent ? $this->activeUntil($activeRent) : null,
            'unpaid_count' => 0,
            'pending_count' => 0,
            'paid_count' => 0,
        ];

        if (! $activeRent) {
            return $summary;
        }

        $fallbackAmount = isset($activeRent->room_price_per_month)
            ? (float) $activeRent->room_price_per_month
            : 0.0;

        $summary['active_bill_amount'] = $fallbackAmount;
        $summary['active_bill_label'] = trim(($activeRent->kos_name ?? 'Kos') . ' - Kamar ' . ($activeRent->room_number ?? '-'));

        if (Schema::hasTable('payment_history')) {
            $rows = DB::table('payment_history')
                ->where('registration_id', $activeRent->registration_id)
                ->select(['id', 'amount', 'period_month', 'payment_status'])
                ->orderBy('period_month')
                ->orderBy('id')
                ->get();

            $summary['unpaid_count'] = $rows
                ->whereNotIn('payment_status', ['paid', 'cancelled'])
                ->count();
            $summary['pending_count'] = $rows
                ->whereIn('payment_status', ['pending', 'payment_submitted'])
                ->count();
            $summary['paid_count'] = $rows->where('payment_status', 'paid')->count();

            $openBill = $rows
                ->first(fn (object $row): bool => ! in_array((string) $row->payment_status, ['paid', 'cancelled'], true));

            if ($openBill) {
                $summary['active_billing_id'] = (string) $openBill->id;
                $summary['active_bill_amount'] = (float) ($openBill->amount ?? $fallbackAmount);
                $period = $openBill->period_month
                    ?: $this->periodKeyFromStartDate($activeRent->start_date, $activeRent->rental_type);
                $activeUntil = $summary['active_until']
                    ?: $this->dateFromPeriodKey($period, $activeRent->rental_type, $activeRent->start_date);
                $summary['due_date_text'] = $this->paymentLimitText($activeUntil);
                $summary['bill_progress'] = $this->billProgress();

                return $summary;
            }
        }

        if ($summary['active_until']) {
            $summary['due_date_text'] = $this->paymentLimitText((string) $summary['active_until']);
            $summary['bill_progress'] = $this->billProgress();
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function recentNotificationsSummary(User $user): array
    {
        if (! Schema::hasTable('app_notifications')) {
            return [
                'unread_count' => 0,
                'recent' => [],
            ];
        }

        $select = ['id', 'title', 'message', 'read_at', 'created_at'];
        if (Schema::hasColumn('app_notifications', 'type')) {
            $select[] = 'type';
        }
        if (Schema::hasColumn('app_notifications', 'action_text')) {
            $select[] = 'action_text';
        }

        $recent = DB::table('app_notifications')
            ->where('user_id', $user->id)
            ->select($select)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'id' => 'notif-' . $row->id,
                'title' => $row->title,
                'message' => $row->message,
                'type' => $row->type ?? $this->notificationType((string) $row->title),
                'status' => empty($row->read_at) ? 'baru' : 'dibaca',
                'created_at' => $row->created_at,
                'action_text' => $row->action_text ?? null,
            ])
            ->all();

        return [
            'unread_count' => DB::table('app_notifications')
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->count(),
            'recent' => $recent,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function recentOrderSummary(User $user): array
    {
        if (! Schema::hasTable('orders')) {
            return [
                'total_count' => 0,
                'active_count' => 0,
                'recent' => [],
            ];
        }

        $query = DB::table('orders as o')->where('o.user_id', $user->id);
        $totalCount = (clone $query)->count();
        $activeCount = (clone $query)
            ->whereNotIn('o.status', ['done', 'completed', 'cancelled', 'rejected'])
            ->count();

        $select = [
            'o.id',
            'o.status',
            'o.payment_status',
            'o.total_harga',
            'o.created_at',
        ];

        $hasOrderCode = Schema::hasColumn('orders', 'order_code');
        $hasOrderServiceType = Schema::hasColumn('orders', 'service_type');

        if ($hasOrderCode) {
            $select[] = 'o.order_code';
        }

        if ($hasOrderServiceType) {
            $select[] = 'o.service_type';
        }

        $recentQuery = DB::table('orders as o')
            ->where('o.user_id', $user->id)
            ->orderByDesc('o.created_at')
            ->orderByDesc('o.id')
            ->limit(5);

        if (Schema::hasTable('merchants')) {
            $recentQuery->leftJoin('merchants as m', 'm.id', '=', 'o.merchant_id');
            $select[] = 'm.business_name as merchant_name';
            $select[] = 'm.merchant_type';
        }

        return [
            'total_count' => $totalCount,
            'active_count' => $activeCount,
            'recent' => $recentQuery->select($select)
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (string) (($hasOrderCode && isset($row->order_code) && $row->order_code !== null)
                        ? $row->order_code
                        : $row->id),
                    'database_id' => (string) $row->id,
                    'merchant_name' => $row->merchant_name ?? 'Merchant',
                    'service' => ($hasOrderServiceType && isset($row->service_type) && $row->service_type !== null)
                        ? $row->service_type
                        : ($row->merchant_type ?? ''),
                    'status' => $row->status,
                    'payment_status' => $row->payment_status,
                    'total_amount' => (float) ($row->total_harga ?? 0),
                    'created_at' => $row->created_at,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recommendations(User $user): array
    {
        $fallback = [
            [
                'id' => 'rec-1',
                'name' => 'Paket Menu Harian',
                'description' => 'Sering dipesan pengguna kos',
                'price' => 25000,
                'image_url' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=800',
            ],
            [
                'id' => 'rec-2',
                'name' => 'Cuci Lipat Regular',
                'description' => 'Layanan laundry praktis',
                'price' => 8000,
                'image_url' => 'https://images.unsplash.com/photo-1517677200551-7920f4b53198?w=800',
            ],
        ];

        if (! Schema::hasTable('orders') || ! Schema::hasTable('order_items') || ! Schema::hasTable('products')) {
            return $fallback;
        }

        $hasOrderServiceType = Schema::hasColumn('orders', 'service_type');
        $hasProductServiceType = Schema::hasColumn('products', 'service_type');
        $hasProductImage = Schema::hasColumn('products', 'image_url');

        if (! $hasOrderServiceType && ! $hasProductServiceType) {
            return $fallback;
        }

        $serviceCondition = match ([$hasOrderServiceType, $hasProductServiceType]) {
            [true, true] => "COALESCE(o.service_type, p.service_type, '') IN ('laundry', 'catering')",
            [true, false] => "COALESCE(o.service_type, '') IN ('laundry', 'catering')",
            [false, true] => "COALESCE(p.service_type, '') IN ('laundry', 'catering')",
        };

        $groupColumns = ['p.id', 'p.nama_produk', 'p.deskripsi', 'p.harga'];
        $selectColumns = [
            'p.id',
            'p.nama_produk',
            'p.deskripsi',
            'p.harga',
        ];

        if ($hasProductImage) {
            $groupColumns[] = 'p.image_url';
            $selectColumns[] = 'p.image_url';
        }

        $rows = DB::table('orders as o')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->where('o.user_id', $user->id)
            ->whereRaw($serviceCondition)
            ->groupBy($groupColumns)
            ->orderByDesc(DB::raw('COUNT(oi.id)'))
            ->orderByDesc(DB::raw('MAX(o.created_at)'))
            ->limit(6)
            ->selectRaw(sprintf(
                '%s, COUNT(oi.id) as order_count, MAX(o.created_at) as last_ordered_at',
                implode(', ', $selectColumns),
            ))
            ->get();

        if ($rows->isEmpty()) {
            return $fallback;
        }

        return $rows
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'name' => $row->nama_produk ?? '',
                'description' => $row->deskripsi ?? 'Sering Anda pesan',
                'price' => (float) ($row->harga ?? 0),
                'image_url' => $row->image_url ?? '',
            ])
            ->all();
    }

    private function activeUntil(object $activeRent): ?string
    {
        if (! Schema::hasTable('payment_history')) {
            return null;
        }

        $paidPeriods = DB::table('payment_history')
            ->where('registration_id', $activeRent->registration_id)
            ->where('payment_status', 'paid')
            ->count();

        if ($paidPeriods <= 0) {
            return null;
        }

        $date = $activeRent->start_date ? Carbon::parse($activeRent->start_date) : now();

        return match ($activeRent->rental_type) {
            'daily' => $date->addDays($paidPeriods)->toDateString(),
            'yearly' => $date->addYears($paidPeriods)->toDateString(),
            default => $date->addMonths($paidPeriods)->toDateString(),
        };
    }

    private function dateFromPeriodKey(?string $period, ?string $rentalType, ?string $startDate = null): string
    {
        $rentalType = $rentalType ?: 'monthly';
        $period = $period ?: $this->periodKeyFromStartDate($startDate, $rentalType);
        $dueDay = 5;

        if ($startDate) {
            $dueDay = max(1, min(31, (int) Carbon::parse($startDate)->format('d')));
        }

        if ($rentalType === 'daily') {
            return Carbon::parse($period)->addDay()->toDateString();
        }

        if ($rentalType === 'yearly') {
            $monthDay = $startDate ? Carbon::parse($startDate)->format('m-d') : '01-01';

            return Carbon::parse($period . '-' . $monthDay)->addYear()->toDateString();
        }

        $date = Carbon::parse($period . '-01');
        $date->day(min($dueDay, $date->daysInMonth));

        return $date->addMonth()->toDateString();
    }

    private function periodKeyFromStartDate(?string $startDate, ?string $rentalType): string
    {
        $date = $startDate ? Carbon::parse($startDate) : now();

        return match ($rentalType) {
            'daily' => $date->format('Y-m-d'),
            'yearly' => $date->format('Y'),
            default => $date->format('Y-m'),
        };
    }

    private function paymentLimitText(string $date): string
    {
        return 'Batas bayar ' . Carbon::parse($date)->addDay()->translatedFormat('j M');
    }

    private function billProgress(): float
    {
        return min(1, max(0.15, ((float) now()->format('d')) / 30));
    }

    private function notificationType(string $title): string
    {
        $title = strtolower($title);

        if (str_contains($title, 'promo')) {
            return 'promo';
        }

        if (str_contains($title, 'bayar')) {
            return 'payment';
        }

        return 'order';
    }

    private function hasKosTables(): bool
    {
        return Schema::hasTable('kos_listings')
            && Schema::hasTable('kos_rooms')
            && Schema::hasTable('room_registrations');
    }

    private function activatePaidRegistrations(User $user): void
    {
        if (! $this->hasKosTables() || ! Schema::hasTable('payment_history')) {
            return;
        }

        $rows = DB::table('room_registrations as rr')
            ->join('payment_history as ph', 'ph.registration_id', '=', 'rr.id')
            ->where('rr.user_id', $user->id)
            ->whereIn('rr.status', ['pending', 'approved'])
            ->where('ph.payment_status', 'paid')
            ->select(['rr.id', 'rr.room_id'])
            ->distinct()
            ->get();

        foreach ($rows as $row) {
            DB::transaction(function () use ($row): void {
                DB::table('room_registrations')
                    ->where('id', $row->id)
                    ->update([
                        'status' => 'active',
                        'start_date' => DB::raw('COALESCE(start_date, CURDATE())'),
                        'end_date' => null,
                        'updated_at' => now(),
                    ]);

                DB::table('kos_rooms')
                    ->where('id', $row->room_id)
                    ->update([
                        'status' => 'occupied',
                        'updated_at' => now(),
                    ]);
            });
        }
    }
}
