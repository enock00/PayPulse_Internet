@extends('admin.layouts.app')

@section('title', 'Payment Details | PayPulse')

@section('content')

    <header class="admin-topbar">

        <div class="page-heading">
            <h1>Payment Details</h1>
            <p>Transaction information and payment verification records.</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>

    </header>

    <a href="{{ route('admin.payments.index') }}" class="back-link">
        &larr; Back to Payments
    </a>

    <!-- Payment Overview -->
    <section class="payments-section customer-profile-section">

        <div class="customer-profile-header">

            <div class="customer-profile-avatar">
                K
            </div>

            <div>
                <h2>{{ $payment->reference }}</h2>
                <p>
                    Payment #{{ $payment->id }}
                    &bull;
                    {{ $payment->created_at?->format('d M Y, H:i') }}
                </p>
            </div>

        </div>

        <div class="customer-details-grid">

            <div>
                <span>Payment Amount</span>
                <strong>
                    {{ $payment->currency }}
                    {{ number_format((float) $payment->amount, 2) }}
                </strong>
            </div>

            <div>
                <span>Payment Status</span>
                <strong>
                    <span class="status-badge status-{{ $payment->status }}">
                        {{ ucfirst($payment->status) }}
                    </span>
                </strong>
            </div>

            <div>
                <span>Activation Status</span>
                <strong>
                    <span class="status-badge status-{{ $payment->activation_status }}">
                        {{ ucfirst($payment->activation_status) }}
                    </span>
                </strong>
            </div>

            <div>
                <span>Payment Method</span>
                <strong>{{ strtoupper($payment->payment_method) }}</strong>
            </div>

        </div>

    </section>

    <!-- Customer Information -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Customer Information</h2>
                <p>Customer associated with this transaction.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Customer Name</span>
                <strong>
                    {{ $payment->customer?->name ?? 'Unknown Customer' }}
                </strong>
            </div>

            <div>
                <span>Customer Phone</span>
                <strong>
                    {{ $payment->customer?->phone ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Email Address</span>
                <strong>
                    {{ $payment->customer?->email ?? 'Not provided' }}
                </strong>
            </div>

            <div>
                <span>Payment Phone Number</span>
                <strong>{{ $payment->phone_number }}</strong>
            </div>

        </div>

    </section>

    <!-- Package Information -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Purchased Package</h2>
                <p>Package details saved when the customer checked out.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Package Name</span>
                <strong>{{ $payment->package_name }}</strong>
            </div>

            <div>
                <span>Duration</span>
                <strong>
                    {{ number_format($payment->duration_minutes) }} minutes
                </strong>
            </div>

            <div>
                <span>Internet Speed</span>
                <strong>
                    {{ $payment->speed_mbps !== null
                        ? $payment->speed_mbps . ' Mbps'
                        : 'Not specified' }}
                </strong>
            </div>

            <div>
                <span>Data Limit</span>
                <strong>
                    {{ $payment->data_limit_mb !== null
                        ? number_format($payment->data_limit_mb) . ' MB'
                        : 'Unlimited / Not specified' }}
                </strong>
            </div>

        </div>

    </section>

    <!-- M-Pesa Information -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>M-Pesa Transaction Information</h2>
                <p>Payment provider references and verification response.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Payment Provider</span>
                <strong>{{ strtoupper($payment->provider) }}</strong>
            </div>

            <div>
                <span>M-Pesa Receipt Number</span>
                <strong>
                    {{ $payment->mpesa_receipt_number ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Merchant Request ID</span>
                <strong>
                    {{ $payment->merchant_request_id ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Checkout Request ID</span>
                <strong>
                    {{ $payment->checkout_request_id ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Result Code</span>
                <strong>
                    {{ $payment->result_code ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Result Description</span>
                <strong>
                    {{ $payment->result_description ?? 'Not available' }}
                </strong>
            </div>

        </div>

    </section>

    <!-- Payment Timeline -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Transaction Timeline</h2>
                <p>Important payment and activation timestamps.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Payment Created</span>
                <strong>
                    {{ $payment->created_at?->format('d M Y, H:i:s') ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Payment Confirmed</span>
                <strong>
                    {{ $payment->paid_at?->format('d M Y, H:i:s') ?? 'Not confirmed' }}
                </strong>
            </div>

            <div>
                <span>Activation Attempted</span>
                <strong>
                    {{ $payment->activation_attempted_at?->format('d M Y, H:i:s') ?? 'Not attempted' }}
                </strong>
            </div>

            <div>
                <span>Activation Completed</span>
                <strong>
                    {{ $payment->activated_at?->format('d M Y, H:i:s') ?? 'Not activated' }}
                </strong>
            </div>

            <div>
                <span>Subscription Expiry</span>
                <strong>
                    {{ $payment->expires_at?->format('d M Y, H:i:s') ?? 'Not set' }}
                </strong>
            </div>

        </div>

    </section>

    <!-- Associated Subscription -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Associated Subscription</h2>
                <p>Wi-Fi subscription created from this payment.</p>
            </div>
        </div>

        @if ($payment->subscription)

            <div class="customer-details-grid">

                <div>
                    <span>Subscription ID</span>
                    <strong>
                        #{{ $payment->subscription->id }}
                    </strong>
                </div>

                <div>
                    <span>Subscription Status</span>
                    <strong>
                        {{ ucfirst(str_replace(
                            '_',
                            ' ',
                            $payment->subscription->status
                        )) }}
                    </strong>
                </div>

                <div>
                    <span>Device MAC Address</span>
                    <strong>
                        {{ $payment->subscription->mac_address ?? 'Not assigned' }}
                    </strong>
                </div>

                <div>
                    <span>Subscription Start</span>
                    <strong>
                        {{ $payment->subscription->starts_at?->format('d M Y, H:i') ?? 'Not started' }}
                    </strong>
                </div>

                <div>
                    <span>Subscription Expiry</span>
                    <strong>
                        {{ $payment->subscription->expires_at?->format('d M Y, H:i') ?? 'Not set' }}
                    </strong>
                </div>

            </div>

        @else

            <p class="empty-table">
                No subscription has been created for this payment.
            </p>

        @endif

    </section>

@endsection