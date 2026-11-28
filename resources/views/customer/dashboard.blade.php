<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard | PayPulse</title>

    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v=4">
</head>

<body>

<header class="customer-header">
    <h1>PayPulse</h1>

    <form method="POST" action="{{ route('customer.logout') }}">
        @csrf
        <button type="submit" class="logout-button">Logout</button>
    </form>
</header>

<main class="customer-dashboard">

    <section class="welcome-section">
        <h2>Welcome, {{ $customer->name ?: 'Customer' }}!</h2>

        <p>Manage your Wi-Fi subscriptions from your dashboard.</p>
        <p>Phone: {{ $customer->phone }}</p>

        <a href="{{ route('customer.subscriptions.index') }}" class="home-link">
    View My Subscriptions
</a>
    </section>

    <section class="subscriptions-section">

        <h2 class="section-title">My Subscriptions</h2>

        @forelse ($subscriptions as $subscription)

            <article class="subscription-card">

                <h3>
                    {{ $subscription->wifiPackage?->name ?? 'Wi-Fi Package' }}
                </h3>

                <p>
                    <strong>Status:</strong>
                    {{ ucfirst($subscription->status) }}
                </p>

                <p>
                    <strong>Started:</strong>
                    {{ $subscription->starts_at?->format('d M Y, H:i') ?? 'Not started' }}
                </p>

                <p>
                    <strong>Expires:</strong>
                    {{ $subscription->expires_at?->format('d M Y, H:i') ?? 'Not available' }}
                </p>

            </article>

        @empty

            <div class="empty-state">
                <h3>No subscriptions yet</h3>

                <p>You have not purchased a Wi-Fi package yet.</p>

                <a href="{{ route('home') }}" class="home-link">
                    Browse Wi-Fi Packages
                </a>
            </div>

        @endforelse

    </section>

</main>

</body>
</html>

