<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Subscriptions | PayPulse</title>

    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v=5">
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
        <h2>My Subscriptions</h2>

        <p>View and manage all your Wi-Fi subscriptions.</p>

        <p>Customer: {{ $customer->name ?: 'Customer' }}</p>
        <p>Phone: {{ $customer->phone }}</p>
    </section>

    <section class="subscriptions-section">

        <h2 class="section-title">Your Wi-Fi Packages</h2>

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
                    <strong>Device:</strong>
                    {{ $subscription->mac_address ?? 'Not assigned' }}
                </p>

                <p>
                    <strong>Started:</strong>
                    {{ $subscription->starts_at?->format('d M Y, H:i') ?? 'Not started' }}
                </p>

                <p>
                    <strong>Expires:</strong>
                    {{ $subscription->expires_at?->format('d M Y, H:i') ?? 'Not available' }}
                </p>

                <a
                    href="{{ route('customer.subscriptions.show', $subscription->id) }}"
                    class="subscription-link"
                >
                    Manage Subscription
                </a>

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

    <a href="{{ route('customer.dashboard') }}" class="back-link">
        Back to Dashboard
    </a>

</main>

</body>
</html>
