<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Subscription Details | PayPulse</title>

    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v=6">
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
        <h2>Subscription Details</h2>
        <p>View your Wi-Fi subscription and manage your connected device.</p>
    </section>

    @if (session('status'))
        <div class="success-message">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="error-message">
            <strong>Please correct the following:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="subscription-card">

        <h3>
            {{ $subscription->wifiPackage?->name ?? 'Wi-Fi Package' }}
        </h3>

        <p>
            <strong>Subscription ID:</strong>
            #{{ $subscription->id }}
        </p>

        <p>
            <strong>Status:</strong>
            {{ ucfirst($subscription->status) }}
        </p>

        <p>
            <strong>Connected Device:</strong>
            {{ $subscription->mac_address ?? 'Not assigned' }}
        </p>

        <p>
            <strong>Start Date:</strong>
            {{ $subscription->starts_at?->format('d M Y, H:i') ?? 'Not started' }}
        </p>

        <p>
            <strong>Expiry Date:</strong>
            {{ $subscription->expires_at?->format('d M Y, H:i') ?? 'Not available' }}
        </p>

    </section>

    <section class="device-change-section">

        <h2 class="section-title">Change Connected Device</h2>

        <p class="section-description">
            If you want to use another device, submit its Wi-Fi MAC address below.
        </p>

        <form
            method="POST"
            action="{{ route('customer.subscriptions.device-change', $subscription->id) }}"
            class="device-change-form"
        >
            @csrf

            <label for="mac_address">New Device MAC Address</label>

            <input
                type="text"
                id="mac_address"
                name="mac_address"
                value="{{ old('mac_address') }}"
                placeholder="Example: AA:BB:CC:DD:EE:FF"
                maxlength="17"
                required
            >

            @error('mac_address')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <label for="reason">Reason for changing device (optional)</label>

            <textarea
                id="reason"
                name="reason"
                rows="3"
                maxlength="500"
                placeholder="Why are you changing your device?"
            >{{ old('reason') }}</textarea>

            @error('reason')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <button type="submit" class="change-device-button">
                Change Device
            </button>

        </form>

    </section>

    <section class="device-history-section">

        <h2 class="section-title">Device Change History</h2>

        @forelse ($subscription->deviceChanges->sortByDesc('requested_at') as $change)

            <article class="history-card">

                <p>
                    <strong>Previous Device:</strong>
                    {{ $change->old_mac_address }}
                </p>

                <p>
                    <strong>New Device:</strong>
                    {{ $change->new_mac_address }}
                </p>

                <p>
                    <strong>Status:</strong>
                    {{ ucfirst(str_replace('_', ' ', $change->status)) }}
                </p>

                <p>
                    <strong>Reason:</strong>
                    {{ $change->reason ?: 'Not provided' }}
                </p>

                <p>
                    <strong>Requested:</strong>
                    {{ $change->requested_at?->format('d M Y, H:i') ?? 'Not available' }}
                </p>

                @if ($change->failure_reason)
                    <p class="form-error">
                        <strong>Cleanup information:</strong>
                        {{ $change->failure_reason }}
                    </p>
                @endif

            </article>

        @empty

            <div class="empty-state">
                <p>You have not made any device changes yet.</p>
            </div>

        @endforelse

    </section>

    <a href="{{ route('customer.subscriptions.index') }}" class="back-link">
        Back to My Subscriptions
    </a>

</main>

</body>
</html>
