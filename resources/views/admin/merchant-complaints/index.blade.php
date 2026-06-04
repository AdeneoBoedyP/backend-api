@extends('admin.layouts.app')

@section('title', 'Pengaduan Merchant')

@section('content')

<div class="mb-4">
    <h2 class="mb-1 fw-bold text-slate-800">Pengaduan Merchant</h2>
    <p class="text-muted mb-0">Pantau laporan user untuk layanan laundry dan catering</p>
</div>

<div class="row g-3 mb-4">
    @php
        $summaryCards = [
            ['label' => 'Total Pengaduan', 'value' => $stats['total'] ?? 0, 'icon' => 'bi-exclamation-octagon', 'color' => '#2563eb', 'bg' => '#eff6ff'],
            ['label' => 'Belum Ditangani', 'value' => $stats['open'] ?? 0, 'icon' => 'bi-hourglass-split', 'color' => '#dc2626', 'bg' => '#fef2f2'],
            ['label' => 'Laundry', 'value' => $stats['laundry'] ?? 0, 'icon' => 'bi-droplet', 'color' => '#0891b2', 'bg' => '#ecfeff'],
            ['label' => 'Catering', 'value' => $stats['catering'] ?? 0, 'icon' => 'bi-cup-hot', 'color' => '#f97316', 'bg' => '#fff7ed'],
        ];
    @endphp
    @foreach ($summaryCards as $card)
        <div class="col-12 col-md-6 col-xl-3">
            <div class="user-summary-card h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.78rem; letter-spacing: 0.5px; text-transform: uppercase;">
                            {{ $card['label'] }}
                        </div>
                        <div class="h3 fw-bold mb-0" style="color: {{ $card['color'] }};">
                            {{ number_format($card['value']) }}
                        </div>
                    </div>
                    <div style="background: {{ $card['bg'] }}; color: {{ $card['color'] }}; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.merchant-complaints.index') }}" class="row g-3 align-items-center">
            <div class="col-12 col-lg-5">
                <div class="search-input-wrapper">
                    <span class="search-input-icon">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        class="form-control filter-search-input shadow-none w-100"
                        placeholder="Cari merchant, user, order, atau alasan"
                    >
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <select name="service_type" class="form-select filter-search-input py-2 shadow-none border-1" style="border-radius: 14px !important; padding-left: 16px !important; border: 1.5px solid #e2e8f0 !important; font-size: 0.95rem;">
                    <option value="">Semua layanan</option>
                    <option value="laundry" {{ $serviceType === 'laundry' ? 'selected' : '' }}>Laundry</option>
                    <option value="catering" {{ $serviceType === 'catering' ? 'selected' : '' }}>Catering</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <select name="status" class="form-select filter-search-input py-2 shadow-none border-1" style="border-radius: 14px !important; padding-left: 16px !important; border: 1.5px solid #e2e8f0 !important; font-size: 0.95rem;">
                    <option value="">Semua status</option>
                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Belum ditangani</option>
                    <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search || $serviceType || $status)
                    <a href="{{ route('admin.merchant-complaints.index') }}" class="btn btn-reset">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-exclamation-octagon me-2 text-primary"></i>Daftar Pengaduan</h5>
            <small>Laporan user untuk merchant laundry dan catering</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Merchant</th>
                        <th>User</th>
                        <th>Layanan</th>
                        <th>Item</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        @php
                            $service = strtolower($report->service_type ?? '');
                            $statusValue = strtolower($report->status ?? 'open');
                            $photoUrls = json_decode($report->photo_urls ?? '[]', true);
                            $photoUrls = is_array($photoUrls) ? array_values(array_filter($photoUrls)) : [];
                            $photoUrl = $report->photo_url ?: ($photoUrls[0] ?? '');
                            $photoCount = max(count($photoUrls), $photoUrl ? 1 : 0);
                        @endphp
                        <tr>
                            <td class="text-muted" style="min-width: 132px;">
                                {{ $report->created_at ? \Carbon\Carbon::parse($report->created_at)->format('d M Y H:i') : '-' }}
                                @if ($report->order_code)
                                    <div class="small text-slate-600 fw-semibold">#{{ $report->order_code }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-slate-700">{{ $report->merchant_name ?: '-' }}</div>
                                <div class="small text-muted">{{ $report->merchant_id ?: '-' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-slate-700">{{ $report->user_name ?: 'User' }}</div>
                                <div class="small text-muted">{{ $report->user_email ?: '-' }}</div>
                            </td>
                            <td>
                                @if ($service === 'laundry')
                                    <span class="badge badge-type-laundry">Laundry</span>
                                @elseif ($service === 'catering')
                                    <span class="badge badge-type-catering">Catering</span>
                                @else
                                    <span class="badge bg-secondary text-white">{{ ucfirst($report->service_type ?? '-') }}</span>
                                @endif
                            </td>
                            <td class="fw-semibold text-slate-700">{{ $report->service_name ?: '-' }}</td>
                            <td style="min-width: 260px;">
                                {{ \Illuminate\Support\Str::limit($report->reason ?? '-', 140) }}
                            </td>
                            <td>
                                @if ($photoUrl)
                                    <a href="{{ $photoUrl }}" target="_blank" rel="noopener" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                                        <img
                                            src="{{ $photoUrl }}"
                                            alt="Bukti pengaduan"
                                            style="width: 64px; height: 64px; object-fit: cover; border-radius: 12px; border: 1px solid #e2e8f0;"
                                        >
                                        <span class="small fw-semibold">{{ $photoCount }} foto</span>
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($statusValue === 'open')
                                    <span class="badge" style="background-color: #fef2f2 !important; color: #dc2626 !important; border: 1px solid #fee2e2 !important; font-weight: 700;">Belum ditangani</span>
                                @elseif ($statusValue === 'resolved')
                                    <span class="badge badge-role-owner">Selesai</span>
                                @else
                                    <span class="badge bg-light text-slate-600">{{ ucfirst($statusValue) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-exclamation-octagon"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">Belum ada pengaduan.</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">Laporan user untuk laundry dan catering akan muncul di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div class="text-muted" style="font-size: 0.9rem;">
                Showing {{ $reports->firstItem() ?? 0 }} to {{ $reports->lastItem() ?? 0 }} of {{ $reports->total() }} reports
            </div>
            <div>
                {{ $reports->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@endsection
