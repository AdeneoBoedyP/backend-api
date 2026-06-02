@extends('admin.layouts.app')

@section('title', 'User Detail')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">User Detail</h2>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-3">
                @if ($user->photo_url)
                    <img
                        src="{{ $user->photo_url }}"
                        alt="{{ $user->display_name }}"
                        class="img-fluid rounded border"
                    >
                @else
                    <div class="border rounded bg-light text-muted d-flex align-items-center justify-content-center" style="aspect-ratio: 1 / 1;">
                        No Photo
                    </div>
                @endif
            </div>

            <div class="col-md-9">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <tbody>
                            <tr>
                                <th class="table-light" style="width: 220px;">Display Name</th>
                                <td>{{ $user->display_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Email</th>
                                <td>{{ $user->email }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Phone</th>
                                <td>{{ $user->phone ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Address</th>
                                <td>{{ $user->address ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Role</th>
                                <td>
                                    <span class="badge text-bg-success">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="table-light">Created At</th>
                                <td>{{ optional($user->created_at)->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Updated At</th>
                                <td>{{ optional($user->updated_at)->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
