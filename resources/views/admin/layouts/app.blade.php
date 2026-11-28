<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'PayPulse Administration')</title>

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=14">
</head>
<body>

<div class="admin-layout">

    <aside class="admin-sidebar">

        <div class="sidebar-brand">
            <h2>PayPulse</h2>
            <span>Administration</span>
        </div>

        <nav class="sidebar-nav">

            <a href="{{ route('admin.dashboard') }}"
               class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                Dashboard
            </a>

            <a href="{{ route('admin.customers.index') }}"
               class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                Customers
            </a>

            <a href="{{ route('admin.wifi-packages.index') }}"
               class="{{ request()->routeIs('admin.wifi-packages.*') ? 'active' : '' }}">
                Wi-Fi Packages
            </a>

            <a href="{{ route('admin.payments.index') }}"
            class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
            Payments
        </a>

        <a href="{{ route('admin.subscriptions.index') }}"
        class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
        Subscriptions
    </a>

    <a href="{{ route('admin.routers.index') }}"
    class="{{ request()->routeIs('admin.routers.*') ? 'active' : '' }}">
    MikroTik
</a>

        </nav>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="logout-button">
                Logout
            </button>
        </form>

    </aside>

    <main class="admin-main">

        @yield('content')

    </main>

</div>

</body>
</html>
