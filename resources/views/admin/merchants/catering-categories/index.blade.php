@extends('admin.layouts.app')

@section('title', 'Kategori Paket Catering')

@section('content')

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Kategori Paket Catering</h2>
        <p class="text-muted mb-0">Kelola pilihan kategori paket catering untuk merchant dan menu mobile</p>
    </div>
    <a href="{{ route('admin.merchants.index') }}" class="btn-back">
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
    <div class="col-12 col-xl-4">
        <div class="info-card h-100">
            <h5 class="info-card-title mb-4">
                <i class="bi bi-plus-circle me-2 text-primary"></i>Tambah Kategori
            </h5>

            <form method="POST" action="{{ route('admin.merchants.catering-categories.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="category_name" class="form-label fw-semibold">Nama Kategori</label>
                    <input
                        id="category_name"
                        type="text"
                        name="category_name"
                        value="{{ old('category_name') }}"
                        class="form-control shadow-none"
                        maxlength="100"
                        placeholder="Harian, Mingguan, Diet, Premium"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="scope" class="form-label fw-semibold">Scope</label>
                    <select id="scope" name="scope" class="form-select shadow-none" required>
                        <option value="global" @selected(old('scope', 'global') === 'global')>Global</option>
                        <option value="merchant" @selected(old('scope') === 'merchant')>Khusus Merchant</option>
                    </select>
                </div>

                <div class="mb-3" id="merchantField">
                    <label for="merchant_id" class="form-label fw-semibold">Merchant Catering</label>
                    <select id="merchant_id" name="merchant_id" class="form-select shadow-none">
                        <option value="">Pilih merchant</option>
                        @foreach ($merchants as $merchant)
                            <option value="{{ $merchant->id }}" @selected(old('merchant_id') === $merchant->id)>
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
                        rows="3"
                        maxlength="1000"
                        placeholder="Keterangan singkat kategori"
                    >{{ old('description') }}</textarea>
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
                        @checked(old('is_active', '1') === '1')
                    >
                    <label class="form-check-label fw-semibold" for="is_active">Aktif</label>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-save me-1"></i> Simpan Kategori
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="card filter-card mb-4">
            <div class="card-body p-3.5">
                <form method="GET" action="{{ route('admin.merchants.catering-categories.index') }}" class="row g-3 align-items-center">
                    <div class="col-12 col-md-6">
                        <div class="search-input-wrapper">
                            <span class="search-input-icon">
                                <i class="bi bi-search"></i>
                            </span>
                            <input
                                type="text"
                                name="search"
                                value="{{ $search }}"
                                class="form-control filter-search-input shadow-none w-100"
                                placeholder="Cari kategori atau merchant"
                            >
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <select name="scope" class="form-select shadow-none">
                            <option value="all" @selected($scope === 'all')>Semua scope</option>
                            <option value="global" @selected($scope === 'global')>Global</option>
                            <option value="merchant" @selected($scope === 'merchant')>Merchant</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-search flex-grow-1">
                            <i class="bi bi-search me-1"></i>Filter
                        </button>
                        @if ($search || $scope !== 'all')
                            <a href="{{ route('admin.merchants.catering-categories.index') }}" class="btn btn-reset">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="user-summary-card h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Kategori
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($categories->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper">
                    <i class="bi bi-tags"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-tags me-2 text-primary"></i>Daftar Kategori Paket</h5>
            <small>Kategori ini dipakai merchant catering saat membuat produk/paket</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Scope</th>
                        <th>Merchant</th>
                        <th>Status</th>
                        <th>Produk</th>
                        <th>Dibuat Oleh</th>
                        <th class="text-center" style="width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="fw-semibold text-slate-700">{{ $category->category_name }}</div>
                                @if ($category->description)
                                    <small class="text-muted">{{ $category->description }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $category->scope === 'global' ? 'bg-primary' : 'bg-info' }} bg-opacity-10 {{ $category->scope === 'global' ? 'text-primary' : 'text-info' }} border-0 px-3 py-2">
                                    {{ ucfirst($category->scope ?? 'global') }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $category->merchant_name ?? 'Semua merchant catering' }}</td>
                            <td>
                                <span class="badge {{ $category->is_active ? 'bg-success' : 'bg-secondary' }} bg-opacity-10 {{ $category->is_active ? 'text-success' : 'text-secondary' }} border-0 px-3 py-2">
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>{{ (int) $category->product_usage_count }}</td>
                            <td class="text-muted">{{ $category->created_by_name ?? '-' }}</td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-2">
                                    <a href="{{ route('admin.merchants.catering-categories.edit', $category->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.merchants.catering-categories.destroy', $category->id) }}"
                                        onsubmit="return confirm('Hapus kategori paket catering ini?');"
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
                            <td colspan="7" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-tags"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">Belum ada kategori</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">Tambahkan kategori paket catering pertama dari form di halaman ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div class="text-muted" style="font-size: 0.9rem;">
                Showing {{ $categories->firstItem() ?? 0 }} to {{ $categories->lastItem() ?? 0 }} of {{ $categories->total() }} categories
            </div>
            <div>
                {{ $categories->links('pagination::bootstrap-5') }}
            </div>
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
