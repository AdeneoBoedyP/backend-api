@extends('admin.layouts.app')

@section('title', 'Edit Merchant')

@section('content')

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Edit Merchant</h2>
        <p class="text-muted mb-0">Perbarui kredensial akun dan profil bisnis merchant</p>
    </div>
    <a href="{{ route('admin.merchants.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <div class="fw-semibold mb-1">Input belum valid</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('admin.merchants.update', $merchant->id) }}">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <!-- Akun User & Info Utama -->
        <div class="col-12 col-lg-6">
            <div class="info-card">
                <h5 class="info-card-title mb-4">
                    <i class="bi bi-person-badge me-2 text-primary"></i>1. Kredensial Akun & Status
                </h5>

                <div class="mb-3">
                    <label for="display_name" class="form-label fw-semibold">Nama Pemilik / Display Name</label>
                    <input
                        id="display_name"
                        type="text"
                        name="display_name"
                        value="{{ old('display_name', $merchant->display_name) }}"
                        class="form-control shadow-none"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Login</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $merchant->email) }}"
                        class="form-control shadow-none"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password Baru</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control shadow-none"
                        minlength="6"
                        placeholder="Kosongkan jika tidak ingin mengubah password"
                    >
                    <small class="text-muted mt-1 d-block">Minimal 6 karakter jika ingin mengganti password.</small>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label fw-semibold">Nomor Telepon / WA</label>
                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone', $merchant->phone) }}"
                        class="form-control shadow-none"
                        maxlength="20"
                    >
                </div>

                <div class="mb-3">
                    <label for="merchant_type" class="form-label fw-semibold">Tipe Merchant</label>
                    <select id="merchant_type" name="merchant_type" class="form-select shadow-none" required>
                        <option value="catering" @selected(old('merchant_type', $merchant->merchant_type) === 'catering')>Catering</option>
                        <option value="laundry" @selected(old('merchant_type', $merchant->merchant_type) === 'laundry')>Laundry</option>
                        <option value="cafe" @selected(old('merchant_type', $merchant->merchant_type) === 'cafe')>Cafe / Tempat Makan</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label fw-semibold">Status Merchant</label>
                    <select id="status" name="status" class="form-select shadow-none" required>
                        <option value="active" @selected(old('status', $merchant->status) === 'active')>Aktif</option>
                        <option value="inactive" @selected(old('status', $merchant->status) === 'inactive')>Nonaktif</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Profil Bisnis & Alamat -->
        <div class="col-12 col-lg-6">
            <div class="info-card">
                <h5 class="info-card-title mb-4">
                    <i class="bi bi-shop me-2 text-primary"></i>2. Profil & Lokasi Bisnis
                </h5>

                <div class="mb-3">
                    <label for="business_name" class="form-label fw-semibold">Nama Bisnis / Toko</label>
                    <input
                        id="business_name"
                        type="text"
                        name="business_name"
                        value="{{ old('business_name', $merchant->business_name) }}"
                        class="form-control shadow-none"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold">Deskripsi Bisnis</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control shadow-none"
                        rows="3"
                        maxlength="1000"
                    >{{ old('description', $merchant->description) }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="open_time" class="form-label fw-semibold">Jam Buka</label>
                        <input
                            id="open_time"
                            type="text"
                            name="open_time"
                            value="{{ old('open_time', substr($merchant->open_time ?? '08:00', 0, 5)) }}"
                            class="form-control shadow-none"
                            placeholder="08:00"
                        >
                    </div>
                    <div class="col-6">
                        <label for="close_time" class="form-label fw-semibold">Jam Tutup</label>
                        <input
                            id="close_time"
                            type="text"
                            name="close_time"
                            value="{{ old('close_time', substr($merchant->close_time ?? '21:00', 0, 5)) }}"
                            class="form-control shadow-none"
                            placeholder="21:00"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label fw-semibold">Alamat Lengkap</label>
                    <textarea
                        id="address"
                        name="address"
                        class="form-control shadow-none"
                        rows="2"
                        maxlength="500"
                    >{{ old('address', $merchant->address) }}</textarea>
                </div>

                <div class="row g-3">
                    <div class="col-6">
                        <label for="latitude" class="form-label fw-semibold">Latitude</label>
                        <input
                            id="latitude"
                            type="text"
                            name="latitude"
                            value="{{ old('latitude', $merchant->latitude) }}"
                            class="form-control shadow-none"
                            placeholder="-8.123456"
                        >
                    </div>
                    <div class="col-6">
                        <label for="longitude" class="form-label fw-semibold">Longitude</label>
                        <input
                            id="longitude"
                            type="text"
                            name="longitude"
                            value="{{ old('longitude', $merchant->longitude) }}"
                            class="form-control shadow-none"
                            placeholder="113.123456"
                        >
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="col-12 text-end">
            <button type="submit" class="btn btn-primary px-4 py-2.5">
                <i class="bi bi-save me-1.5"></i> Simpan Perubahan
            </button>
        </div>
    </div>
</form>

@endsection
