<div class="sidebar">

    <div class="sidebar-header">
        <h4>
            <i class="bi bi-buildings-fill"></i>
            Ngekos Admin
        </h4>

        <small>Smart Management</small>
    </div>

    <a href="{{ route('admin.dashboard') }}"
       class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>

    <a href="{{ route('admin.users.index') }}"
       class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
        <i class="bi bi-people"></i>
        <span>Users</span>
    </a>

    <a href="{{ route('admin.owners.index') }}"
       class="{{ request()->routeIs('admin.owners.index', 'admin.owners.show', 'admin.owners.facilities.*') ? 'active' : '' }}">
        <i class="bi bi-person-badge"></i>
        <span>Owners</span>
    </a>

    <a href="{{ route('admin.owners.verifications.index') }}"
       class="{{ request()->routeIs('admin.owners.verifications.*') ? 'active' : '' }}">
        <i class="bi bi-shield-check"></i>
        <span>Verifikasi Owner</span>
    </a>

    <a href="{{ route('admin.merchants.index') }}"
       class="{{ request()->routeIs('admin.merchants.*') ? 'active' : '' }}">
        <i class="bi bi-shop"></i>
        <span>Merchants</span>
    </a>

    <a href="{{ route('admin.merchant-complaints.index') }}"
       class="{{ request()->routeIs('admin.merchant-complaints.*') ? 'active' : '' }}">
        <i class="bi bi-exclamation-octagon"></i>
        <span>Pengaduan Merchant</span>
    </a>

    <a href="{{ route('admin.kos.index') }}"
       class="{{ request()->routeIs('admin.kos.*') ? 'active' : '' }}">
        <i class="bi bi-building"></i>
        <span>Kos</span>
    </a>

    <a href="{{ route('admin.payments.index') }}"
       class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
        <i class="bi bi-cash-stack"></i>
        <span>Payments</span>
    </a>

    <a href="{{ route('admin.notifications.index') }}"
       class="{{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
        <i class="bi bi-bell"></i>
        <span>Notifications</span>
    </a>

</div>
