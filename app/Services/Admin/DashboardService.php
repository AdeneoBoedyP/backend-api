<?php

namespace App\Services\Admin;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardService
{
    public function getDashboardData(): array
    {
        $occupancy = $this->getOccupancySummary();
        $monthlyRevenue = $this->getMonthlyRevenue();
        $monthlyRegistrations = $this->getMonthlyRegistrations();

        return [
            'stats' => [
                'totalUsers' => DB::table('users')->count(),

                'totalOwners' => DB::table('users')
                    ->where('role', 'owner')
                    ->count(),

                'totalMerchants' => DB::table('merchants')
                    ->count(),

                'totalKos' => DB::table('kos_listings')
                    ->count(),

                'totalRooms' => $occupancy['totalRooms'],

                'activeTenants' => DB::table('room_registrations')
                    ->whereIn('status', ['approved', 'active'])
                    ->count(),

                'totalOrders' => DB::table('orders')
                    ->count(),

                'totalRevenue' => DB::table('orders')
                    ->sum('total_harga'),
            ],

            'occupancy' => $occupancy,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyRegistrations' => $monthlyRegistrations,
            'analyticsInsights' => [
                'revenueGrowth' => $this->calculateMonthlyGrowth($monthlyRevenue['values']),
                'registrationGrowth' => $this->calculateMonthlyGrowth($monthlyRegistrations['values']),
            ],
            'recentPayments' => $this->getRecentPayments(),
            'recentRegistrations' => $this->getRecentRegistrations(),
            'topMerchants' => $this->getTopMerchants(),
        ];
    }

    private function getOccupancySummary(): array
    {
        $roomStatuses = DB::table('kos_rooms')
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalRooms = (int) $roomStatuses->sum();
        $occupiedRooms = (int) ($roomStatuses['occupied'] ?? 0);

        return [
            'totalRooms' => $totalRooms,
            'availableRooms' => (int) ($roomStatuses['available'] ?? 0),
            'occupiedRooms' => $occupiedRooms,
            'maintenanceRooms' => (int) ($roomStatuses['maintenance'] ?? 0),
            'occupancyRate' => $totalRooms > 0 ? ($occupiedRooms / $totalRooms) * 100 : 0,
        ];
    }

    private function getMonthlyRevenue(): array
    {
        $rows = DB::table('orders')
            ->selectRaw("DATE_FORMAT(created_at,'%Y-%m') as month")
            ->selectRaw('SUM(total_harga) as revenue')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'labels' => $rows->pluck('month')
                ->map(fn ($month) => Carbon::createFromFormat('Y-m', $month)->format('M Y'))
                ->all(),
            'values' => $rows->pluck('revenue')
                ->map(fn ($revenue) => (float) $revenue)
                ->all(),
        ];
    }

    private function getMonthlyRegistrations(): array
    {
        $rows = DB::table('room_registrations')
            ->selectRaw("DATE_FORMAT(registered_at,'%Y-%m') as month")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'labels' => $rows->pluck('month')
                ->map(fn ($month) => Carbon::createFromFormat('Y-m', $month)->format('M Y'))
                ->all(),
            'values' => $rows->pluck('total')
                ->map(fn ($total) => (int) $total)
                ->all(),
        ];
    }

    private function calculateMonthlyGrowth(array $values): array
    {
        $latest = (float) end($values);
        $previous = count($values) > 1 ? (float) $values[count($values) - 2] : 0;

        $growth = match (true) {
            $previous > 0 => (($latest - $previous) / $previous) * 100,
            $latest > 0 => 100,
            default => 0,
        };

        return [
            'latest' => $latest,
            'previous' => $previous,
            'percentage' => $growth,
        ];
    }

    private function getRecentPayments(): Collection
    {
        return DB::table('payment_history')
            ->join('room_registrations', 'room_registrations.id', '=', 'payment_history.registration_id')
            ->join('users', 'users.id', '=', 'room_registrations.user_id')
            ->join('kos_listings', 'kos_listings.id', '=', 'room_registrations.kos_id')
            ->select([
                'payment_history.id',
                'payment_history.amount',
                'payment_history.payment_status',
                'payment_history.payment_method',
                'payment_history.paid_at',
                'payment_history.created_at',
                'users.display_name as tenant_name',
                'kos_listings.title as kos_name',
            ])
            ->latest('payment_history.created_at')
            ->limit(10)
            ->get();
    }

    private function getRecentRegistrations(): Collection
    {
        return DB::table('room_registrations')
            ->join('users', 'users.id', '=', 'room_registrations.user_id')
            ->join('kos_listings', 'kos_listings.id', '=', 'room_registrations.kos_id')
            ->join('kos_rooms', 'kos_rooms.id', '=', 'room_registrations.room_id')
            ->select([
                'room_registrations.id',
                'room_registrations.status',
                'room_registrations.registered_at',
                'users.display_name as user_name',
                'kos_listings.title as kos_name',
                'kos_rooms.room_number',
            ])
            ->latest('room_registrations.registered_at')
            ->limit(10)
            ->get();
    }

    private function getTopMerchants(): Collection
    {
        return DB::table('orders')
            ->join('merchants', 'merchants.id', '=', 'orders.merchant_id')
            ->select([
                'merchants.id',
                'merchants.business_name',
                'merchants.merchant_type',
            ])
            ->selectRaw('COUNT(orders.id) as total_orders')
            ->selectRaw('SUM(orders.total_harga) as total_revenue')
            ->groupBy([
                'merchants.id',
                'merchants.business_name',
                'merchants.merchant_type',
            ])
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();
    }
}
