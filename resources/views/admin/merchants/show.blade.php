@extends('admin.layouts.app')

@section('title', 'Merchant Profile')

@section('content')

@php
    $type = strtolower($merchant->merchant_type ?? '');
    $typeClass = match($type) {
        'cafe' => 'badge-type-cafe',
        'laundry' => 'badge-type-laundry',
        'catering' => 'badge-type-catering',
        default => 'bg-secondary text-white',
    };
@endphp

<!-- Header Section -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-slate-800">Merchant Profile</h2>
        <p class="text-muted mb-0">View merchant business information and performance</p>
    </div>
    <a href="{{ route('admin.merchants.index') }}" class="btn-back">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

<!-- Main Content Grid -->
<div class="row g-4">
    <!-- Left Column: Business Profile Card -->
    <div class="col-12 col-lg-4 col-xl-3">
        <div class="profile-card h-100 d-flex flex-column align-items-center justify-content-start">
            <div class="profile-avatar-wrapper">
                <div class="profile-avatar-circle" style="background: linear-gradient(135deg, #0891b2 0%, #22d3ee 100%); box-shadow: 0 8px 20px rgba(8, 145, 178, 0.25);">
                    {{ strtoupper(mb_substr($merchant->business_name ?? 'M', 0, 1)) }}
                </div>
            </div>
            
            <h4 class="fw-bold mb-2 text-slate-800" style="word-break: break-word;">
                {{ $merchant->business_name }}
            </h4>
            
            <div class="mb-3">
                <span class="badge {{ $typeClass }}">
                    {{ ucfirst($merchant->merchant_type ?? '-') }}
                </span>
            </div>
            
            <div class="text-muted small mb-4" style="word-break: break-all;">
                {{ $merchant->email }}
            </div>
            
            <hr class="w-100 my-3 text-slate-200">
            
            <div class="d-flex flex-column gap-3 text-start w-100 px-2 text-slate-600">
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;">Phone</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $merchant->phone ?? '-' }}</span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;">Address</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $merchant->address ?? '-' }}</span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;">Owner</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $merchant->display_name ?? '-' }}</span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;">Average Rating</span>
                    <span class="info-value" style="font-size: 0.95rem;">
                        @if($stats['averageRating'])
                            <i class="bi bi-star-fill text-warning me-1"></i>{{ number_format($stats['averageRating'], 1) }} / 5.0
                        @else
                            -
                        @endif
                    </span>
                </div>
                <div class="info-block p-2.5">
                    <span class="info-label" style="font-size: 0.75rem;">Joined</span>
                    <span class="info-value" style="font-size: 0.95rem;">{{ $merchant->created_at ? \Carbon\Carbon::parse($merchant->created_at)->format('d M Y') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Statistics, Products, Promos, Orders -->
    <div class="col-12 col-lg-8 col-xl-9">
        
        <!-- Business Statistics Grid -->
        <div class="row g-3 mb-4">
            <!-- Products Card -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3.5">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold" style="text-transform: uppercase; letter-spacing: 0.5px;">Products</span>
                            <div class="p-2 rounded-3 bg-primary bg-opacity-10 text-primary" style="font-size: 1.25rem;">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-slate-800">{{ $stats['totalProducts'] }}</h3>
                    </div>
                </div>
            </div>
            
            <!-- Promos Card -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3.5">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold" style="text-transform: uppercase; letter-spacing: 0.5px;">Promos</span>
                            <div class="p-2 rounded-3 bg-warning bg-opacity-10 text-warning" style="font-size: 1.25rem;">
                                <i class="bi bi-gift"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-slate-800">{{ $stats['activePromos'] }}</h3>
                    </div>
                </div>
            </div>
            
            <!-- Orders Card -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-3.5">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted small fw-semibold" style="text-transform: uppercase; letter-spacing: 0.5px;">Orders</span>
                            <div class="p-2 rounded-3 bg-info bg-opacity-10 text-info" style="font-size: 1.25rem;">
                                <i class="bi bi-receipt"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0 text-slate-800">{{ $stats['totalOrders'] }}</h3>
                    </div>
                </div>
            </div>
            
            <!-- Revenue Card (Most Prominent) -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dashboard-card h-100 border-0" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); color: white;">
                    <div class="card-body p-3.5">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-semibold text-white-50" style="text-transform: uppercase; letter-spacing: 0.5px;">Revenue</span>
                            <div class="p-2 rounded-3" style="font-size: 1.25rem; background: rgba(255, 255, 255, 0.15); color: white;">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold mb-0">Rp {{ number_format($stats['totalRevenue'], 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Section -->
        <div class="card mb-4 border-0 shadow-sm" style="border-radius: 20px;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold text-slate-800 mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>Products</h5>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="row g-3">
                    @forelse ($products as $product)
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="card h-100 border-0" style="background-color: #f8fafc; border-radius: 14px; border: 1px solid #f1f5f9; transition: all 0.2s ease;">
                                <div class="card-body p-3.5 d-flex flex-column justify-content-between">
                                    <div>
                                        <h6 class="fw-bold text-slate-700 mb-1" style="word-break: break-word;">{{ $product->nama_produk }}</h6>
                                        <p class="text-muted small mb-2" style="font-size: 0.85rem;">
                                            {{ isset($product->description) ? $product->description : '-' }}
                                        </p>
                                    </div>
                                    <div class="fw-bold text-primary" style="font-size: 1.05rem;">
                                        Rp {{ number_format($product->harga, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="text-center text-muted py-4">No products found.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Promotions Section -->
        <div class="card mb-4 border-0 shadow-sm" style="border-radius: 20px;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                <h5 class="fw-bold text-slate-800 mb-0"><i class="bi bi-gift me-2 text-primary"></i>Promotions</h5>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="row g-3">
                    @forelse ($promos as $promo)
                        <div class="col-12 col-md-6 col-xl-4">
                            <div class="card h-100 border-0" style="background-color: #f8fafc; border-radius: 14px; border: 1px solid #f1f5f9; transition: all 0.2s ease;">
                                <div class="card-body p-3.5 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <h6 class="fw-bold text-slate-700 mb-0" style="word-break: break-word;">{{ $promo->name }}</h6>
                                            @if ($promo->is_active)
                                                <span class="badge badge-role-owner py-1 px-2.5" style="font-size: 0.75rem;">Active</span>
                                            @else
                                                <span class="badge badge-role-admin py-1 px-2.5" style="font-size: 0.75rem;">Inactive</span>
                                            @endif
                                        </div>
                                        <div class="text-muted small mb-2">
                                            Type: {{ ucfirst($promo->discount_type) }}
                                        </div>
                                    </div>
                                    <div class="fw-bold text-success" style="font-size: 1.05rem;">
                                        @if(strtolower($promo->discount_type) === 'percent')
                                            {{ number_format($promo->discount_value, 0, ',', '.') }}% Off
                                        @else
                                            Rp {{ number_format($promo->discount_value, 0, ',', '.') }} Off
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="text-center text-muted py-4">No promos found.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Recent Orders Section -->
        <div class="dashboard-table-card">
            <div class="dashboard-table-header">
                <div>
                    <h5><i class="bi bi-receipt me-2 text-primary"></i>Recent Orders</h5>
                    <small>Overview of the 10 most recent merchant orders</small>
                </div>
            </div>
            <div class="dashboard-table-body">
                <div class="table-responsive">
                    <table class="table modern-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Payment Status</th>
                                <th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                <tr>
                                    <td class="fw-semibold text-slate-700">#{{ $order->id }}</td>
                                    <td class="fw-bold">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                                    <td>
                                        @php
                                            $status = strtolower($order->status ?? '');
                                            $statusClass = match($status) {
                                                'completed', 'done', 'success' => 'badge-role-owner',
                                                'pending', 'waiting' => 'badge-role-merchant',
                                                'cancelled', 'failed' => 'badge-role-admin',
                                                default => 'bg-secondary text-white',
                                            };
                                        @endphp
                                        <span class="badge {{ $statusClass }}">
                                            {{ ucfirst($order->status ?? '-') }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $paymentStatus = strtolower($order->payment_status ?? '');
                                            $paymentClass = match($paymentStatus) {
                                                'paid', 'success' => 'badge-role-owner',
                                                'pending', 'unpaid' => 'badge-role-merchant',
                                                'failed' => 'badge-role-admin',
                                                default => 'bg-secondary text-white',
                                            };
                                        @endphp
                                        <span class="badge {{ $paymentClass }}">
                                            {{ ucfirst($order->payment_status ?? '-') }}
                                        </span>
                                    </td>
                                    <td class="text-muted">{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y H:i') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                            <div class="empty-state-icon mb-3">
                                                <i class="bi bi-receipt"></i>
                                            </div>
                                            <h5 class="fw-bold mb-1" style="color: #475569;">No recent orders found</h5>
                                            <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any orders for this merchant.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

@endsection

