<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OwnerFinanceService
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function finance(User $user, array $params = []): array
    {
        $ownerId = $this->ownerContext->ownerId($user);

        if (! $this->tablesAvailable()) {
            return [
                'totalPaid' => 0,
                'summary' => [
                    'paid' => 0,
                    'unpaid' => 0,
                    'overdue' => 0,
                ],
                'occupancy' => [
                    'efficiency' => 0,
                    'occupied' => 0,
                    'total' => 0,
                ],
                'charts' => $this->emptyCharts(),
                'payments' => [],
            ];
        }

        // 1. Calculate occupancy (all-time)
        $roomSummary = $this->roomOccupancy($ownerId);
        $occupancy = [
            'efficiency' => $roomSummary['occupancyRate'],
            'occupied' => $roomSummary['occupiedRooms'],
            'total' => $roomSummary['totalRooms'],
        ];

        // 2. Base payment query for counts and total paid, filtered by period
        $baseQuery = $this->ownerPaymentQuery($ownerId);
        $filteredQuery = $this->applyPeriodFilter(clone $baseQuery, $params);

        // Counts of payment status for the selected period
        $statusCounts = [
            'paid' => 0,
            'unpaid' => 0,
            'overdue' => 0,
            'cancelled' => 0,
        ];
        $rows = (clone $filteredQuery)
            ->select('ph.payment_status', DB::raw('COUNT(*) as total'))
            ->groupBy('ph.payment_status')
            ->get();

        foreach ($rows as $row) {
            $status = strtolower((string) ($row->payment_status ?? ''));
            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status] = (int) $row->total;
            }
        }

        $summary = [
            'paid' => $statusCounts['paid'],
            'unpaid' => $statusCounts['unpaid'],
            'overdue' => $statusCounts['overdue'],
        ];

        // Total paid amount for the selected period
        $totalPaid = (int) (clone $filteredQuery)
            ->where('ph.payment_status', 'paid')
            ->sum('ph.amount');

        // 3. Charts: we pass parameters so that charts are generated relative to selection
        $selectedDate = now();
        if (!empty($params['date'])) {
            try { $selectedDate = Carbon::parse($params['date']); } catch (\Throwable $e) {}
        }
        $selectedYear = (int) now()->format('Y');
        if (!empty($params['year'])) {
            $selectedYear = (int) $params['year'];
        } elseif (($params['period'] ?? '') === 'month' && !empty($params['month'])) {
            try { $selectedYear = (int) Carbon::parse($params['month'] . '-01')->format('Y'); } catch (\Throwable $e) {}
        }

        $paymentsList = $this->payments($ownerId);

        return [
            'totalPaid' => $totalPaid,
            'summary' => $summary,
            'occupancy' => $occupancy,
            'charts' => [
                'daily' => $this->dailyChart($ownerId, $selectedDate),
                'monthly' => $this->monthlyChart($ownerId, $selectedYear),
                'yearly' => $this->yearlyChart($ownerId, $selectedYear),
            ],
            'payments' => $paymentsList,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function confirmPayment(User $user, int $paymentId): array
    {
        $ownerId = $this->ownerContext->ownerId($user);
        $this->ensureTables();

        $row = $this->paymentRow($ownerId, $paymentId);
        if (! $row) {
            throw new RuntimeException('Pembayaran tidak ditemukan', 404);
        }

        $status = strtolower((string) ($row->payment_status ?? ''));
        if (! in_array($status, ['unpaid', 'overdue'], true)) {
            throw new RuntimeException('Hanya pembayaran unpaid atau overdue yang bisa dikonfirmasi', 400);
        }

        DB::table('payment_history')
            ->where('id', $paymentId)
            ->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);

        $updated = $this->paymentRow($ownerId, $paymentId);
        if (! $updated) {
            throw new RuntimeException('Pembayaran tidak ditemukan setelah diperbarui', 404);
        }

        return $this->paymentPayload($updated);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function payments(string $ownerId): array
    {
        return $this->ownerPaymentQuery($ownerId)
            ->select($this->paymentSelectColumns())
            ->orderByRaw('COALESCE(ph.paid_at, ph.created_at) DESC')
            ->orderByDesc('ph.id')
            ->limit(100)
            ->get()
            ->map(fn (object $row): array => $this->paymentPayload($row))
            ->all();
    }

    private function applyPeriodFilter($query, array $params)
    {
        $period = $params['period'] ?? 'day';

        if ($period === 'month' && !empty($params['month'])) {
            try {
                $date = Carbon::parse($params['month'] . '-01');
                $start = $date->copy()->startOfMonth();
                $end = $date->copy()->endOfMonth();
                return $query->whereBetween(DB::raw('COALESCE(ph.paid_at, ph.created_at)'), [$start, $end]);
            } catch (\Throwable $e) {
            }
        } elseif ($period === 'year' && !empty($params['year'])) {
            $year = (int) $params['year'];
            if ($year > 0) {
                return $query->whereYear(DB::raw('COALESCE(ph.paid_at, ph.created_at)'), $year);
            }
        } elseif ($period === 'day' && !empty($params['date'])) {
            try {
                $date = Carbon::parse($params['date']);
                return $query->whereDate(DB::raw('COALESCE(ph.paid_at, ph.created_at)'), $date->toDateString());
            } catch (\Throwable $e) {
            }
        }

        return $query;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dailyChart(string $ownerId, Carbon $endDate = null): array
    {
        $end = $endDate ?: Carbon::today();
        $start = $end->copy()->subDays(6);

        $amounts = $this->paidAmountsByDate(
            $ownerId,
            $start->copy()->startOfDay(),
            $end->copy()->endOfDay(),
        );

        $items = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            $items[] = [
                'label' => $this->dayLabel((int) $date->dayOfWeekIso),
                'amount' => $amounts[$key] ?? 0,
                'filterValue' => $key,
            ];
        }

        return $this->normalizeChart($items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function monthlyChart(string $ownerId, int $year = null): array
    {
        $year = $year ?: (int) now()->format('Y');
        $amounts = $this->paidAmountsByMonth($ownerId, $year);
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $items = [];
        for ($month = 1; $month <= 12; $month++) {
            $items[] = [
                'label' => $labels[$month - 1],
                'amount' => $amounts[$month] ?? 0,
                'filterValue' => sprintf('%04d-%02d', $year, $month),
            ];
        }

        return $this->normalizeChart($items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function yearlyChart(string $ownerId, int $endYear = null): array
    {
        $endYear = $endYear ?: (int) now()->format('Y');
        $startYear = $endYear - 4;
        $amounts = $this->paidAmountsByYear($ownerId, $startYear, $endYear);

        $items = [];
        for ($year = $startYear; $year <= $endYear; $year++) {
            $items[] = [
                'label' => (string) $year,
                'amount' => $amounts[$year] ?? 0,
                'filterValue' => (string) $year,
            ];
        }

        return $this->normalizeChart($items);
    }

    /**
     * @return array<string, int>
     */
    private function paidAmountsByDate(string $ownerId, Carbon $start, Carbon $end): array
    {
        $rows = $this->ownerPaymentQuery($ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereNotNull('ph.paid_at')
            ->whereBetween('ph.paid_at', [$start, $end])
            ->selectRaw('DATE(ph.paid_at) as bucket, SUM(ph.amount) as total')
            ->groupBy(DB::raw('DATE(ph.paid_at)'))
            ->get();

        $amounts = [];
        foreach ($rows as $row) {
            $amounts[(string) $row->bucket] = (int) $row->total;
        }

        return $amounts;
    }

    /**
     * @return array<int, int>
     */
    private function paidAmountsByMonth(string $ownerId, int $year): array
    {
        $rows = $this->ownerPaymentQuery($ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereNotNull('ph.paid_at')
            ->whereYear('ph.paid_at', $year)
            ->selectRaw('MONTH(ph.paid_at) as bucket, SUM(ph.amount) as total')
            ->groupBy(DB::raw('MONTH(ph.paid_at)'))
            ->get();

        $amounts = [];
        foreach ($rows as $row) {
            $amounts[(int) $row->bucket] = (int) $row->total;
        }

        return $amounts;
    }

    /**
     * @return array<int, int>
     */
    private function paidAmountsByYear(string $ownerId, int $startYear, int $endYear): array
    {
        $rows = $this->ownerPaymentQuery($ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereNotNull('ph.paid_at')
            ->whereYear('ph.paid_at', '>=', $startYear)
            ->whereYear('ph.paid_at', '<=', $endYear)
            ->selectRaw('YEAR(ph.paid_at) as bucket, SUM(ph.amount) as total')
            ->groupBy(DB::raw('YEAR(ph.paid_at)'))
            ->get();

        $amounts = [];
        foreach ($rows as $row) {
            $amounts[(int) $row->bucket] = (int) $row->total;
        }

        return $amounts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function normalizeChart(array $items): array
    {
        $max = 0;
        foreach ($items as $item) {
            $max = max($max, (int) ($item['amount'] ?? 0));
        }

        return array_map(
            fn (array $item): array => [
                'label' => $item['label'],
                'amount' => (int) ($item['amount'] ?? 0),
                'value' => $max > 0 ? round(((int) ($item['amount'] ?? 0)) / $max, 4) : 0.0,
                'proportion' => $max > 0 ? round(((int) ($item['amount'] ?? 0)) / $max, 4) : 0.0,
                'filterValue' => $item['filterValue'] ?? '',
            ],
            $items,
        );
    }

    /**
     * @return array<string, int>
     */
    private function roomOccupancy(string $ownerId): array
    {
        if (! Schema::hasTable('kos_rooms') || ! Schema::hasTable('kos_listings')) {
            return ['occupancyRate' => 0, 'occupiedRooms' => 0, 'totalRooms' => 0];
        }

        $query = DB::table('kos_rooms as r')
            ->join('kos_listings as k', 'k.id', '=', 'r.kos_id')
            ->where('k.owner_id', $ownerId);

        $totalRooms = (int) (clone $query)->count();
        $occupiedRooms = Schema::hasColumn('kos_rooms', 'status')
            ? (int) (clone $query)->where('r.status', 'occupied')->count()
            : 0;

        return [
            'occupancyRate' => $totalRooms > 0 ? (int) round(($occupiedRooms / $totalRooms) * 100) : 0,
            'occupiedRooms' => $occupiedRooms,
            'totalRooms' => $totalRooms,
        ];
    }

    private function deltaLabel(string $ownerId): string
    {
        $now = now();
        $currentStart = $now->copy()->startOfMonth();
        $currentEnd = $now->copy()->endOfMonth();
        $previousStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $previousEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $current = (int) $this->ownerPaymentQuery($ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereBetween('ph.paid_at', [$currentStart, $currentEnd])
            ->sum('ph.amount');

        $previous = (int) $this->ownerPaymentQuery($ownerId)
            ->where('ph.payment_status', 'paid')
            ->whereBetween('ph.paid_at', [$previousStart, $previousEnd])
            ->sum('ph.amount');

        if ($previous <= 0) {
            return $current > 0 ? '+100% vs bln lalu' : 'Belum tersedia';
        }

        $delta = (($current - $previous) / $previous) * 100;
        $prefix = $delta >= 0 ? '+' : '';

        return $prefix . number_format($delta, 1, ',', '.') . '% vs bln lalu';
    }

    private function paymentRow(string $ownerId, int $paymentId): ?object
    {
        return $this->ownerPaymentQuery($ownerId)
            ->where('ph.id', $paymentId)
            ->select($this->paymentSelectColumns())
            ->first();
    }

    /**
     * @return array<int, mixed>
     */
    private function paymentSelectColumns(): array
    {
        return [
            'ph.id',
            'ph.registration_id',
            'ph.amount',
            'ph.period_month',
            'ph.payment_status',
            'ph.payment_method',
            'ph.proof_url',
            'ph.paid_at',
            'ph.created_at',
            $this->tenantNameSelect(),
            'r.room_number',
            'k.title as kos_title',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentPayload(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'registrationId' => (string) $row->registration_id,
            'tenantName' => (string) ($row->tenant_name ?? 'User'),
            'roomNumber' => (string) ($row->room_number ?? '-'),
            'kosTitle' => (string) ($row->kos_title ?? 'Kos'),
            'amount' => (int) ($row->amount ?? 0),
            'periodMonth' => (string) ($row->period_month ?? ''),
            'paymentStatus' => (string) ($row->payment_status ?? 'unpaid'),
            'paymentMethod' => $row->payment_method,
            'proofUrl' => $row->proof_url,
            'paidAt' => $row->paid_at ? Carbon::parse((string) $row->paid_at)->toDateString() : null,
        ];
    }

    private function ownerPaymentQuery(string $ownerId)
    {
        return DB::table('payment_history as ph')
            ->join('room_registrations as rr', 'rr.id', '=', 'ph.registration_id')
            ->join('users as u', 'u.id', '=', 'rr.user_id')
            ->join('kos_rooms as r', 'r.id', '=', 'rr.room_id')
            ->join('kos_listings as k', 'k.id', '=', 'rr.kos_id')
            ->where('k.owner_id', $ownerId)
            ->whereColumn('r.kos_id', 'k.id');
    }

    private function tenantNameSelect(): mixed
    {
        if (Schema::hasColumn('users', 'display_name')) {
            return 'u.display_name as tenant_name';
        }

        if (Schema::hasColumn('users', 'name')) {
            return 'u.name as tenant_name';
        }

        if (Schema::hasColumn('users', 'email')) {
            return 'u.email as tenant_name';
        }

        return DB::raw("'User' as tenant_name");
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(): array
    {
        return [
            'totalPaid' => 0,
            'paidCount' => 0,
            'unpaidCount' => 0,
            'overdueCount' => 0,
            'cancelledCount' => 0,
            'deltaLabel' => 'Belum tersedia',
            'occupancyRate' => 0,
            'occupiedRooms' => 0,
            'totalRooms' => 0,
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function emptyCharts(): array
    {
        return [
            'daily' => $this->dailyChartSkeleton(),
            'monthly' => $this->monthlyChartSkeleton(),
            'yearly' => $this->yearlyChartSkeleton(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dailyChartSkeleton(): array
    {
        $end = Carbon::today();
        $start = $end->copy()->subDays(6);
        $items = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $items[] = [
                'label' => $this->dayLabel((int) $date->dayOfWeekIso),
                'amount' => 0,
                'value' => 0.0,
                'proportion' => 0.0,
                'filterValue' => $date->toDateString(),
            ];
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function monthlyChartSkeleton(): array
    {
        $year = (int) now()->format('Y');
        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $items = [];
        foreach ($labels as $index => $label) {
            $items[] = [
                'label' => $label,
                'amount' => 0,
                'value' => 0.0,
                'proportion' => 0.0,
                'filterValue' => sprintf('%04d-%02d', $year, $index + 1),
            ];
        }
        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function yearlyChartSkeleton(): array
    {
        $endYear = (int) now()->format('Y');
        $items = [];
        for ($year = $endYear - 4; $year <= $endYear; $year++) {
            $items[] = [
                'label' => (string) $year,
                'amount' => 0,
                'value' => 0.0,
                'proportion' => 0.0,
                'filterValue' => (string) $year,
            ];
        }

        return $items;
    }

    private function dayLabel(int $dayOfWeekIso): string
    {
        return match ($dayOfWeekIso) {
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
            default => 'Min',
        };
    }

    private function ensureTables(): void
    {
        if (! $this->tablesAvailable()) {
            throw new RuntimeException('Data keuangan belum tersedia', 500);
        }
    }

    private function tablesAvailable(): bool
    {
        foreach (['payment_history', 'room_registrations', 'users', 'kos_rooms', 'kos_listings'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }
}
