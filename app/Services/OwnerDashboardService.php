<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OwnerDashboardService
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        $ownerId = $this->ownerContext->ownerId($user);

        return [
            'statistics' => $this->statistics($ownerId),
            'revenue' => $this->revenue($ownerId),
            'activities' => $this->recentActivities($ownerId),
            'dueSoon' => $this->dueSoon($ownerId),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function statistics(string $ownerId): array
    {
        $roomSummary = $this->roomSummary($ownerId);

        return [
            'total' => $roomSummary['totalRooms'],
            'occupied' => $roomSummary['occupiedRooms'],
            'available' => $roomSummary['availableRooms'],
            'maintenance' => $roomSummary['maintenanceRooms'],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function roomSummary(string $ownerId): array
    {
        $summary = [
            'totalRooms' => 0,
            'occupiedRooms' => 0,
            'availableRooms' => 0,
            'maintenanceRooms' => 0,
        ];

        if (! $this->hasListingAndRoomTables()) {
            return $summary;
        }

        if (! Schema::hasColumn('kos_rooms', 'status')) {
            $summary['totalRooms'] = (int) DB::table('kos_rooms as r')
                ->join('kos_listings as k', 'k.id', '=', 'r.kos_id')
                ->where('k.owner_id', $ownerId)
                ->count();

            return $summary;
        }

        $rows = DB::table('kos_rooms as r')
            ->join('kos_listings as k', 'k.id', '=', 'r.kos_id')
            ->where('k.owner_id', $ownerId)
            ->select('r.status', DB::raw('COUNT(*) as total'))
            ->groupBy('r.status')
            ->get();

        foreach ($rows as $row) {
            $status = strtolower((string) ($row->status ?? ''));
            $count = (int) $row->total;
            $summary['totalRooms'] += $count;

            if ($status === 'occupied') {
                $summary['occupiedRooms'] = $count;
            } elseif ($status === 'available') {
                $summary['availableRooms'] = $count;
            } elseif ($status === 'maintenance') {
                $summary['maintenanceRooms'] = $count;
            }
        }

        return $summary;
    }

    /**
     * @return array<string, int>
     */
    private function listingSummary(string $ownerId): array
    {
        if (! Schema::hasTable('kos_listings')) {
            return ['totalListings' => 0];
        }

        return [
            'totalListings' => (int) DB::table('kos_listings')
                ->where('owner_id', $ownerId)
                ->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function tenantSummary(string $ownerId): array
    {
        $summary = [
            'pendingRegistrations' => 0,
            'approvedRegistrations' => 0,
            'activeTenants' => 0,
            'completedRegistrations' => 0,
            'rejectedRegistrations' => 0,
        ];

        if (! $this->hasTenantTables()) {
            return $summary;
        }

        $rows = DB::table('room_registrations as rr')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->where('k.owner_id', $ownerId)
            ->select('rr.status', DB::raw('COUNT(*) as total'))
            ->groupBy('rr.status')
            ->get();

        foreach ($rows as $row) {
            $status = strtolower((string) ($row->status ?? ''));
            $count = (int) $row->total;

            if ($status === 'pending') {
                $summary['pendingRegistrations'] = $count;
            } elseif ($status === 'approved') {
                $summary['approvedRegistrations'] = $count;
                $summary['activeTenants'] += $count;
            } elseif ($status === 'active') {
                $summary['activeTenants'] += $count;
            } elseif ($status === 'completed') {
                $summary['completedRegistrations'] = $count;
            } elseif ($status === 'rejected') {
                $summary['rejectedRegistrations'] = $count;
            }
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function revenue(string $ownerId): array
    {
        $monthlyRevenue = 0;
        $growth = 'Belum tersedia';

        if (! Schema::hasTable('payment_history') || ! Schema::hasTable('room_registrations') || ! Schema::hasTable('kos_listings')) {
            return [
                'monthly' => $monthlyRevenue,
                'growth' => $growth,
            ];
        }

        $now = now();
        $currentStart = $now->copy()->startOfMonth();
        $currentEnd = $now->copy()->endOfMonth();
        $previousStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $previousEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $current = (int) DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->where('k.owner_id', $ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereBetween('ph.paid_at', [$currentStart, $currentEnd])
            ->sum('ph.amount');

        $previous = (int) DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->where('k.owner_id', $ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereBetween('ph.paid_at', [$previousStart, $previousEnd])
            ->sum('ph.amount');

        if ($previous <= 0) {
            $growth = $current > 0 ? '+100% vs bln lalu' : '0% vs bln lalu';
        } else {
            $delta = (($current - $previous) / $previous) * 100;
            $prefix = $delta >= 0 ? '+' : '';
            $growth = $prefix . number_format($delta, 1, ',', '.') . '% vs bln lalu';
        }

        return [
            'monthly' => $current,
            'growth' => $growth,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentActivities(string $ownerId): array
    {
        if (! $this->hasTenantTables()) {
            return [];
        }

        $displayNameSelect = Schema::hasColumn('users', 'display_name')
            ? 'u.display_name'
            : DB::raw("'User' as display_name");
        $reviewedAtSelect = Schema::hasColumn('room_registrations', 'reviewed_at')
            ? 'rr.reviewed_at'
            : DB::raw('NULL as reviewed_at');
        $updatedAtSelect = Schema::hasColumn('room_registrations', 'updated_at')
            ? 'rr.updated_at'
            : DB::raw('NULL as updated_at');
        $orderColumns = ['rr.registered_at'];
        if (Schema::hasColumn('room_registrations', 'updated_at')) {
            array_unshift($orderColumns, 'rr.updated_at');
        }
        if (Schema::hasColumn('room_registrations', 'reviewed_at')) {
            array_unshift($orderColumns, 'rr.reviewed_at');
        }

        return DB::table('room_registrations as rr')
            ->join('users as u', 'u.id', '=', 'rr.user_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->where('k.owner_id', $ownerId)
            ->whereIn('rr.status', ['pending', 'approved', 'rejected'])
            ->select([
                'rr.id',
                'rr.status',
                'rr.registered_at',
                $reviewedAtSelect,
                $updatedAtSelect,
                $displayNameSelect,
                'k.title as kos_name',
                'r.room_number',
            ])
            ->orderByRaw('COALESCE(' . implode(', ', $orderColumns) . ') DESC')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => $this->activityPayload($row))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dueSoon(string $ownerId): array
    {
        if (! $this->hasTenantTables() || ! Schema::hasTable('payment_history')) {
            return [];
        }

        $displayNameSelect = Schema::hasColumn('users', 'display_name')
            ? 'u.display_name'
            : DB::raw("'User' as display_name");

        $rows = DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('users as u', 'u.id', '=', 'rr.user_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->where('k.owner_id', $ownerId)
            ->whereIn('ph.payment_status', ['unpaid', 'overdue'])
            ->select([
                'ph.id',
                'ph.created_at',
                'ph.payment_status',
                $displayNameSelect,
                'r.room_number',
            ])
            ->orderBy('ph.created_at', 'asc')
            ->limit(5)
            ->get();

        $dueSoonList = [];
        foreach ($rows as $row) {
            $createdAt = \Carbon\Carbon::parse($row->created_at);
            // Let's assume rent is due 7 days after the payment record is created.
            $dueDate = $createdAt->copy()->addDays(7);
            $diffInDays = (int) now()->diffInDays($dueDate, false);

            if ($row->payment_status === 'overdue' || $diffInDays < 0) {
                $inDaysText = 'Jatuh Tempo';
            } elseif ($diffInDays === 0) {
                $inDaysText = 'Hari Ini';
            } else {
                $inDaysText = $diffInDays . ' hari';
            }

            $dueSoonList[] = [
                'id' => (int) $row->id,
                'name' => (string) ($row->display_name ?? 'User'),
                'room' => (string) ($row->room_number ?? '-'),
                'inDays' => $inDaysText,
            ];
        }

        return $dueSoonList;
    }

    /**
     * @return array<string, mixed>
     */
    private function activityPayload(object $row): array
    {
        $status = strtolower((string) ($row->status ?? 'pending'));
        $room = (string) ($row->room_number ?? '-');
        $kosName = (string) ($row->kos_name ?? 'Kos');
        $tenantName = (string) ($row->display_name ?? 'User');
        $createdAt = $row->reviewed_at ?? $row->updated_at ?? $row->registered_at ?? null;

        $title = match ($status) {
            'approved' => 'Penghuni Disetujui',
            'rejected' => 'Pengajuan Ditolak',
            default => 'Penghuni Baru',
        };

        $statusText = match ($status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => 'Menunggu persetujuan',
        };

        $color = match ($status) {
            'approved' => '4283182928', // 0xFF4CAF50 (Green)
            'rejected' => '4294198070', // 0xFFF44336 (Red)
            default => '4294940672',    // 0xFFFF9800 (Orange)
        };

        return [
            'id' => (string) ($row->id ?? ''),
            'type' => 'tenant',
            'status' => $status,
            'title' => $title,
            'subtitle' => $tenantName . ' - Kamar ' . $room . ' - ' . $kosName . ' - ' . $statusText,
            'time' => $this->relativeTime($createdAt),
            'createdAt' => $createdAt ? (string) $createdAt : null,
            'color' => $color,
        ];
    }

    private function relativeTime(mixed $value): string
    {
        if (! $value) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->diffForHumans();
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    private function hasListingAndRoomTables(): bool
    {
        return Schema::hasTable('kos_listings') && Schema::hasTable('kos_rooms');
    }

    private function hasTenantTables(): bool
    {
        return Schema::hasTable('kos_listings')
            && Schema::hasTable('kos_rooms')
            && Schema::hasTable('room_registrations')
            && Schema::hasTable('users');
    }
}
