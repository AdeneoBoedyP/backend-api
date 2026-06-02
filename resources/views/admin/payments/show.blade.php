@extends('admin.layouts.app')

@section('title', 'Payment Detail')

@section('content')

@php
    $registrationId = \Illuminate\Support\Facades\DB::table('payment_history')
        ->where('id', $payment->id)
        ->value('registration_id') ?? '-';
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Payment Detail</h2>
        <p class="text-muted mb-0">View payment transaction information</p>
    </div>
    <a href="{{ route('admin.payments.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- Prominent Payment Summary Card -->
<div class="card border-0 mb-4 shadow-sm" style="border-radius: 20px; overflow: hidden; background: #ffffff;">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
            <div>
                <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.5px;">Payment Amount</span>
                <h1 class="fw-bold mb-0 text-slate-800 mt-1" style="font-size: 2.25rem;">
                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                </h1>
            </div>
            <div class="d-flex flex-row gap-3 align-items-center">
                <div class="text-end">
                    <span class="text-muted small d-block">Period Month</span>
                    <span class="fw-semibold text-slate-700">{{ $payment->period_month }}</span>
                </div>
                <div>
                    @php
                        $status = strtolower($payment->payment_status ?? '');
                    @endphp
                    @if($status === 'paid')
                        <span class="badge badge-role-owner py-2 px-3 fw-bold" style="font-size: 0.95rem;">Paid</span>
                      @elseif($status === 'unpaid')
                        <span class="badge badge-role-admin py-2 px-3 fw-bold" style="font-size: 0.95rem;">Unpaid</span>
                      @elseif($status === 'overdue')
                        <span class="badge py-2 px-3 fw-bold" style="font-size: 0.95rem; background-color: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fee2e2 !important;">Overdue</span>
                      @elseif($status === 'cancelled')
                        <span class="badge py-2 px-3 fw-bold" style="font-size: 0.95rem; background-color: #f8fafc !important; color: #475569 !important; border: 1px solid #e2e8f0 !important;">Cancelled</span>
                      @else
                        <span class="badge bg-secondary py-2 px-3 fw-bold" style="font-size: 0.95rem;">{{ ucfirst($payment->payment_status) }}</span>
                      @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tenant & Property Info Row -->
<div class="row g-4 mb-4">
    <!-- Tenant Information Card -->
    <div class="col-12 col-md-6">
        <div class="info-card h-100">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-person-fill me-2 text-primary"></i>Tenant Information
            </h5>
            <div class="row g-3">
                <div class="col-12">
                    <div class="info-block p-2.5">
                        <span class="info-label">Display Name</span>
                        <span class="info-value">{{ $payment->display_name ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="info-block p-2.5">
                        <span class="info-label">Email</span>
                        <span class="info-value" style="font-size: 0.95rem;">{{ $payment->email ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="info-block p-2.5">
                        <span class="info-label">Phone</span>
                        <span class="info-value" style="font-size: 0.95rem;">{{ $payment->phone ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Property Information Card -->
    <div class="col-12 col-md-6">
        <div class="info-card h-100">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-building me-2 text-primary"></i>Property Information
            </h5>
            <div class="row g-3">
                <div class="col-12">
                    <div class="info-block p-2.5">
                        <span class="info-label">Kos Name</span>
                        <span class="info-value">{{ $payment->kos_name ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="info-block p-2.5">
                        <span class="info-label">Room Number</span>
                        <span class="info-value">Room {{ $payment->room_number ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="info-block p-2.5">
                        <span class="info-label">Registration ID</span>
                        <span class="info-value">#{{ $registrationId }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Information Card -->
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
        <h5 class="fw-bold text-slate-800 mb-0"><i class="bi bi-cash-stack me-2 text-primary"></i>Payment Information</h5>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="info-block p-2.5">
                    <span class="info-label">Payment Method</span>
                    <span class="info-value mt-1">
                        @php
                            $method = strtolower($payment->payment_method ?? '');
                            $methodClass = match($method) {
                                'transfer' => 'badge-role-user',
                                'cash' => 'badge-role-merchant',
                                default => 'bg-light text-slate-600',
                            };
                        @endphp
                        <span class="badge {{ $methodClass }} py-1.5 px-2.5" style="font-size: 0.85rem;">
                            {{ ucfirst($payment->payment_method ?? '-') }}
                        </span>
                    </span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="info-block p-2.5">
                    <span class="info-label">Paid At</span>
                    <span class="info-value">{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y H:i') : '-' }}</span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="info-block p-2.5">
                    <span class="info-label">Created At</span>
                    <span class="info-value">{{ $payment->created_at ? \Carbon\Carbon::parse($payment->created_at)->format('d M Y H:i') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Proof of Payment Card -->
<div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden;">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
        <h5 class="fw-bold text-slate-800 mb-0"><i class="bi bi-file-earmark-image me-2 text-primary"></i>Proof of Payment</h5>
    </div>
    <div class="card-body px-4 pb-4">
        @if ($payment->proof_url)
            <div class="d-flex justify-content-center align-items-center bg-light p-3 rounded-4" style="border: 1px solid #e2e8f0;">
                <img
                    src="{{ $payment->proof_url }}"
                    alt="Payment proof for payment #{{ $payment->id }}"
                    class="img-fluid rounded-3 shadow-sm"
                    style="max-height: 500px; object-fit: contain;"
                >
            </div>
        @else
            <div class="text-center py-5 bg-light rounded-4" style="border: 1px dashed #cbd5e1;">
                <div class="empty-state-icon mb-3 mx-auto" style="background-color: #f1f5f9;">
                    <i class="bi bi-image"></i>
                </div>
                <h6 class="fw-bold mb-1" style="color: #475569;">No payment proof uploaded.</h6>
                <p class="text-muted mb-0 small">The tenant has not attached any receipt or proof document.</p>
            </div>
        @endif
    </div>
</div>

@endsection

