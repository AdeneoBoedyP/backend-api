@extends('admin.layouts.app')

@section('title', 'Merchants Management')

@section('content')

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Merchants Management</h2>
        <p class="text-muted mb-0">Manage merchant businesses registered in the platform</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.merchants.create') }}" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i> Tambah Merchant
        </a>
        <a href="{{ route('admin.merchant-complaints.index') }}" class="btn btn-outline-danger">
            <i class="bi bi-exclamation-octagon me-1"></i> Pengaduan Merchant
        </a>
        <a href="{{ route('admin.merchants.catering-categories.index') }}" class="btn btn-primary">
            <i class="bi bi-tags me-1"></i> Kategori Paket Catering
        </a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success border-0 shadow-sm mb-4">
        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
    </div>
@endif

<!-- Total Merchants Summary Card -->
<div class="row mb-4">
    <div class="col-12 col-md-4">
        <div class="user-summary-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Merchants
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($merchants->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper" style="background: #eff6ff; color: #2563eb; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="bi bi-shop"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.merchants.index') }}" class="row g-3 align-items-center">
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
                        placeholder="Search by business name or email"
                    >
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search)
                    <a href="{{ route('admin.merchants.index') }}" class="btn btn-reset">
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
            <h5><i class="bi bi-shop me-2 text-primary"></i>Merchants List</h5>
            <small>Overview of all registered platform merchants</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>Type</th>
                        <th>Owner</th>
                        <th>Phone</th>
                        <th>Products</th>
                        <th>Revenue</th>
                        <th class="text-center" style="width: 150px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($merchants as $merchant)
                        @php
                            $type = strtolower($merchant->merchant_type ?? '');
                            $typeClass = match($type) {
                                'cafe' => 'badge-type-cafe',
                                'laundry' => 'badge-type-laundry',
                                'catering' => 'badge-type-catering',
                                default => 'bg-secondary text-white',
                            };
                            
                            $revenue = \Illuminate\Support\Facades\DB::table('orders')
                                ->where('merchant_id', $merchant->id)
                                ->sum('total_harga');
                        @endphp
                        <tr>
                            <td class="fw-semibold text-slate-700">{{ $merchant->business_name }}</td>
                            <td>
                                <span class="badge {{ $typeClass }}">
                                    {{ ucfirst($merchant->merchant_type ?? '-') }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $merchant->display_name ?? '-' }}</td>
                            <td>{{ $merchant->phone ?? '-' }}</td>
                            <td>{{ $merchant->total_products }}</td>
                            <td>
                                <span class="fw-bold">Rp {{ number_format($revenue, 0, ',', '.') }}</span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-2">
                                    <a
                                        href="{{ route('admin.merchants.show', $merchant->id) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="Detail"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a
                                        href="{{ route('admin.merchants.edit', $merchant->id) }}"
                                        class="btn btn-sm btn-outline-warning"
                                        title="Edit"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.merchants.destroy', $merchant->id) }}"
                                        class="d-inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus merchant ini beserta akun loginnya?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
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
                                        <i class="bi bi-shop"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">No merchants found.</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any merchants matching your query.</p>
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
                Showing {{ $merchants->firstItem() ?? 0 }} to {{ $merchants->lastItem() ?? 0 }} of {{ $merchants->total() }} merchants
            </div>
            <div>
                {{ $merchants->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@endsection
