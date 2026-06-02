@extends('admin.layouts.app')

@section('title', 'Payments Management')

@section('content')

<!-- Header Section -->
<div class="mb-4">
    <h2 class="mb-1 fw-bold text-slate-800">Payments Management</h2>
    <p class="text-muted mb-0">Monitor tenant payment transactions and statuses</p>
</div>

<!-- Total Payments Summary Card -->
<div class="row mb-4">
    <div class="col-12 col-md-4">
        <div class="user-summary-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Payments
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($payments->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper" style="background: #eff6ff; color: #2563eb; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search / Filter Section -->
<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-3 align-items-center">
            <!-- Search Input -->
            <div class="col-12 col-md-4 col-lg-5">
                <div class="search-input-wrapper">
                    <span class="search-input-icon">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        class="form-control filter-search-input shadow-none w-100"
                        placeholder="Search by tenant, kos, or period month"
                    >
                </div>
            </div>
            
            <!-- Modern Filter Dropdowns -->
            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                <select name="status" class="form-select filter-search-input py-2 shadow-none border-1" style="border-radius: 14px !important; padding-left: 16px !important; border: 1.5px solid #e2e8f0 !important; font-size: 0.95rem;">
                    <option value="">All Statuses</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            
            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                <select name="method" class="form-select filter-search-input py-2 shadow-none border-1" style="border-radius: 14px !important; padding-left: 16px !important; border: 1.5px solid #e2e8f0 !important; font-size: 0.95rem;">
                    <option value="">All Methods</option>
                    <option value="transfer" {{ request('method') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    <option value="cash" {{ request('method') === 'cash' ? 'selected' : '' }}>Cash</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="col-12 col-md-2 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search || request('status') || request('method'))
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-reset">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Table Container -->
<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-cash-stack me-2 text-primary"></i>Payments List</h5>
            <small>Overview of all tenant payment histories and transactions</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Tenant Name</th>
                        <th>Kos Name</th>
                        <th>Room Number</th>
                        <th>Amount</th>
                        <th>Period Month</th>
                        <th>Payment Status</th>
                        <th>Payment Method</th>
                        <th>Paid At</th>
                        <th class="text-center" style="width: 150px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        @php
                            $status = strtolower($payment->payment_status ?? '');
                            
                            $method = strtolower($payment->payment_method ?? '');
                            $methodClass = match($method) {
                                'transfer' => 'badge-role-user',
                                'cash' => 'badge-role-merchant',
                                default => 'bg-light text-slate-600',
                            };
                        @endphp
                        <tr>
                            <td class="fw-semibold text-slate-800">#{{ $payment->id }}</td>
                            <td class="fw-semibold text-slate-700">{{ $payment->tenant_name ?? '-' }}</td>
                            <td class="text-muted">{{ $payment->kos_name ?? '-' }}</td>
                            <td>Room {{ $payment->room_number ?? '-' }}</td>
                            <td class="fw-bold text-slate-800">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td class="text-muted">{{ $payment->period_month }}</td>
                            <td>
                                @if($status === 'paid')
                                    <span class="badge badge-role-owner">Paid</span>
                                @elseif($status === 'unpaid')
                                    <span class="badge badge-role-admin">Unpaid</span>
                                @elseif($status === 'overdue')
                                    <span class="badge" style="background-color: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fee2e2 !important; font-weight: 600;">Overdue</span>
                                @elseif($status === 'cancelled')
                                    <span class="badge" style="background-color: #f8fafc !important; color: #475569 !important; border: 1px solid #e2e8f0 !important; font-weight: 600;">Cancelled</span>
                                @else
                                    <span class="badge bg-secondary text-white">{{ ucfirst($payment->payment_status) }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $methodClass }}">
                                    {{ ucfirst($payment->payment_method ?? '-') }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.payments.show', $payment->id) }}"
                                    class="btn-action-view"
                                >
                                    <i class="bi bi-eye"></i> View Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-cash-stack"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">No payments found.</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any payment transactions matching your query.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Section -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div class="text-muted" style="font-size: 0.9rem;">
                Showing {{ $payments->firstItem() ?? 0 }} to {{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} payments
            </div>
            <div>
                {{ $payments->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@endsection
