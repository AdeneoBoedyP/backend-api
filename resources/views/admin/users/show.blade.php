@extends('admin.layouts.app')

@section('title', 'User Profile')

@section('content')

@php
    $firstChar = strtoupper(mb_substr($user->display_name ?? 'U', 0, 1));
    if (empty(trim($firstChar))) {
        $firstChar = 'U';
    }
    
    $roleClasses = [
        'user' => 'badge-role-user',
        'owner' => 'badge-role-owner',
        'merchant' => 'badge-role-merchant',
        'admin' => 'badge-role-admin',
    ];
    $roleClass = $roleClasses[strtolower($user->role)] ?? 'badge-role-user';
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">User Profile</h2>
        <p class="text-muted mb-0">View user information and account details</p>
    </div>
    <a href="{{ route('admin.users.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- Main Content Grid -->
<div class="row g-4">
    <!-- Left Column: Profile Card -->
    <div class="col-12 col-md-4 col-xl-3">
        <div class="profile-card h-100 d-flex flex-column align-items-center justify-content-center">
            <div class="profile-avatar-wrapper">
                @if ($user->photo_url)
                    <img
                        src="{{ $user->photo_url }}"
                        alt="{{ $user->display_name ?? '*' }}"
                        class="profile-avatar-image"
                    >
                @else
                    <div class="profile-avatar-circle">
                        {{ $firstChar }}
                    </div>
                @endif
            </div>
            
            <h4 class="fw-bold mb-2 text-slate-800" style="word-break: break-word;">
                {{ $user->display_name ?? '*' }}
            </h4>
            
            <div class="mb-3">
                <span class="badge {{ $roleClass }}">
                    {{ ucfirst($user->role) }}
                </span>
            </div>
            
            <div class="text-muted small" style="word-break: break-all;">
                {{ $user->email }}
            </div>
        </div>
    </div>

    <!-- Right Column: Information Section -->
    <div class="col-12 col-md-8 col-xl-9">
        <div class="info-card">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-person-lines-fill me-2 text-primary"></i>Personal Information
            </h5>
            
            <div class="row g-4">
                <div class="col-12 col-sm-6">
                    <div class="info-block">
                        <span class="info-label">Phone</span>
                        <span class="info-value">{{ $user->phone ?? '*' }}</span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6">
                    <div class="info-block">
                        <span class="info-label">Address</span>
                        <span class="info-value">{{ $user->address ?? '*' }}</span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6">
                    <div class="info-block">
                        <span class="info-label">Created At</span>
                        <span class="info-value">
                            {{ optional($user->created_at)->format('d M Y H:i') ?? '*' }}
                        </span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6">
                    <div class="info-block">
                        <span class="info-label">Updated At</span>
                        <span class="info-value">
                            {{ optional($user->updated_at)->format('d M Y H:i') ?? '*' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
