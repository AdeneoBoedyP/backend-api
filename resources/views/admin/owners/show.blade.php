@extends('admin.layouts.app')

@section('title', 'Owner Profile')

@section('content')

@php
    $firstChar = strtoupper(mb_substr($owner->display_name ?? 'O', 0, 1));
    if (empty(trim($firstChar))) {
        $firstChar = 'O';
    }
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Owner Profile</h2>
        <p class="text-muted mb-0">View owner information and account details</p>
    </div>
    <a href="{{ route('admin.owners.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- Main Content Grid -->
<div class="row g-4 mb-4">
    <!-- Left Column: Profile Card -->
    <div class="col-12 col-md-4 col-xl-3">
        <div class="profile-card h-100 d-flex flex-column align-items-center justify-content-center">
            <div class="profile-avatar-wrapper">
                @if (isset($owner->photo_url) && $owner->photo_url)
                    <img
                        src="{{ $owner->photo_url }}"
                        alt="{{ $owner->display_name ?? '-' }}"
                        class="profile-avatar-image"
                    >
                @else
                    <div class="profile-avatar-circle">
                        {{ $firstChar }}
                    </div>
                @endif
            </div>
            
            <h4 class="fw-bold mb-2 text-slate-800" style="word-break: break-word;">
                {{ $owner->display_name ?? '-' }}
            </h4>
            
            <div class="mb-3">
                <span class="badge badge-role-owner">
                    Owner
                </span>
            </div>
            
            <div class="text-muted small" style="word-break: break-all;">
                {{ $owner->email }}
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
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="info-block">
                        <span class="info-label">Phone</span>
                        <span class="info-value">{{ $owner->phone ?? '-' }}</span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="info-block">
                        <span class="info-label">Email</span>
                        <span class="info-value">{{ $owner->email ?? '-' }}</span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="info-block">
                        <span class="info-label">Address</span>
                        <span class="info-value">{{ $owner->address ?? '-' }}</span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6">
                    <div class="info-block">
                        <span class="info-label">Created At</span>
                        <span class="info-value">
                            {{ isset($owner->created_at) && $owner->created_at ? \Carbon\Carbon::parse($owner->created_at)->format('d M Y H:i') : '-' }}
                        </span>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6">
                    <div class="info-block">
                        <span class="info-label">Updated At</span>
                        <span class="info-value">
                            {{ isset($owner->updated_at) && $owner->updated_at ? \Carbon\Carbon::parse($owner->updated_at)->format('d M Y H:i') : '-' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards Section -->
@if (isset($stats))
    <div class="row g-3 mb-4">
        @if (isset($stats['totalProperties']))
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm p-3.5" style="border-radius: 16px; background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%); border-left: 4px solid #3b82f6 !important; box-shadow: 0 4px 12px rgba(0,0,0,.04) !important;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small text-uppercase fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Kos Listings</span>
                            <h3 class="mb-0 fw-bold mt-1 text-slate-800">{{ $stats['totalProperties'] }}</h3>
                        </div>
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-building fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        
        @if (isset($stats['totalRooms']))
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm p-3.5" style="border-radius: 16px; background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%); border-left: 4px solid #10b981 !important; box-shadow: 0 4px 12px rgba(0,0,0,.04) !important;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small text-uppercase fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Active Rooms</span>
                            <h3 class="mb-0 fw-bold mt-1 text-slate-800">{{ $stats['totalRooms'] }}</h3>
                        </div>
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-door-open fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        
        @if (isset($stats['occupiedRooms']))
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm p-3.5" style="border-radius: 16px; background: linear-gradient(135deg, #fff7ed 0%, #ffffff 100%); border-left: 4px solid #f59e0b !important; box-shadow: 0 4px 12px rgba(0,0,0,.04) !important;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small text-uppercase fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Occupied Rooms</span>
                            <h3 class="mb-0 fw-bold mt-1 text-slate-800">{{ $stats['occupiedRooms'] }}</h3>
                        </div>
                        <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-door-closed fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        
        @if (isset($stats['activeTenants']))
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm p-3.5" style="border-radius: 16px; background: linear-gradient(135deg, #faf5ff 0%, #ffffff 100%); border-left: 4px solid #a855f7 !important; box-shadow: 0 4px 12px rgba(0,0,0,.04) !important;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small text-uppercase fw-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Active Tenants</span>
                            <h3 class="mb-0 fw-bold mt-1 text-slate-800">{{ $stats['activeTenants'] }}</h3>
                        </div>
                        <div class="rounded-circle bg-purple bg-opacity-10 text-purple d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; color: #a855f7;">
                            <i class="bi bi-person-check fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif

<!-- Properties List Section -->
<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-building me-2 text-primary"></i>Properties</h5>
            <small>Overview of all property listings owned by this user</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Property Name</th>
                        <th>Address</th>
                        <th>Monthly Price</th>
                        <th>Total Rooms</th>
                        <th>Occupied Rooms</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($properties as $property)
                        <tr>
                            <td class="fw-semibold text-slate-700">{{ $property->title ?? '-' }}</td>
                            <td class="text-muted">{{ $property->address ?? '-' }}</td>
                            <td class="fw-semibold text-primary">
                                Rp {{ number_format($property->price_per_month ?? 0, 0, ',', '.') }}
                            </td>
                            <td>{{ $property->total_rooms }}</td>
                            <td>{{ $property->occupied_rooms }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-building"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">No properties found</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">This owner does not have any property listings registered yet.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
