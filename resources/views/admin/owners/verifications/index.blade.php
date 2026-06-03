@extends('admin.layouts.app')

@section('title', 'Verifikasi Owner')

@section('content')

@php
    $statusOptions = [
        'all' => 'Semua',
        'pending' => 'Pending',
        'draft' => 'Draft',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
    $badgeClass = fn ($value) => match ($value) {
        'approved' => 'bg-success',
        'pending' => 'bg-warning text-dark',
        'rejected' => 'bg-danger',
        default => 'bg-secondary',
    };
@endphp

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Verifikasi Owner</h2>
        <p class="text-muted mb-0">Review profil owner dan foto KTP sebelum owner dapat menambahkan kamar</p>
    </div>
    <a href="{{ route('admin.owners.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.owners.verifications.index') }}" class="row g-3 align-items-center">
            <div class="col-12 col-md-8">
                <select name="status" class="form-select shadow-none">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <button type="submit" class="btn btn-search w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-shield-check me-2 text-primary"></i>Daftar Verifikasi</h5>
            <small>Owner pending harus disetujui sebelum bisa tambah kamar</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama Owner</th>
                        <th>Email</th>
                        <th>Nomor HP</th>
                        <th>Status</th>
                        <th>Tanggal Submit</th>
                        <th class="text-center" style="width: 140px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($owners as $owner)
                        <tr>
                            <td class="fw-semibold text-slate-700">{{ $owner->display_name ?? '-' }}</td>
                            <td class="text-muted">{{ $owner->email }}</td>
                            <td>{{ $owner->phone ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $badgeClass($owner->owner_verification_status ?? 'draft') }}">
                                    {{ ucfirst($owner->owner_verification_status ?? 'draft') }}
                                </span>
                            </td>
                            <td class="text-muted">
                                {{ $owner->owner_verification_submitted_at ? \Carbon\Carbon::parse($owner->owner_verification_submitted_at)->format('d M Y H:i') : '-' }}
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.owners.verifications.show', $owner->id) }}" class="btn-action-view">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="empty-state-icon mb-3">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <h5 class="fw-bold mb-1" style="color: #475569;">Tidak ada data verifikasi</h5>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div class="text-muted" style="font-size: 0.9rem;">
                Showing {{ $owners->firstItem() ?? 0 }} to {{ $owners->lastItem() ?? 0 }} of {{ $owners->total() }} owners
            </div>
            <div>{{ $owners->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
</div>

@endsection
