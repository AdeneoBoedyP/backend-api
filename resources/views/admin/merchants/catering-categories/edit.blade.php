@extends('admin.layouts.app')

@section('title', 'Edit Kategori Paket Catering')

@section('content')

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Edit Kategori Paket Catering</h2>
        <p class="text-muted mb-0">Perbarui kategori paket yang digunakan merchant catering</p>
    </div>
    <a href="{{ route('admin.merchants.catering-categories.index') }}" class="btn-back">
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
    <div class="col-12 col-lg-7">
        <div class="info-card">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-pencil-square me-2 text-primary"></i>Detail Kategori
            </h5>

            <form method="POST" action="{{ route('admin.merchants.catering-categories.update', $category->id) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="category_name" class="form-label fw-semibold">Nama Kategori</label>
                    <input
                        id="category_name"
                        type="text"
                        name="category_name"
                        value="{{ old('category_name', $category->category_name) }}"
                        class="form-control shadow-none"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="scope" class="form-label fw-semibold">Scope</label>
                    <select id="scope" name="scope" class="form-select shadow-none" required>
                        <option value="global" @selected(old('scope', $category->scope) === 'global')>Global</option>
                        <option value="merchant" @selected(old('scope', $category->scope) === 'merchant')>Khusus Merchant</option>
                    </select>
                </div>

                <div class="mb-3" id="merchantField">
                    <label for="merchant_id" class="form-label fw-semibold">Merchant Catering</label>
                    <select id="merchant_id" name="merchant_id" class="form-select shadow-none">
                        <option value="">Pilih merchant</option>
                        @foreach ($merchants as $merchant)
                            <option value="{{ $merchant->id }}" @selected(old('merchant_id', $category->merchant_id) === $merchant->id)>
                                {{ $merchant->business_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold">Deskripsi</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control shadow-none"
                        rows="4"
                        maxlength="1000"
                    >{{ old('description', $category->description) }}</textarea>
                </div>

                <input type="hidden" name="is_active" value="0">
                <div class="form-check form-switch mb-4">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="is_active"
                        name="is_active"
                        value="1"
                        @checked((string) old('is_active', (int) $category->is_active) === '1')
                    >
                    <label class="form-check-label fw-semibold" for="is_active">Aktif</label>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const scopeInput = document.getElementById('scope');
    const merchantField = document.getElementById('merchantField');
    const merchantInput = document.getElementById('merchant_id');

    function syncMerchantField() {
        const merchantScoped = scopeInput.value === 'merchant';
        merchantField.style.display = merchantScoped ? 'block' : 'none';
        merchantInput.required = merchantScoped;
        if (!merchantScoped) {
            merchantInput.value = '';
        }
    }

    scopeInput.addEventListener('change', syncMerchantField);
    syncMerchantField();
</script>
@endpush
