@extends('admin.layouts.app')

@section('title', 'Merchants')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Merchants</h2>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.merchants.index') }}" class="row g-2 mb-3">
            <div class="col-md-5">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Search by business name or email"
                >
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-success">Search</button>
            </div>
            @if ($search)
                <div class="col-md-auto">
                    <a href="{{ route('admin.merchants.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Business Name</th>
                        <th>Merchant Type</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Total Products</th>
                        <th>Total Orders</th>
                        <th>Average Rating</th>
                        <th>Created At</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($merchants as $merchant)
                        <tr>
                            <td>{{ $merchant->business_name }}</td>
                            <td>
                                <span class="badge text-bg-success">
                                    {{ $merchant->merchant_type ? ucfirst($merchant->merchant_type) : '-' }}
                                </span>
                            </td>
                            <td>{{ $merchant->email }}</td>
                            <td>{{ $merchant->phone ?? '-' }}</td>
                            <td>{{ $merchant->total_products }}</td>
                            <td>{{ $merchant->total_orders }}</td>
                            <td>{{ $merchant->average_rating ? number_format($merchant->average_rating, 1) : '-' }}</td>
                            <td>{{ $merchant->created_at ? \Carbon\Carbon::parse($merchant->created_at)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.merchants.show', $merchant->id) }}"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No merchants found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $merchants->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
