@extends('admin.layouts.app')

@section('title', 'Owner Detail')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Owner Detail</h2>
    <a href="{{ route('admin.owners.index') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Owner Information</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <th class="table-light" style="width: 220px;">Display Name</th>
                        <td>{{ $owner->display_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Email</th>
                        <td>{{ $owner->email }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Phone</th>
                        <td>{{ $owner->phone ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Address</th>
                        <td>{{ $owner->address ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Total Properties</h6>
                <h2>{{ $stats['totalProperties'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Total Rooms</h6>
                <h2>{{ $stats['totalRooms'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Occupied Rooms</h6>
                <h2>{{ $stats['occupiedRooms'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Active Tenants</h6>
                <h2>{{ $stats['activeTenants'] }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <strong>Properties</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Property Name</th>
                        <th>Address</th>
                        <th>Monthly Price</th>
                        <th>Total Rooms</th>
                        <th>Occupied Rooms</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($properties as $property)
                        <tr>
                            <td>{{ $property->title ?? '-' }}</td>
                            <td>{{ $property->address ?? '-' }}</td>
                            <td>Rp {{ number_format($property->price_per_month ?? 0, 0, ',', '.') }}</td>
                            <td>{{ $property->total_rooms }}</td>
                            <td>{{ $property->occupied_rooms }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                No properties found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
