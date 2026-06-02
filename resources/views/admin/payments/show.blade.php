@extends('admin.layouts.app')

@section('title', 'Payment Detail')

@section('content')

@php
    $statusBadges = [
        'paid' => 'success',
        'unpaid' => 'secondary',
        'overdue' => 'danger',
        'cancelled' => 'dark',
    ];
    $statusBadge = $statusBadges[$payment->payment_status] ?? 'secondary';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Payment Detail</h2>
    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Payment Amount</h6>
                <h2>Rp {{ number_format($payment->amount, 0, ',', '.') }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Payment Status</h6>
                <h2>
                    <span class="badge text-bg-{{ $statusBadge }}">
                        {{ ucfirst($payment->payment_status) }}
                    </span>
                </h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Payment Method</h6>
                <h2>{{ $payment->payment_method ?? '-' }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Payment Information</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <th class="table-light" style="width: 220px;">Payment ID</th>
                        <td>{{ $payment->id }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Amount</th>
                        <td>Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Period Month</th>
                        <td>{{ $payment->period_month }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Payment Status</th>
                        <td>
                            <span class="badge text-bg-{{ $statusBadge }}">
                                {{ ucfirst($payment->payment_status) }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="table-light">Payment Method</th>
                        <td>{{ $payment->payment_method ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Paid At</th>
                        <td>{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y H:i') : '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Created At</th>
                        <td>{{ $payment->created_at ? \Carbon\Carbon::parse($payment->created_at)->format('d M Y H:i') : '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <strong>Tenant Information</strong>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <tbody>
                            <tr>
                                <th class="table-light" style="width: 180px;">Display Name</th>
                                <td>{{ $payment->display_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Email</th>
                                <td>{{ $payment->email ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Phone</th>
                                <td>{{ $payment->phone ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <strong>Kos Information</strong>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <tbody>
                            <tr>
                                <th class="table-light" style="width: 180px;">Kos Name</th>
                                <td>{{ $payment->kos_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Room Number</th>
                                <td>{{ $payment->room_number ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <strong>Proof of Payment</strong>
    </div>
    <div class="card-body">
        @if ($payment->proof_url)
            <img
                src="{{ $payment->proof_url }}"
                alt="Payment proof for payment {{ $payment->id }}"
                class="img-fluid rounded border"
                style="max-height: 420px;"
            >
        @else
            <p class="text-muted mb-0">No payment proof uploaded</p>
        @endif
    </div>
</div>

@endsection
