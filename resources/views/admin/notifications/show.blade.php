@extends('admin.layouts.app')

@section('title', 'Notification Detail')

@section('content')

@php
    $isRead = ! is_null($notification->read_at);
    $statusBadge = $isRead ? 'success' : 'warning';
    $statusLabel = $isRead ? 'Read' : 'Unread';
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Notification Detail</h2>
    <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Notification Information</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <th class="table-light" style="width: 220px;">ID</th>
                        <td>{{ $notification->id }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Title</th>
                        <td>{{ $notification->title }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Status</th>
                        <td>
                            <span class="badge text-bg-{{ $statusBadge }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th class="table-light">Created At</th>
                        <td>{{ $notification->created_at ? \Carbon\Carbon::parse($notification->created_at)->format('d M Y H:i') : '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Read At</th>
                        <td>{{ $notification->read_at ? \Carbon\Carbon::parse($notification->read_at)->format('d M Y H:i') : '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>User Information</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <tbody>
                    <tr>
                        <th class="table-light" style="width: 220px;">Display Name</th>
                        <td>{{ $notification->display_name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Email</th>
                        <td>{{ $notification->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="table-light">Phone</th>
                        <td>{{ $notification->phone ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <strong>Notification Message</strong>
    </div>
    <div class="card-body">
        <p class="mb-0">{{ $notification->message }}</p>
    </div>
</div>

@endsection
