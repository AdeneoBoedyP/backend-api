@extends('admin.layouts.app')

@section('title', 'Merchant Detail')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Merchant Detail</h2>
    <a href="{{ route('admin.merchants.index') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Merchant Information</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <th class="table-light" style="width: 220px;">Business Name</th>
                        <td>{{ $merchant->business_name }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Merchant Type</th>
                        <td>
                            <span class="badge text-bg-success">
                                {{ $merchant->merchant_type ? ucfirst($merchant->merchant_type) : '-' }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="table-light">Email</th>
                        <td>{{ $merchant->email }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Phone</th>
                        <td>{{ $merchant->phone ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Address</th>
                        <td>{{ $merchant->address ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Created At</th>
                        <td>{{ $merchant->created_at ? \Carbon\Carbon::parse($merchant->created_at)->format('d M Y H:i') : '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Total Products</h6>
                <h2>{{ $stats['totalProducts'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Total Orders</h6>
                <h2>{{ $stats['totalOrders'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Total Revenue</h6>
                <h2>Rp {{ number_format($stats['totalRevenue'], 0, ',', '.') }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Active Promos</h6>
                <h2>{{ $stats['activePromos'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Average Rating</h6>
                <h2>{{ $stats['averageRating'] ? number_format($stats['averageRating'], 1) : '-' }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Products</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>{{ $product->nama_produk }}</td>
                            <td>Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                            <td>{{ $product->created_at ? \Carbon\Carbon::parse($product->created_at)->format('d M Y H:i') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                No products found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Promos</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Promo Name</th>
                        <th>Discount Type</th>
                        <th>Discount Value</th>
                        <th>Active Status</th>
                        <th>Start At</th>
                        <th>End At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($promos as $promo)
                        <tr>
                            <td>{{ $promo->name }}</td>
                            <td>{{ ucfirst($promo->discount_type) }}</td>
                            <td>{{ number_format($promo->discount_value, 0, ',', '.') }}</td>
                            <td>
                                @if ($promo->is_active)
                                    <span class="badge text-bg-success">Active</span>
                                @else
                                    <span class="badge text-bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>{{ $promo->start_at ? \Carbon\Carbon::parse($promo->start_at)->format('d M Y H:i') : '-' }}</td>
                            <td>{{ $promo->end_at ? \Carbon\Carbon::parse($promo->end_at)->format('d M Y H:i') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No promos found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <strong>Recent Orders</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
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
                            <td>{{ $order->id }}</td>
                            <td>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($order->status) }}</td>
                            <td>{{ $order->payment_status ? ucfirst($order->payment_status) : '-' }}</td>
                            <td>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y H:i') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                No recent orders found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
