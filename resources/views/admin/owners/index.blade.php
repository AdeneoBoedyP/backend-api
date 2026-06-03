@extends('admin.layouts.app')

@section('title', 'Owners Management')

@section('content')

@php
    $search = request('search');
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Owners Management</h2>
        <p class="text-muted mb-0">Manage property owners registered in the platform</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.owners.verifications.index') }}" class="btn btn-outline-primary rounded-pill px-4">
            <i class="bi bi-shield-check me-1"></i> Verifikasi Owner
        </a>
        <a href="{{ route('admin.owners.facilities.index') }}" class="btn btn-primary rounded-pill px-4">
            <i class="bi bi-tools me-1"></i> Kos Facilities
        </a>
    </div>
</div>

<!-- Total Owners Summary Card -->
<div class="row mb-4">
    <div class="col-12 col-md-4">
        <div class="user-summary-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Owners
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($owners->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper">
                    <i class="bi bi-person-badge"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.owners.index') }}" class="row g-3 align-items-center">
            <div class="col-12 col-md-8 col-lg-9">
                <div class="search-input-wrapper">
                    <span class="search-input-icon">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        class="form-control filter-search-input shadow-none w-100"
                        placeholder="Search property owners..."
                    >
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search)
                    <a href="{{ route('admin.owners.index') }}" class="btn btn-reset">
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
            <h5><i class="bi bi-person-badge me-2 text-primary"></i>Owners List</h5>
            <small>Overview of all property owners registered on the platform</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Avatar</th>
                        <th>Owner Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Joined</th>
                        <th class="text-center" style="width: 150px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($owners as $owner)
                        @php
                            $firstChar = strtoupper(mb_substr($owner->display_name ?? 'O', 0, 1));
                            if (empty(trim($firstChar))) {
                                $firstChar = 'O';
                            }
                        @endphp
                        <tr>
                            <td>
                                <div class="avatar-circle">
                                    {{ $firstChar }}
                                </div>
                            </td>
                            <td class="fw-semibold text-slate-700">{{ $owner->display_name ?? '-' }}</td>
                            <td class="text-muted">{{ $owner->email }}</td>
                            <td>{{ $owner->phone ?? '-' }}</td>
                            <td class="text-muted">
                                {{ $owner->created_at ? \Carbon\Carbon::parse($owner->created_at)->format('d M Y H:i') : '-' }}
                            </td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.owners.show', $owner->id) }}"
                                    class="btn-action-view"
                                >
                                    <i class="bi bi-eye"></i> View Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-person-badge"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">No owners found</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any registered owners matching your query.</p>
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
                Showing {{ $owners->firstItem() ?? 0 }} to {{ $owners->lastItem() ?? 0 }} of {{ $owners->total() }} owners
            </div>
            <div>
                {{ $owners->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@endsection
