@extends('admin.layouts.app')

@section('title', 'Kos Profile')

@section('content')

@php
    $totalRooms = max($stats['totalRooms'], 1);
    $occupancyRate = ($stats['occupiedRooms'] / $totalRooms) * 100;
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Kos Profile</h2>
        <p class="text-muted mb-0">View boarding house information and occupancy status</p>
    </div>
    <a href="{{ route('admin.kos.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- Main Content Grid -->
<div class="row g-4">
    <!-- Left Column: Property Profile & Occupancy Rate -->
    <div class="col-12 col-lg-4 col-xl-3">
        <!-- Property Profile Card -->
        <div class="profile-card mb-4 d-flex flex-column align-items-center justify-content-start">
            <div class="profile-avatar-wrapper">
                <div class="profile-avatar-circle" style="background: linear-gradient(135deg, #4f46e5 0%, #818cf8 100%); box-shadow: 0 8px 20px rgba(79, 70, 229, 0.25);">
                    {{ strtoupper(mb_substr($kos->title ?? 'K', 0, 1)) }}
                </div>
            </div>
            
            <h4 class="fw-bold mb-2 text-slate-800 text-center" style="word-break: break-word; line-height: 1.3;">
                {{ $kos->title }}
            </h4>
            
            <p class="text-muted small text-center mb-4" style="word-break: break-all;">
                <i class="bi bi-person-fill me-1"></i>Owner: {{ $kos->owner_name ?? '-' }}
            </p>
            
            <hr class="w-100 my-3 text-slate-200">
            
            <div class="d-flex flex-column gap-3 text-start w-100 px-2 text-slate-600">
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;"><i class="bi bi-geo-alt me-1.5 text-danger"></i>Location</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $kos->location ?? '-' }}</span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;"><i class="bi bi-telephone me-1.5 text-primary"></i>Owner Contact</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $kos->owner_contact ?? '-' }}</span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;"><i class="bi bi-star-fill me-1.5 text-warning"></i>Rating</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $kos->rating ? number_format($kos->rating, 1) . ' / 5.0' : '-' }}</span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;"><i class="bi bi-cash-stack me-1.5 text-success"></i>Monthly Price</span>
                    <span class="info-value" style="font-size: 0.95rem;">Rp {{ number_format($kos->price_per_month, 0, ',', '.') }}</span>
                </div>
                @if ($kos->description)
                    <div class="info-block p-2.5">
                        <span class="info-label" style="font-size: 0.75rem;">Description</span>
                        <span class="info-value text-slate-600" style="font-size: 0.9rem; font-weight: normal; word-break: break-word;">{{ $kos->description }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Occupancy Rate Card -->
        <div class="card border-0 mb-4 text-white shadow-sm" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); border-radius: 20px; overflow: hidden; transition: transform 0.2s;">
            <div class="card-body p-4 position-relative">
                <div class="position-absolute" style="right: 15px; bottom: 10px; opacity: 0.15; font-size: 5rem; line-height: 1; pointer-events: none;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small fw-semibold text-white-50" style="text-transform: uppercase; letter-spacing: 0.75px;">Occupancy Rate</span>
                    <div class="p-2 rounded-3" style="font-size: 1.25rem; background: rgba(255, 255, 255, 0.15); color: white;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1" style="font-size: 2rem;">{{ number_format($occupancyRate, 1) }}%</h3>
                <p class="text-white-50 mb-0 small">{{ $stats['occupiedRooms'] }} of {{ $stats['totalRooms'] }} rooms filled</p>
            </div>
        </div>
    </div>

    <!-- Right Column: Statistics, Rooms, Registrations -->
    <div class="col-12 col-lg-8 col-xl-9">
        <!-- Occupancy Statistics Row -->
        <div class="row g-3 mb-4">
            <!-- Total Rooms -->
            <div class="col-6 col-md-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="p-2.5 rounded-3 bg-primary bg-opacity-10 text-primary" style="font-size: 1.5rem; line-height: 1;">
                            <i class="bi bi-building"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase;">Total</span>
                            <h4 class="fw-bold mb-0 text-slate-800">{{ $stats['totalRooms'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Available Rooms -->
            <div class="col-6 col-md-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="p-2.5 rounded-3 bg-success bg-opacity-10 text-success" style="font-size: 1.5rem; line-height: 1;">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase;">Available</span>
                            <h4 class="fw-bold mb-0 text-slate-800">{{ $stats['availableRooms'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Occupied Rooms -->
            <div class="col-6 col-md-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="p-2.5 rounded-3 bg-warning bg-opacity-10 text-warning" style="font-size: 1.5rem; line-height: 1;">
                            <i class="bi bi-door-closed"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase;">Occupied</span>
                            <h4 class="fw-bold mb-0 text-slate-800">{{ $stats['occupiedRooms'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Maintenance Rooms -->
            <div class="col-6 col-md-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                        <div class="p-2.5 rounded-3 bg-danger bg-opacity-10 text-danger" style="font-size: 1.5rem; line-height: 1;">
                            <i class="bi bi-tools"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block" style="font-size: 0.8rem; font-weight: 600; text-transform: uppercase;">Maintenance</span>
                            <h4 class="fw-bold mb-0 text-slate-800">{{ $stats['maintenanceRooms'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rooms Section -->
        <div class="card mb-4 border-0 shadow-sm" style="border-radius: 20px;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold text-slate-800 mb-0"><i class="bi bi-door-closed me-2 text-primary"></i>Kos Rooms</h5>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="row g-3">
                    @forelse ($rooms as $room)
                        @php
                            $status = strtolower($room->status ?? '');
                        @endphp
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="card h-100 border-0" style="background-color: #f8fafc; border-radius: 14px; border: 1px solid #f1f5f9; transition: all 0.2s ease;">
                                <div class="card-body p-3.5 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <h6 class="fw-bold text-slate-800 mb-0">Room {{ $room->room_number }}</h6>
                                            @if($status === 'available')
                                                <span class="badge badge-role-owner py-1 px-2">Available</span>
                                            @elseif($status === 'occupied')
                                                <span class="badge badge-role-merchant py-1 px-2">Occupied</span>
                                            @elseif($status === 'maintenance')
                                                <span class="badge py-1 px-2" style="background-color: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fee2e2 !important; font-weight: 600;">Maintenance</span>
                                            @else
                                                <span class="badge bg-secondary py-1 px-2 text-white">{{ ucfirst($room->status ?? '-') }}</span>
                                            @endif
                                        </div>
                                        <div class="text-muted small mb-2">
                                            Type: {{ $room->room_type ?? '-' }}
                                        </div>
                                        <div class="text-slate-500 small mb-2">
                                            Max Occupants: {{ $room->max_occupant ?? '1' }}
                                        </div>
                                    </div>
                                    <div class="fw-bold text-primary mt-2" style="font-size: 1.05rem;">
                                        Rp {{ number_format($room->price_per_month, 0, ',', '.') }} <span class="text-muted fw-normal" style="font-size: 0.8rem;">/ mo</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center py-5">
                            <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                <div class="empty-state-icon mb-3">
                                    <i class="bi bi-door-open"></i>
                                </div>
                                <h5 class="fw-bold mb-1" style="color: #475569;">No rooms available.</h5>
                                <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any rooms listed for this property.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Active Tenant / Registration Section -->
        <div class="dashboard-table-card">
            <div class="dashboard-table-header">
                <div>
                    <h5><i class="bi bi-people me-2 text-primary"></i>Tenant Registrations</h5>
                    <small>Overview of registrations and active tenants for this boarding house</small>
                </div>
            </div>
            <div class="dashboard-table-body">
                <div class="table-responsive">
                    <table class="table modern-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>User Name</th>
                                <th>Room Number</th>
                                <th>Status</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Registered At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($registrations as $registration)
                                @php
                                    $regStatus = strtolower($registration->status ?? '');
                                    $regClass = match($regStatus) {
                                        'approved', 'active' => 'badge-role-owner',
                                        'pending' => 'badge-role-merchant',
                                        'cancelled', 'rejected' => 'badge-role-admin',
                                        default => 'bg-secondary text-white',
                                    };
                                @endphp
                                <tr>
                                    <td class="fw-semibold text-slate-700">{{ $registration->user_name ?? '-' }}</td>
                                    <td class="fw-semibold">Room {{ $registration->room_number ?? '-' }}</td>
                                    <td>
                                        <span class="badge {{ $regClass }}">
                                            {{ ucfirst($registration->status) }}
                                        </span>
                                    </td>
                                    <td class="text-muted">{{ $registration->start_date ? \Carbon\Carbon::parse($registration->start_date)->format('d M Y') : '-' }}</td>
                                    <td class="text-muted">{{ $registration->end_date ? \Carbon\Carbon::parse($registration->end_date)->format('d M Y') : '-' }}</td>
                                    <td class="text-muted">{{ $registration->registered_at ? \Carbon\Carbon::parse($registration->registered_at)->format('d M Y H:i') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                            <div class="empty-state-icon mb-3">
                                                <i class="bi bi-people"></i>
                                            </div>
                                            <h5 class="fw-bold mb-1" style="color: #475569;">No tenant registrations found</h5>
                                            <p class="text-muted mb-0" style="font-size: 0.9rem;">No registration history found for this property.</p>
                                        </div>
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

@endsection

