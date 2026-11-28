
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PayPulse | WiFi Access</title>

    <link rel="stylesheet"
          href="{{ asset('css/customer.css') }}?v=3">
</head>

<body>

    <header>
        <div class="brand">Pay<span>Pulse</span></div>
    </header>

    <section class="hero">
        <h1>Fast, Reliable WiFi Access</h1>
        <p>Choose your preferred internet package and stay connected.</p>
    </section>

    <main class="container">

        <h2 class="section-title">Choose Your WiFi Package</h2>

        <form method="POST" action="{{ route('customer.checkout') }}">

    @csrf

    <input
        type="hidden"
        name="checkout_token"
        value="{{ $checkoutToken }}"
    >

    <div class="packages">

                @forelse ($packages as $package)

                    <label class="package">

                        <input
                            type="radio"
                            name="wifi_package_id"
                            value="{{ $package->id }}"
                            {{ old('wifi_package_id') == $package->id ? 'checked' : '' }}
                            required
                        >

                        <h3>{{ $package->name }}</h3>

                        <div class="price">
                            KES {{ number_format((float) $package->price, 2) }}
                        </div>

                        <p class="duration">

                            @if ($package->duration_minutes % 10080 === 0)
                                {{ intdiv($package->duration_minutes, 10080) }}
                                week(s)

                            @elseif ($package->duration_minutes % 1440 === 0)
                                {{ intdiv($package->duration_minutes, 1440) }}
                                day(s)

                            @elseif ($package->duration_minutes % 60 === 0)
                                {{ intdiv($package->duration_minutes, 60) }}
                                hour(s)

                            @else
                                {{ $package->duration_minutes }} minutes
                            @endif

                            of internet access

                        </p>

                        @if ($package->speed_mbps)
                            <p class="duration">
                                Speed: {{ $package->speed_mbps }} Mbps
                            </p>
                        @endif

                        @if ($package->description)
                            <p class="duration">
                                {{ $package->description }}
                            </p>
                        @endif

                    </label>

                @empty

                    <p>No WiFi packages are currently available.</p>

                @endforelse

            </div>

            @error('wifi_package_id')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <div class="phone-section">

                <h2>Enter Your Phone Number</h2>

                <p>
                    Use the phone number you intend to use for M-Pesa payment.
                </p>

                <input
                    type="tel"
                    name="phone"
                    class="phone-input"
                    placeholder="e.g. 0712345678"
                    value="{{ old('phone') }}"
                    autocomplete="tel"
                    required
                >

                @error('phone')
                    <p class="form-error">{{ $message }}</p>
                @enderror

                <button type="submit" class="buy-button">
                    Continue
                </button>

            </div>

        </form>

        <div class="notice">

            <strong>How it works</strong>

            <p>1. Select your preferred WiFi package.</p>
            <p>2. Enter your M-Pesa phone number.</p>
            <p>3. Review your selection.</p>
            <p>4. Complete payment when payment integration is available.</p>

        </div>

    </main>

    <footer>
        &copy; {{ date('Y') }} PayPulse. Stay Connected.
    </footer>

</body>
</html>
