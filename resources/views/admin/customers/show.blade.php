@extends('admin.layouts.app')

@section('title', ($customer->name ?? 'Customer') . ' | PayPulse')

@section('content')

    <header class="admin-topbar">

        <div class="page-heading">
            <h1>Customer Profile</h1>
            <p>Customer information and account activity</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>

    </header>

    <a href="{{ route('admin.customers.index') }}" class="back-link">
        &larr; Back to Customers
    </a>

    <!-- Customer Information -->
    <section class="payments-section customer-profile-section">

        <div class="customer-profile-header">

            <div class="customer-profile-avatar">
                {{ strtoupper(substr($customer->name ?? 'U', 0, 1)) }}
            </div>

            <div>
                <h2>{{ $customer->name ?? 'Unnamed Customer' }}</h2>
                <p>Customer #{{ $customer->id }}</p>
            </div>

        </div>

        <div class="customer-details-grid">

            <div>
                <span>Phone Number</span>
                <strong>{{ $customer->phone }}</strong>
            </div>

            <div>
                <span>Email Address</span>
                <strong>{{ $customer->email ?? 'Not provided' }}</strong>
            </div>

            <div>
                <span>Last Activity</span>
                <strong>
                    {{ $customer->last_seen_at?->format('d M Y, H:i') ?? 'Never' }}
                </strong>
            </div>

            <div>
                <span>Registration Date</span>
                <strong>
                    {{ $customer->created_at?->format('d M Y') }}
                </strong>
            </div>

        </div>

    </section>

    <!-- Customer Statistics -->
    <section class="customer-profile-stats">

        <div class="stat-card customers-card">
            <p class="stat-label">Total Payments</p>
            <h2>{{ $customer->payments_count }}</h2>
        </div>

        <div class="stat-card subscriptions-card">
            <p class="stat-label">Total Subscriptions</p>
            <h2>{{ $customer->subscriptions_count }}</h2>
        </div>

    </section>

    <!-- Payment History -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Payment History</h2>
                <p>Latest customer transactions</p>
            </div>
        </div>

        <div class="table-container">

            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->reference }}</td>

                            <td class="payment-amount">
                                {{ $payment->currency }}
                                {{ number_format((float) $payment->amount, 2) }}
                            </td>

                            <td>{{ strtoupper($payment->payment_method) }}</td>

                            <td>
                                <span class="payment-status status-{{ strtolower($payment->status) }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>

                            <td>
                                {{ $payment->created_at?->format('d M Y, H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-table">
                                No payments recorded for this customer.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

    <!-- Subscription History -->
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Subscription History</h2>
                <p>Customer Wi-Fi subscriptions</p>
            </div>
        </div>

        <div class="table-container">

            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Package</th>
                        <th>MAC Address</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>Expiry Date</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($subscriptions as $subscription)
                        <tr>
                            <td>
                                {{ $subscription->wifiPackage?->name ?? 'Unknown Package' }}
                            </td>

                            <td>
                                {{ $subscription->mac_address ?? 'Not assigned' }}
                            </td>

                            <td>
                                <span class="payment-status status-{{ strtolower($subscription->status) }}">
                                    {{ ucfirst(str_replace('_', ' ', $subscription->status)) }}
                                </span>
                            </td>

                            <td>
                                {{ $subscription->starts_at?->format('d M Y, H:i') ?? 'Not started' }}
                            </td>

                            <td>
                                {{ $subscription->expires_at?->format('d M Y, H:i') ?? 'Not set' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-table">
                                No subscriptions recorded for this customer.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

@endsection
