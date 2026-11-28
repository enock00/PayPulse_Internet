@extends('admin.layouts.app')

@section('title', 'Dashboard | PayPulse')

@section('content')

    {{-- Dashboard Header --}}
    <header class="admin-topbar">
        <div class="page-heading">
            <h1>Dashboard</h1>
            <p>Welcome back, {{ $admin->name }}</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>
    </header>

    {{-- Statistics Cards --}}
    <section class="stats-grid">

        {{-- Customers --}}
        <div class="stat-card customers-card">
            <div class="stat-card-top">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
                <span class="stat-category">CUSTOMERS</span>
            </div>

            <p class="stat-label">Total Customers</p>
            <h2>{{ \App\Models\Customer::count() }}</h2>
            <p class="stat-description">Registered Wi-Fi customers</p>
        </div>

        {{-- Packages --}}
        <div class="stat-card packages-card">
            <div class="stat-card-top">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M3 10h18M9 4v6"/>
                        <path d="M7 15h3M7 18h6"/>
                    </svg>
                </div>
                <span class="stat-category">PACKAGES</span>
            </div>

            <p class="stat-label">Wi-Fi Packages</p>
            <h2>{{ \App\Models\WifiPackage::count() }}</h2>
            <p class="stat-description">Available internet packages</p>
        </div>

        {{-- Payments --}}
        <div class="stat-card payments-card">
            <div class="stat-card-top">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <path d="M2 10h20M6 15h4"/>
                    </svg>
                </div>
                <span class="stat-category">PAYMENTS</span>
            </div>

            <p class="stat-label">Total Payments</p>
            <h2>{{ \App\Models\Payment::count() }}</h2>
            <p class="stat-description">Recorded payment transactions</p>
        </div>

        {{-- Subscriptions --}}
        <div class="stat-card subscriptions-card">
            <div class="stat-card-top">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v4M12 18v4"/>
                        <path d="M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83"/>
                        <path d="M2 12h4M18 12h4"/>
                        <path d="M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
                        <circle cx="12" cy="12" r="4"/>
                    </svg>
                </div>
                <span class="stat-category">SUBSCRIPTIONS</span>
            </div>

            <p class="stat-label">Total Subscriptions</p>
            <h2>{{ \App\Models\Subscription::count() }}</h2>
            <p class="stat-description">Created Wi-Fi subscriptions</p>
        </div>

    </section>

    {{-- Payment Performance Statistics --}}
    <section class="stats-grid payment-summary-grid">

        {{-- Total Revenue --}}
        <div class="stat-card payments-card">
            <div class="stat-card-top">
                <span class="stat-category">REVENUE</span>
            </div>

            <p class="stat-label">Total Revenue</p>
            <h2>KES {{ number_format((float) $totalRevenue, 2) }}</h2>
            <p class="stat-description">From confirmed payments</p>
        </div>

        {{-- Successful Payments --}}
        <div class="stat-card customers-card">
            <div class="stat-card-top">
                <span class="stat-category">SUCCESSFUL</span>
            </div>

            <p class="stat-label">Successful Payments</p>
            <h2>{{ number_format($successfulPayments) }}</h2>
            <p class="stat-description">Confirmed transactions</p>
        </div>

        {{-- Pending Payments --}}
        <div class="stat-card packages-card">
            <div class="stat-card-top">
                <span class="stat-category">PENDING</span>
            </div>

            <p class="stat-label">Pending Payments</p>
            <h2>{{ number_format($pendingPayments) }}</h2>
            <p class="stat-description">Awaiting payment confirmation</p>
        </div>

        {{-- Failed Payments --}}
        <div class="stat-card subscriptions-card">
            <div class="stat-card-top">
                <span class="stat-category">FAILED</span>
            </div>

            <p class="stat-label">Failed Payments</p>
            <h2>{{ number_format($failedPayments) }}</h2>
            <p class="stat-description">Unsuccessful transactions</p>
        </div>

        {{-- Outstanding Activations --}}
        <div class="stat-card payments-card">
            <div class="stat-card-top">
                <span class="stat-category">ACTIVATION</span>
            </div>

            <p class="stat-label">Pending Activations</p>
            <h2>{{ number_format($activationOutstanding) }}</h2>
            <p class="stat-description">Paid but not yet activated</p>
        </div>

    </section>

    {{-- Recent Payments --}}
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Recent Payments</h2>
                <p>Latest payment transactions on PayPulse</p>
            </div>

            <span class="section-count">Latest 5 transactions</span>
        </div>

        <div class="table-container">
            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone Number</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($recentPayments as $payment)
                        <tr>
                            <td>
                                <div class="customer-info">
                                    <div class="customer-avatar">
                                        {{ strtoupper(substr($payment->customer?->name ?? 'U', 0, 1)) }}
                                    </div>

                                    <div>
                                        <strong>
                                            {{ $payment->customer?->name ?? 'Unknown Customer' }}
                                        </strong>
                                        <small>{{ $payment->reference }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>{{ $payment->phone_number }}</td>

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
                            <td colspan="6" class="empty-table">
                                No payment transactions have been recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

    </section>

    {{-- Recent Subscriptions --}}
    <section class="payments-section subscriptions-section">

        <div class="section-header">
            <div>
                <h2>Recent Subscriptions</h2>
                <p>Latest Wi-Fi customer subscriptions</p>
            </div>

            <span class="section-count">Latest 5 subscriptions</span>
        </div>

        <div class="table-container">
            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Wi-Fi Package</th>
                        <th>Device MAC</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>Expiry Date</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($recentSubscriptions as $subscription)
                        <tr>
                            <td>
                                <div class="customer-info">
                                    <div class="customer-avatar">
                                        {{ strtoupper(substr($subscription->customer?->name ?? 'U', 0, 1)) }}
                                    </div>

                                    <div>
                                        <strong>
                                            {{ $subscription->customer?->name ?? 'Unknown Customer' }}
                                        </strong>
                                        <small>
                                            Subscription #{{ $subscription->id }}
                                        </small>
                                    </div>
                                </div>
                            </td>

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
                            <td colspan="6" class="empty-table">
                                No subscriptions have been recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

    </section>

@endsection
