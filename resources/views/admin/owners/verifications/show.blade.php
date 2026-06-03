@extends('admin.layouts.app')

@section('title', 'Detail Verifikasi Owner')

@section('content')

@php
    $status = $owner->owner_verification_status ?? 'draft';
    $badgeClass = match ($status) {
        'approved' => 'bg-success',
        'pending' => 'bg-warning text-dark',
        'rejected' => 'bg-danger',
        default => 'bg-secondary',
    };
@endphp

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Detail Verifikasi Owner</h2>
        <p class="text-muted mb-0">Periksa data profil dan foto KTP owner</p>
    </div>
    <a href="{{ route('admin.owners.verifications.index') }}" class="btn-back">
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
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="info-card h-100">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-person-badge me-2 text-primary"></i>Data Owner
            </h5>

            <div class="d-flex flex-column gap-3">
                <div>
                    <div class="text-muted small fw-semibold">Nama</div>
                    <div class="fw-semibold">{{ $owner->display_name ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Email</div>
                    <div>{{ $owner->email ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Nomor HP</div>
                    <div>{{ $owner->phone ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Alamat</div>
                    <div>{{ $owner->address ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Status</div>
                    <span class="badge {{ $badgeClass }}">{{ ucfirst($status) }}</span>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Tanggal Submit</div>
                    <div>{{ $owner->owner_verification_submitted_at ? \Carbon\Carbon::parse($owner->owner_verification_submitted_at)->format('d M Y H:i') : '-' }}</div>
                </div>
                @if ($owner->owner_verification_rejection_reason)
                    <div>
                        <div class="text-muted small fw-semibold">Alasan Penolakan</div>
                        <div class="text-danger">{{ $owner->owner_verification_rejection_reason }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="info-card h-100">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-card-image me-2 text-primary"></i>Foto KTP
            </h5>

            @if ($owner->ktp_photo)
                <img src="{{ $owner->ktp_photo }}" alt="Foto KTP {{ $owner->display_name }}" class="img-fluid rounded border">
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-card-image fs-1 d-block mb-2"></i>
                    Foto KTP belum diupload
                </div>
            @endif
        </div>
    </div>
</div>

<div class="dashboard-table-card mt-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-check2-square me-2 text-primary"></i>Keputusan Admin</h5>
            <small>Owner approved dapat menambahkan kamar dan kos</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="d-flex flex-column flex-lg-row gap-3">
            <form method="POST" action="{{ route('admin.owners.verifications.approve', $owner->id) }}">
                @csrf
                @method('PUT')
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle me-1"></i> Approve
                </button>
            </form>

            <form method="POST" action="{{ route('admin.owners.verifications.reject', $owner->id) }}" class="flex-grow-1">
                @csrf
                @method('PUT')
                <div class="input-group">
                    <input type="text" name="reason" class="form-control" placeholder="Alasan penolakan" required>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle me-1"></i> Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
