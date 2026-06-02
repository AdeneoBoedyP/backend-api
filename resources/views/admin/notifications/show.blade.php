@extends('admin.layouts.app')

@section('title', 'Notification Detail')

@section('content')

@php
    $isRead = ! is_null($notification->read_at);
    
    $userRole = \Illuminate\Support\Facades\DB::table('users')
        ->where('email', $notification->email)
        ->value('role') ?? 'user';
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Notification Detail</h2>
        <p class="text-muted mb-0">View notification information and recipient details</p>
    </div>
    <a href="{{ route('admin.notifications.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- Notification Message Card -->
<div class="card border-0 mb-4 shadow-sm" style="border-radius: 20px; overflow: hidden; background: #ffffff;">
    <div class="card-body p-4">
        <div class="d-flex align-items-center gap-2.5 mb-3">
            <span style="font-size: 1.5rem;">🔔</span>
            <h4 class="fw-bold mb-0 text-slate-800" style="word-break: break-word; line-height: 1.3;">
                {{ $notification->title }}
            </h4>
        </div>
        <hr class="text-slate-200 my-4">
        <div class="text-slate-700 font-sans" style="font-size: 1.1rem; line-height: 1.6; white-space: pre-line; word-break: break-word;">
            {{ $notification->message }}
        </div>
    </div>
</div>

<!-- Recipient Information Card -->
<div class="info-card mb-4">
    <h5 class="info-card-title mb-4">
        <i class="bi bi-person-fill me-2 text-primary"></i>Recipient Information
    </h5>
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="info-block p-2.5">
                <span class="info-label">User Name</span>
                <span class="info-value">{{ $notification->display_name ?? '-' }}</span>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="info-block p-2.5">
                <span class="info-label">Email</span>
                <span class="info-value" style="font-size: 0.95rem;">{{ $notification->email ?? '-' }}</span>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="info-block p-2.5">
                <span class="info-label">Role</span>
                <span class="info-value mt-1">
                    @php
                        $roleClasses = [
                            'user' => 'badge-role-user',
                            'owner' => 'badge-role-owner',
                            'merchant' => 'badge-role-merchant',
                            'admin' => 'badge-role-admin',
                        ];
                        $roleClass = $roleClasses[strtolower($userRole)] ?? 'badge-role-user';
                    @endphp
                    <span class="badge {{ $roleClass }} py-1 px-2.5" style="font-size: 0.85rem;">
                        {{ ucfirst($userRole) }}
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Delivery & Status Card -->
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
        <h5 class="fw-bold text-slate-800 mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>Delivery & Status</h5>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="info-block p-2.5">
                    <span class="info-label">Read Status</span>
                    <span class="info-value mt-1">
                        @if ($isRead)
                            <span class="badge badge-role-owner py-1.5 px-3">Read</span>
                        @else
                            <span class="badge badge-role-merchant py-1.5 px-3">Unread</span>
                        @endif
                    </span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="info-block p-2.5">
                    <span class="info-label">Read At</span>
                    <span class="info-value">{{ $notification->read_at ? \Carbon\Carbon::parse($notification->read_at)->format('d M Y H:i') : '-' }}</span>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="info-block p-2.5">
                    <span class="info-label">Created At</span>
                    <span class="info-value">{{ $notification->created_at ? \Carbon\Carbon::parse($notification->created_at)->format('d M Y H:i') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
