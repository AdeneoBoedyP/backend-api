@extends('admin.layouts.app')

@section('title', 'Notifications')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Notifications</h2>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6>Total Notifications</h6>
                <h2>{{ number_format($statistics['totalNotifications']) }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6>Total Read</h6>
                <h2>{{ number_format($statistics['totalRead']) }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h6>Total Unread</h6>
                <h2>{{ number_format($statistics['totalUnread']) }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.notifications.index') }}" class="row g-2 mb-3">
            <div class="col-md-5">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Search by title, user name, or email"
                >
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-success">Search</button>
            </div>
            @if ($search)
                <div class="col-md-auto">
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User Name</th>
                        <th>Email</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notification)
                        @php
                            $isRead = ! is_null($notification->read_at);
                            $statusBadge = $isRead ? 'success' : 'warning';
                            $statusLabel = $isRead ? 'Read' : 'Unread';
                        @endphp
                        <tr>
                            <td>{{ $notification->id }}</td>
                            <td>{{ $notification->display_name ?? '-' }}</td>
                            <td>{{ $notification->email ?? '-' }}</td>
                            <td>{{ $notification->title }}</td>
                            <td>
                                <span class="badge text-bg-{{ $statusBadge }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td>{{ $notification->created_at ? \Carbon\Carbon::parse($notification->created_at)->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.notifications.show', $notification->id) }}"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No notifications found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@endsection
