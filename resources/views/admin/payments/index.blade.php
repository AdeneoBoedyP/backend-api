@extends('admin.layouts.app')

@section('title', 'Payments')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Payments</h2>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 mb-3">
            <div class="col-md-5">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Search by tenant, kos, or period month"
                >
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-success">Search</button>
            </div>
            @if ($search)
                <div class="col-md-auto">
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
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
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        @php
                            $statusBadges = [
                                'paid' => 'success',
                                'unpaid' => 'secondary',
                                'overdue' => 'danger',
                                'cancelled' => 'dark',
                            ];
                            $statusBadge = $statusBadges[$payment->payment_status] ?? 'secondary';
                        @endphp
                        <tr>
                            <td>{{ $payment->id }}</td>
                            <td>{{ $payment->tenant_name ?? '-' }}</td>
                            <td>{{ $payment->kos_name ?? '-' }}</td>
                            <td>{{ $payment->room_number ?? '-' }}</td>
                            <td>Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td>{{ $payment->period_month }}</td>
                            <td>
                                <span class="badge text-bg-{{ $statusBadge }}">
                                    {{ ucfirst($payment->payment_status) }}
                                </span>
                            </td>
                            <td>{{ $payment->payment_method ?? '-' }}</td>
                            <td>{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.payments.show', $payment->id) }}"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No payments found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $payments->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
