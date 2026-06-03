@extends('admin.layouts.app')

@section('title', 'Kos Facilities')

@section('content')

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Kos Facilities</h2>
        <p class="text-muted mb-0">Manage global facility options used by owner kos listings and rooms</p>
    </div>
    <a href="{{ route('admin.owners.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success border-0 shadow-sm">
        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning border-0 shadow-sm">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm">
        <div class="fw-semibold mb-1">Input belum valid</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-4">
        <div class="info-card h-100">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-plus-circle me-2 text-primary"></i>Add Facility
            </h5>

            <form method="POST" action="{{ route('admin.owners.facilities.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">Facility Name</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="form-control shadow-none"
                        maxlength="100"
                        placeholder="AC, WiFi, Kamar mandi dalam"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-save me-1"></i> Save Facility
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="user-summary-card h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Facilities
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($facilities->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper">
                    <i class="bi bi-tools"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-tools me-2 text-primary"></i>Facilities List</h5>
            <small>Facility options shown to owners when managing kos and rooms</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Facility</th>
                        <th>Created By</th>
                        <th>Usage</th>
                        <th>Created At</th>
                        <th class="text-center" style="width: 180px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($facilities as $facility)
                        @php
                            $usageCount = (int) $facility->room_usage_count + (int) $facility->kos_usage_count;
                        @endphp
                        <tr>
                            <td class="fw-semibold text-slate-700">{{ $facility->name }}</td>
                            <td class="text-muted">{{ $facility->created_by_name ?? '-' }}</td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border-0 px-3 py-2">
                                    {{ $usageCount }} usage
                                </span>
                            </td>
                            <td class="text-muted">
                                {{ $facility->created_at ? \Carbon\Carbon::parse($facility->created_at)->format('d M Y H:i') : '-' }}
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-2">
                                    <a href="{{ route('admin.owners.facilities.edit', $facility->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.owners.facilities.destroy', $facility->id) }}"
                                        onsubmit="return confirm('Hapus fasilitas ini?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-tools"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">No facilities found</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">Add the first kos facility from the form on this page.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div class="text-muted" style="font-size: 0.9rem;">
                Showing {{ $facilities->firstItem() ?? 0 }} to {{ $facilities->lastItem() ?? 0 }} of {{ $facilities->total() }} facilities
            </div>
            <div>
                {{ $facilities->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@endsection
