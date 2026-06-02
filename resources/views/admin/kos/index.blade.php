@extends('admin.layouts.app')

@section('title', 'Kos')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Kos</h2>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.kos.index') }}" class="row g-2 mb-3">
            <div class="col-md-5">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Search by title or location"
                >
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-success">Search</button>
            </div>
            @if ($search)
                <div class="col-md-auto">
                    <a href="{{ route('admin.kos.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Owner Name</th>
                        <th>Location</th>
                        <th>Monthly Price</th>
                        <th>Total Rooms</th>
                        <th>Occupied Rooms</th>
                        <th>Active Tenants</th>
                        <th>Rating</th>
                        <th>Created At</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kosListings as $kos)
                        <tr>
                            <td>{{ $kos->title }}</td>
                            <td>{{ $kos->owner_name ?? '-' }}</td>
                            <td>{{ $kos->location ?? '-' }}</td>
                            <td>Rp {{ number_format($kos->price_per_month, 0, ',', '.') }}</td>
                            <td>{{ $kos->total_rooms }}</td>
                            <td>{{ $kos->occupied_rooms }}</td>
                            <td>{{ $kos->active_tenants }}</td>
                            <td>{{ $kos->rating ? number_format($kos->rating, 1) : '-' }}</td>
                            <td>{{ $kos->created_at ? \Carbon\Carbon::parse($kos->created_at)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.kos.show', $kos->id) }}"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No kos found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $kosListings->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
