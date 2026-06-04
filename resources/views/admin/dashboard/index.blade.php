@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')

    @php
        $statCards = [
            [
                'label' => 'Total Users',
                'value' => number_format($stats['totalUsers']),
                'icon' => 'bi-people',
                'class' => 'card-users',
            ],
            [
                'label' => 'Total Owners',
                'value' => number_format($stats['totalOwners']),
                'icon' => 'bi-person-badge',
                'class' => 'card-owners',
            ],
            [
                'label' => 'Total Merchants',
                'value' => number_format($stats['totalMerchants']),
                'icon' => 'bi-shop',
                'class' => 'card-merchants',
            ],
            [
                'label' => 'Total Kos Listings',
                'value' => number_format($stats['totalKos']),
                'icon' => 'bi-building',
                'class' => 'card-kos',
            ],
            [
                'label' => 'Total Rooms',
                'value' => number_format($stats['totalRooms']),
                'icon' => 'bi-door-open',
                'class' => 'card-rooms',
            ],
            [
                'label' => 'Active Tenants',
                'value' => number_format($stats['activeTenants']),
                'icon' => 'bi-person-check',
                'class' => 'card-tenants',
            ],
            [
                'label' => 'Total Orders',
                'value' => number_format($stats['totalOrders']),
                'icon' => 'bi-cart-check',
                'class' => 'card-orders',
            ],
            [
                'label' => 'Total Revenue',
                'value' => 'Rp ' . number_format($stats['totalRevenue'], 0, ',', '.'),
                'icon' => 'bi-cash-stack',
                'class' => 'card-revenue',
            ],
        ];

        $quickLinks = [
            ['label' => 'Users', 'route' => route('admin.users.index')],
            ['label' => 'Owners', 'route' => route('admin.owners.index')],
            ['label' => 'Merchants', 'route' => route('admin.merchants.index')],
            ['label' => 'Kos', 'route' => route('admin.kos.index')],
            ['label' => 'Payments', 'route' => route('admin.payments.index')],
        ];
    @endphp

    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
        <h2 class="mb-0">Dashboard Admin</h2>
        <a href="{{ route('admin.merchant-complaints.index') }}" class="btn btn-outline-danger rounded-pill px-4">
            <i class="bi bi-exclamation-octagon me-1"></i> Pengaduan Merchant
        </a>
    </div>

    <div class="row g-3 mb-4">

        @foreach ($statCards as $card)

            <div class="col-12 col-md-6 col-xl-3">

                <div class="stat-card {{ $card['class'] }}">

                    <div class="stat-header">
                        <span class="stat-icon">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                        <span class="stat-title">
                            {{ $card['label'] }}
                        </span>
                    </div>

                    <div class="stat-value">
                        {{ $card['value'] }}
                    </div>

                </div>

            </div>

        @endforeach

    </div>

    <div class="occupancy-wrapper mb-5">

        <div class="section-title mb-3">
            Occupancy Summary
        </div>

        <div class="row g-3">

            <div class="col-md">
                <div class="occupancy-card occupancy-blue">
                    <i class="bi bi-building"></i>
                    <span>Total Rooms</span>
                    <h3>{{ number_format($occupancy['totalRooms']) }}</h3>
                </div>
            </div>

            <div class="col-md">
                <div class="occupancy-card occupancy-green">
                    <i class="bi bi-check-circle"></i>
                    <span>Available</span>
                    <h3>{{ number_format($occupancy['availableRooms']) }}</h3>
                </div>
            </div>

            <div class="col-md">
                <div class="occupancy-card occupancy-orange">
                    <i class="bi bi-door-closed"></i>
                    <span>Occupied</span>
                    <h3>{{ number_format($occupancy['occupiedRooms']) }}</h3>
                </div>
            </div>

            <div class="col-md">
                <div class="occupancy-card occupancy-red">
                    <i class="bi bi-tools"></i>
                    <span>Maintenance</span>
                    <h3>{{ number_format($occupancy['maintenanceRooms']) }}</h3>
                </div>
            </div>

            <div class="col-md">
                <div class="occupancy-card occupancy-purple">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Occupancy Rate</span>
                    <h3>{{ number_format($occupancy['occupancyRate'], 2) }}%</h3>
                </div>
            </div>

        </div>

    </div>

    @php
        $revValues = $monthlyRevenue['values'] ?? [];
        $revLabels = $monthlyRevenue['labels'] ?? [];
        $revCount = count($revValues);

        $prevRevVal = $revCount > 1 ? $revValues[$revCount - 2] : 0;
        $currRevVal = $revCount > 0 ? $revValues[$revCount - 1] : 0;
        $prevRevLabel = $revCount > 1 ? $revLabels[$revCount - 2] : 'Previous Month';
        $currRevLabel = $revCount > 0 ? $revLabels[$revCount - 1] : 'Current Month';

        $regValues = $monthlyRegistrations['values'] ?? [];
        $regLabels = $monthlyRegistrations['labels'] ?? [];
        $regCount = count($regValues);

        $prevRegVal = $regCount > 1 ? $regValues[$regCount - 2] : 0;
        $currRegVal = $regCount > 0 ? $regValues[$regCount - 1] : 0;
        $prevRegLabel = $regCount > 1 ? $regLabels[$regCount - 2] : 'Previous Month';
        $currRegLabel = $regCount > 0 ? $regLabels[$regCount - 1] : 'Current Month';

        $revenueGrowth = $analyticsInsights['revenueGrowth']['percentage'] ?? 0;
        $registrationGrowth = $analyticsInsights['registrationGrowth']['percentage'] ?? 0;
    @endphp

    <div class="row g-4 mb-4">

        <div class="col-12 col-xl-6">

            <div class="analytics-insight-card analytics-revenue-card">

                <div class="analytics-insight-content">

                    <span class="analytics-insight-title">Revenue Growth</span>

                    <h3 class="analytics-insight-value">
                        {{ number_format(abs($revenueGrowth), 2, '.', '') }}%
                    </h3>

                    <span class="analytics-insight-subtitle">
                        Latest month vs previous month
                    </span>

                </div>

            </div>

        </div>

        <div class="col-12 col-xl-6">

            <div class="analytics-insight-card analytics-registration-card">

                <div class="analytics-insight-content">

                    <span class="analytics-insight-title">Registration Change</span>

                    <h3 class="analytics-insight-value">
                        {{ number_format(abs($registrationGrowth), 2, '.', '') }}%
                    </h3>

                    <span class="analytics-insight-subtitle">
                        Latest month vs previous month
                    </span>

                </div>

            </div>

        </div>

    </div>

    <div class="row g-4 mb-5">

        {{-- Revenue Analytics Card --}}
        <div class="col-12 col-xl-6">

            <div class="dashboard-table-card h-100">

                <div class="p-4">

                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <div class="analytics-card-title mb-2">
                                <i class="bi bi-wallet2 text-primary me-2"></i>Revenue Analytics
                            </div>
                            <div class="analytics-card-value mt-3">
                                Rp {{ number_format($currRevVal, 0, ',', '.') }}
                            </div>
                            <div class="text-muted fs-7 mt-1">Current Month ({{ $currRevLabel }})</div>
                        </div>
                        <div class="text-end">
                            @if ($revenueGrowth >= 0)
                                <div class="analytics-growth-badge growth-positive">
                                    ↗ +{{ number_format($revenueGrowth, 0) }}%
                                </div>
                            @else
                                <div class="analytics-growth-badge growth-negative">
                                    ↘ {{ number_format($revenueGrowth, 0) }}%
                                </div>
                            @endif
                            <div class="text-muted fs-7 mt-1">vs. Last Month</div>
                        </div>
                    </div>

                    <!-- Comparison Details -->
                    <div class="analytics-comparison-section mt-4 pt-3 border-top">
                        <div class="d-flex justify-content-between fs-7 text-muted mb-3">
                            <span>Previous: Rp {{ number_format($prevRevVal, 0, ',', '.') }} ({{ $prevRevLabel }})</span>
                            <span>Current: Rp {{ number_format($currRevVal, 0, ',', '.') }} ({{ $currRevLabel }})</span>
                        </div>

                        <!-- Progress Bars -->
                        @php
                            $maxRevenue = max($prevRevVal, $currRevVal, 1);
                            $prevRevenuePct = ($prevRevVal / $maxRevenue) * 100;
                            $currRevenuePct = ($currRevVal / $maxRevenue) * 100;
                        @endphp

                        <div class="comparison-bar-group mt-3">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between fs-8 text-muted mb-1">
                                    <span>{{ $prevRevLabel }}</span>
                                    <span>{{ number_format($prevRevenuePct, 0) }}%</span>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill-prev" style="width: {{ $prevRevenuePct }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between fs-8 text-muted mb-1">
                                    <span>{{ $currRevLabel }}</span>
                                    <span>{{ number_format($currRevenuePct, 0) }}%</span>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill-curr" style="width: {{ $currRevenuePct }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </div>

        {{-- Registration Analytics Card --}}
        <div class="col-12 col-xl-6">

            <div class="dashboard-table-card h-100">

                <div class="p-4">

                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <div class="analytics-card-title mb-2">
                                <i class="bi bi-person-plus text-primary me-2"></i>Registration Analytics
                            </div>
                            <div class="analytics-card-value mt-3">
                                {{ number_format($currRegVal) }}
                            </div>
                            <div class="text-muted fs-7 mt-1">Current Month ({{ $currRegLabel }})</div>
                        </div>
                        <div class="text-end">
                            @if ($registrationGrowth >= 0)
                                <div class="analytics-growth-badge growth-positive">
                                    ↗ +{{ number_format($registrationGrowth, 0) }}%
                                </div>
                            @else
                                <div class="analytics-growth-badge growth-negative">
                                    ↘ {{ number_format($registrationGrowth, 0) }}%
                                </div>
                            @endif
                            <div class="text-muted fs-7 mt-1">vs. Last Month</div>
                        </div>
                    </div>

                    <!-- Comparison Details -->
                    <div class="analytics-comparison-section mt-4 pt-3 border-top">
                        <div class="d-flex justify-content-between fs-7 text-muted mb-3">
                            <span>Previous: {{ number_format($prevRegVal) }} ({{ $prevRegLabel }})</span>
                            <span>Current: {{ number_format($currRegVal) }} ({{ $currRegLabel }})</span>
                        </div>

                        <!-- Progress Bars -->
                        @php
                            $maxRegistration = max($prevRegVal, $currRegVal, 1);
                            $prevRegPct = ($prevRegVal / $maxRegistration) * 100;
                            $currRegPct = ($currRegVal / $maxRegistration) * 100;
                        @endphp

                        <div class="comparison-bar-group mt-3">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between fs-8 text-muted mb-1">
                                    <span>{{ $prevRegLabel }}</span>
                                    <span>{{ number_format($prevRegPct, 0) }}%</span>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill-prev" style="width: {{ $prevRegPct }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between fs-8 text-muted mb-1">
                                    <span>{{ $currRegLabel }}</span>
                                    <span>{{ number_format($currRegPct, 0) }}%</span>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill-curr" style="width: {{ $currRegPct }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="row g-4 mb-4">

        {{-- Recent Payments --}}
        <div class="col-12 col-xl-6">

            <div class="dashboard-table-card h-100">

                <div class="dashboard-table-header">

                    <div>
                        <h5>
                            <i class="bi bi-credit-card"></i>
                            Recent Payments
                        </h5>

                        <small>
                            Latest tenant payment activity
                        </small>
                    </div>

                    <a href="{{ route('admin.payments.index') }}" class="table-action">

                        View All →

                    </a>

                </div>

                <div class="dashboard-table-body">

                    <div class="table-responsive">

                        <table class="table modern-table align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Tenant</th>
                                    <th>Kos</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Method</th>
                                    <th>Paid At</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse ($recentPayments as $payment)

                                                        @php
                                                            $paymentBadges = [
                                                                'paid' => 'success',
                                                                'unpaid' => 'secondary',
                                                                'overdue' => 'danger',
                                                                'cancelled' => 'dark',
                                                            ];

                                                            $paymentBadge =
                                                                $paymentBadges[$payment->payment_status]
                                                                ?? 'secondary';
                                                        @endphp

                                                        <tr>

                                                            <td>
                                                                {{ $payment->tenant_name ?? '-' }}
                                                            </td>

                                                            <td>
                                                                {{ $payment->kos_name ?? '-' }}
                                                            </td>

                                                            <td>
                                                                Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                                            </td>

                                                            <td>

                                                                <span class="badge text-bg-{{ $paymentBadge }}">
                                                                    {{ ucfirst($payment->payment_status) }}
                                                                </span>

                                                            </td>

                                                            <td>
                                                                {{ $payment->payment_method ?? '-' }}
                                                            </td>

                                                            <td>
                                                                {{ $payment->paid_at
                                    ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y H:i')
                                    : '-' }}
                                                            </td>

                                                        </tr>

                                @empty

                                    <tr>

                                        <td colspan="6" class="text-center text-muted py-4">

                                            No payments found.

                                        </td>

                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        {{-- Recent Registrations --}}
        <div class="col-12 col-xl-6">

            <div class="dashboard-table-card h-100">

                <div class="dashboard-table-header">

                    <div>

                        <h5>
                            <i class="bi bi-person-plus"></i>
                            Recent Registrations
                        </h5>

                        <small>
                            Latest room registration requests
                        </small>

                    </div>

                </div>

                <div class="dashboard-table-body">

                    <div class="table-responsive">

                        <table class="table modern-table align-middle mb-0">

                            <thead>

                                <tr>
                                    <th>User</th>
                                    <th>Kos</th>
                                    <th>Room</th>
                                    <th>Status</th>
                                    <th>Registered At</th>
                                </tr>

                            </thead>

                            <tbody>

                                @forelse ($recentRegistrations as $registration)

                                                        @php
                                                            $registrationBadges = [
                                                                'pending' => 'warning',
                                                                'approved' => 'primary',
                                                                'active' => 'success',
                                                                'completed' => 'secondary',
                                                                'rejected' => 'danger',
                                                            ];

                                                            $registrationBadge =
                                                                $registrationBadges[$registration->status]
                                                                ?? 'secondary';
                                                        @endphp

                                                        <tr>

                                                            <td>
                                                                {{ $registration->user_name ?? '-' }}
                                                            </td>

                                                            <td>
                                                                {{ $registration->kos_name ?? '-' }}
                                                            </td>

                                                            <td>
                                                                {{ $registration->room_number ?? '-' }}
                                                            </td>

                                                            <td>

                                                                <span class="badge text-bg-{{ $registrationBadge }}">
                                                                    {{ ucfirst($registration->status) }}
                                                                </span>

                                                            </td>

                                                            <td>

                                                                {{ $registration->registered_at
                                    ? \Carbon\Carbon::parse($registration->registered_at)->format('d M Y H:i')
                                    : '-' }}

                                                            </td>

                                                        </tr>

                                @empty

                                    <tr>

                                        <td colspan="5" class="text-center text-muted py-4">

                                            No registrations found.

                                        </td>

                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- Top Merchants --}}

    <div class="dashboard-table-card mb-4">

        <div class="dashboard-table-header">

            <div>

                <h5>
                    <i class="bi bi-shop"></i>
                    Top Merchants
                </h5>

                <small>
                    Highest revenue merchants
                </small>

            </div>

        </div>

    <div class="dashboard-table-body">

        <div class="row g-3">

            @forelse ($topMerchants as $merchant)

                @php
                    $rank = $loop->iteration;
                    $rankClasses = [
                        1 => 'leaderboard-rank-gold',
                        2 => 'leaderboard-rank-silver',
                        3 => 'leaderboard-rank-bronze',
                    ];

                    $rankIcons = [
                        1 => 'bi-trophy-fill',
                        2 => 'bi-award-fill',
                        3 => 'bi-award',
                    ];

                    $rankClass = $rankClasses[$rank] ?? 'leaderboard-rank-blue';
                    $rankIcon = $rankIcons[$rank] ?? 'bi-stars';
                @endphp

                <div class="col-12 col-md-6 col-xl-4">

                    <div class="merchant-leaderboard-card h-100">

                        <div class="merchant-leaderboard-top">

                            <div class="leaderboard-rank-badge {{ $rankClass }}">
                                <i class="bi {{ $rankIcon }}"></i>
                                Rank #{{ $rank }}
                            </div>

                        </div>

                        <div class="merchant-leaderboard-name">
                            {{ $merchant->business_name ?? '-' }}
                        </div>

                        <div class="merchant-leaderboard-type">
                            {{ $merchant->merchant_type ? ucfirst($merchant->merchant_type) : '-' }}
                        </div>

                        <div class="merchant-leaderboard-orders">
                            {{ number_format($merchant->total_orders) }} Orders
                        </div>

                        <div class="merchant-leaderboard-revenue">
                            Rp {{ number_format($merchant->total_revenue, 0, ',', '.') }}
                        </div>

                    </div>

                </div>

            @empty

                <div class="col-12">
                    <div class="text-center text-muted py-4">
                        No merchant orders found.
                    </div>
                </div>

            @endforelse

        </div>

    </div>

</div>

@endsection

