@extends('admin.layouts.app')

@section('title', 'Notification Center')

@section('content')

<!-- Header Section -->
<div class="mb-4">
    <h2 class="mb-1 fw-bold text-slate-800">Notification Center</h2>
    <p class="text-muted mb-0">Monitor application notifications and delivery status</p>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <!-- Total Notifications -->
    <div class="col-12 col-md-4">
        <div class="user-summary-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Notifications
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($statistics['totalNotifications']) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper" style="background: #eff6ff; color: #2563eb; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="bi bi-bell-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Read Notifications -->
    <div class="col-12 col-md-4">
        <div class="user-summary-card" style="background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%); border-color: #bbf7d0;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Read
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #166534;">
                        {{ number_format($statistics['totalRead']) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper" style="background: #e2fbe8; color: #166534; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="bi bi-bell-slash-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Unread Notifications -->
    <div class="col-12 col-md-4">
        <div class="user-summary-card" style="background: linear-gradient(135deg, #fff7ed 0%, #ffffff 100%); border-color: #fed7aa;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Unread
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #c2410c;">
                        {{ number_format($statistics['totalUnread']) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper" style="background: #fff3e0; color: #c2410c; width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                    <i class="bi bi-bell-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.notifications.index') }}" class="row g-3 align-items-center">
            <div class="col-12 col-md-8 col-lg-9">
                <div class="search-input-wrapper">
                    <span class="search-input-icon">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        class="form-control filter-search-input shadow-none w-100"
                        placeholder="Search by title, user name, or email"
                    >
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search)
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-reset">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Notification Feed -->
<div class="mb-4">
    @forelse ($notifications as $notification)
        @php
            $isRead = ! is_null($notification->read_at);
            
            $message = \Illuminate\Support\Facades\DB::table('app_notifications')
                ->where('id', $notification->id)
                ->value('message') ?? '';
        @endphp
        <div class="card dashboard-card p-4 border-0 mb-3" style="background: #ffffff; cursor: default;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span style="font-size: 1.2rem;">🔔</span>
                        <h5 class="fw-bold mb-0 text-slate-800" style="word-break: break-word;">{{ $notification->title }}</h5>
                    </div>
                    
                    <p class="text-slate-600 mb-3" style="font-size: 0.95rem; word-break: break-word;">
                        {{ \Illuminate\Support\Str::limit($message, 150) }}
                    </p>
                    
                    <div class="d-flex flex-wrap align-items-center gap-3 text-muted small" style="font-size: 0.85rem;">
                        <span><i class="bi bi-person me-1.5"></i>{{ $notification->display_name ?? '-' }}</span>
                        <span><i class="bi bi-envelope me-1.5"></i>{{ $notification->email ?? '-' }}</span>
                        <span><i class="bi bi-clock me-1.5"></i>{{ $notification->created_at ? \Carbon\Carbon::parse($notification->created_at)->format('d M Y H:i') : '-' }}</span>
                    </div>
                </div>
                
                <div class="d-flex flex-row flex-sm-column align-items-center align-items-sm-end justify-content-between gap-3 w-100 w-sm-auto text-end mt-2 mt-sm-0">
                    <div>
                        @if ($isRead)
                            <span class="badge badge-role-owner py-1.5 px-3">Read</span>
                        @else
                            <span class="badge badge-role-merchant py-1.5 px-3">Unread</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.notifications.show', $notification->id) }}" class="btn-action-view rounded-pill text-nowrap">
                        <i class="bi bi-eye"></i> View Detail
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="text-center py-5 bg-white rounded-4 shadow-sm mb-4" style="border: 1px solid #e2e8f0;">
            <div class="empty-state-icon mb-3 mx-auto" style="background-color: #f1f5f9;">
                <i class="bi bi-bell"></i>
            </div>
            <h5 class="fw-bold mb-1" style="color: #475569;">No notifications found.</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any notifications matching your query.</p>
        </div>
    @endforelse
</div>

<!-- Pagination Section -->
<div class="mt-3">
    {{ $notifications->links('pagination::bootstrap-5') }}
</div>

@endsection
