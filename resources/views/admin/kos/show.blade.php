@extends('admin.layouts.app')

@section('title', 'Kos Detail')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Kos Detail</h2>
    <a href="{{ route('admin.kos.index') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Kos Information</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <th class="table-light" style="width: 220px;">Title</th>
                        <td>{{ $kos->title }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Location</th>
                        <td>{{ $kos->location ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Description</th>
                        <td>{{ $kos->description ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Monthly Price</th>
                        <td>Rp {{ number_format($kos->price_per_month, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Rating</th>
                        <td>{{ $kos->rating ? number_format($kos->rating, 1) : '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Owner Name</th>
                        <td>{{ $kos->owner_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Owner Contact</th>
                        <td>{{ $kos->owner_contact ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Created At</th>
                        <td>{{ $kos->created_at ? \Carbon\Carbon::parse($kos->created_at)->format('d M Y H:i') : '-' }}</td>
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
                <h6>Total Rooms</h6>
                <h2>{{ $stats['totalRooms'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Available Rooms</h6>
                <h2>{{ $stats['availableRooms'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Occupied Rooms</h6>
                <h2>{{ $stats['occupiedRooms'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Maintenance Rooms</h6>
                <h2>{{ $stats['maintenanceRooms'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6>Active Tenants</h6>
                <h2>{{ $stats['activeTenants'] }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Rooms</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Room Number</th>
                        <th>Room Type</th>
                        <th>Monthly Price</th>
                        <th>Rental Type</th>
                        <th>Status</th>
                        <th>Max Occupant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr>
                            <td>{{ $room->room_number }}</td>
                            <td>{{ $room->room_type ?? '-' }}</td>
                            <td>Rp {{ number_format($room->price_per_month, 0, ',', '.') }}</td>
                            <td>{{ $room->rental_type ? ucfirst($room->rental_type) : '-' }}</td>
                            <td>
                                <span class="badge text-bg-success">
                                    {{ ucfirst($room->status) }}
                                </span>
                            </td>
                            <td>{{ $room->max_occupant ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No rooms found.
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
        <strong>Tenant Registrations</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User Name</th>
                        <th>Room Number</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Registered At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <td>{{ $registration->user_name ?? '-' }}</td>
                            <td>{{ $registration->room_number ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-success">
                                    {{ ucfirst($registration->status) }}
                                </span>
                            </td>
                            <td>{{ $registration->start_date ? \Carbon\Carbon::parse($registration->start_date)->format('d M Y') : '-' }}</td>
                            <td>{{ $registration->end_date ? \Carbon\Carbon::parse($registration->end_date)->format('d M Y') : '-' }}</td>
                            <td>{{ $registration->registered_at ? \Carbon\Carbon::parse($registration->registered_at)->format('d M Y H:i') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No tenant registrations found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
