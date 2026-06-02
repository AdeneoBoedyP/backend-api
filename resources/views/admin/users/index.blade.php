@extends('admin.layouts.app')

@section('title', 'Users Management')

@section('content')

<!-- Header Section -->
<div class="mb-4">
    <h2 class="mb-1 fw-bold text-slate-800">Users Management</h2>
    <p class="text-muted mb-0">Manage registered application users</p>
</div>

<!-- Total Users Summary Card -->
<div class="row mb-4">
    <div class="col-12 col-md-4">
        <div class="user-summary-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted fw-semibold mb-1" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Total Users
                    </div>
                    <div class="h3 fw-bold mb-0" style="color: #2563eb;">
                        {{ number_format($users->total()) }}
                    </div>
                </div>
                <div class="user-summary-icon-wrapper">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="card filter-card mb-4">
    <div class="card-body p-3.5">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-center">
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
                        placeholder="Search by display name or email"
                    >
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-search flex-grow-1">
                    <i class="bi bi-search me-1.5"></i>Search
                </button>
                @if ($search)
                    <a href="{{ route('admin.users.index') }}" class="btn btn-reset">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Table Container -->
<div class="dashboard-table-card mb-4">
    <div class="dashboard-table-header">
        <div>
            <h5><i class="bi bi-people-fill me-2 text-primary"></i>Users List</h5>
            <small>Overview of all registered platform users</small>
        </div>
    </div>
    <div class="dashboard-table-body">
        <div class="table-responsive">
            <table class="table modern-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Avatar</th>
                        <th>Display Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Joined</th>
                        <th class="text-center" style="width: 120px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $firstChar = strtoupper(mb_substr($user->display_name ?? 'U', 0, 1));
                            if (empty(trim($firstChar))) {
                                $firstChar = 'U';
                            }
                            
                            $roleClasses = [
                                'user' => 'badge-role-user',
                                'owner' => 'badge-role-owner',
                                'merchant' => 'badge-role-merchant',
                                'admin' => 'badge-role-admin',
                            ];
                            $roleClass = $roleClasses[strtolower($user->role)] ?? 'badge-role-user';
                        @endphp
                        <tr>
                            <td>
                                <div class="avatar-circle">
                                    {{ $firstChar }}
                                </div>
                            </td>
                            <td class="fw-semibold text-slate-700">{{ $user->display_name ?? '-' }}</td>
                            <td class="text-muted">{{ $user->email }}</td>
                            <td>
                                <span class="badge {{ $roleClass }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td>{{ $user->phone ?? '-' }}</td>
                            <td class="text-muted">{{ optional($user->created_at)->format('d M Y H:i') ?? '-' }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ route('admin.users.show', $user->id) }}"
                                    class="btn-action-view"
                                >
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="bi bi-people"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1" style="color: #475569;">No users found</h5>
                                    <p class="text-muted mb-0" style="font-size: 0.9rem;">We couldn't find any users matching your query.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Section -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-4">
            <div class="text-muted" style="font-size: 0.9rem;">
                Showing {{ $users->firstItem() ?? 0 }} to {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} users
            </div>
            <div>
                {{ $users->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

@endsection
