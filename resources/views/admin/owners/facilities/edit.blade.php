@extends('admin.layouts.app')

@section('title', 'Edit Kos Facility')

@section('content')

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Edit Kos Facility</h2>
        <p class="text-muted mb-0">Update a facility option used by owner kos listings and rooms</p>
    </div>
    <a href="{{ route('admin.owners.facilities.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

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

<div class="row">
    <div class="col-12 col-lg-6">
        <div class="info-card">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-pencil-square me-2 text-primary"></i>Facility Detail
            </h5>

            <form method="POST" action="{{ route('admin.owners.facilities.update', $facility->id) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">Facility Name</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $facility->name) }}"
                        class="form-control shadow-none"
                        maxlength="100"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
