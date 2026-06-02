@extends('admin.layouts.app')

@section('title', 'Kos Management')

@section('content')

<!-- Header Section -->
<div class="mb-4">
    <h2 class="mb-1 fw-bold text-slate-800">Kos Management</h2>
    <p class="text-muted mb-0">Manage all boarding house listings in the platform</p>
</div>

<!-- Total Kos Summary Card -->
<div class="row mb-4">
    <div class="col-12 col-md-4">
        <div class="user-summary-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Kos Listings
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($kosListings->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper" style="background: #eff6ff; color: #2563eb; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="bi bi-building"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.kos.index') }}" class="row g-3 align-items-center">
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
                        placeholder="Search by title or location"
                    >
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search)
                    <a href="{{ route('admin.kos.index') }}" class="btn btn-reset">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Property Cards Layout -->
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
    @forelse ($kosListings as $kos)
        @php
            $contact = \Illuminate\Support\Facades\DB::table('kos_listings')
                ->where('id', $kos->id)
                ->value('owner_contact') ?? '-';
        @endphp
        <div class="col">
            <div class="card h-100 border-0 shadow-sm dashboard-card d-flex flex-column" style="border-radius: 18px; overflow: hidden; background: #ffffff;">
                <div class="p-4 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <h5 class="fw-bold text-slate-800 mb-0" style="word-break: break-word; line-height: 1.3;">
                            🏠 {{ $kos->title }}
                        </h5>
                        <span class="badge bg-warning bg-opacity-10 text-warning border-0 px-2.5 py-1.5 fw-bold" style="font-size: 0.85rem; border-radius: 10px;">
                            ⭐ {{ $kos->rating ? number_format($kos->rating, 1) : '-' }}
                        </span>
                    </div>

                    <p class="text-muted mb-3 d-flex align-items-center gap-2" style="font-size: 0.9rem;">
                        <i class="bi bi-geo-alt-fill text-danger"></i> {{ $kos->location ?? '-' }}
                    </p>

                    <hr class="text-slate-200 my-3">

                    <div class="d-flex flex-column gap-2 text-slate-600 mb-4" style="font-size: 0.9rem;">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Owner Contact</span>
                            <span class="fw-semibold text-slate-700">📞 {{ $contact }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Owner Name</span>
                            <span class="fw-semibold text-slate-700">{{ $kos->owner_name ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Rooms Overview</span>
                            <span class="fw-semibold text-slate-700">
                                {{ $kos->occupied_rooms }} / {{ $kos->total_rooms }} Occupied
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Price and Action Footer -->
                <div class="bg-light p-3.5 border-0 d-flex justify-content-between align-items-center mt-auto" style="border-top: 1px solid #f1f5f9 !important;">
                    <div>
                        <span class="text-muted small d-block">Price Per Month</span>
                        <span class="fw-bold text-primary" style="font-size: 1.15rem;">💰 Rp {{ number_format($kos->price_per_month, 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('admin.kos.show', $kos->id) }}" class="btn-action-view rounded-pill">
                        <i class="bi bi-eye"></i> View Detail
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center py-5">
            <div class="d-flex flex-column align-items-center justify-content-center py-4">
                <div class="empty-state-icon mb-3">
                    <i class="bi bi-building"></i>
                </div>
                <h5 class="fw-bold mb-1" style="color: #475569;">No kos listings found.</h5>
                <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any boarding house listings matching your query.</p>
            </div>
        </div>
    @endforelse
</div>

<!-- Pagination Section -->
<div class="mt-3">
    {{ $kosListings->links('pagination::bootstrap-5') }}
</div>

@endsection
