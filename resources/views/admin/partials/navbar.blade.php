<nav class="admin-navbar">

    <div class="navbar-left">

        <h4 class="welcome-title">
            Welcome back, {{ auth()->user()->display_name }} 👋
        </h4>

        <p class="welcome-subtitle">
            Here's what's happening today.
        </p>

    </div>

    <div class="navbar-right">

        <button type="button" class="notification-btn">
            <i class="bi bi-bell"></i>
        </button>

        <div class="user-profile">

            <div class="user-avatar">
                {{ strtoupper(substr(auth()->user()->display_name,0,1)) }}
            </div>

            <div class="user-info">

                <div class="user-name">
                    {{ auth()->user()->display_name }}
                </div>

                <div class="user-role">
                    Administrator
                </div>

            </div>

        </div>

        <form method="POST"
              action="{{ route('admin.logout') }}">
            @csrf

            <button
                type="submit"
                class="logout-btn">

                <i class="bi bi-box-arrow-right"></i>

            </button>

        </form>

    </div>

</nav>