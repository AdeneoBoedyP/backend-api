@extends('admin.layouts.app')

@section('title', 'Owners')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Owners</h2>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Display Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Total Properties</th>
                        <th>Total Rooms</th>
                        <th>Active Tenants</th>
                        <th>Created At</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($owners as $owner)
                        <tr>
                            <td>{{ $owner->display_name ?? '-' }}</td>
                            <td>{{ $owner->email }}</td>
                            <td>{{ $owner->phone ?? '-' }}</td>
                            <td>{{ $owner->total_properties }}</td>
                            <td>{{ $owner->total_rooms }}</td>
                            <td>{{ $owner->active_tenants }}</td>
                            <td>{{ $owner->created_at ? \Carbon\Carbon::parse($owner->created_at)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.owners.show', $owner->id) }}"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No owners found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $owners->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
