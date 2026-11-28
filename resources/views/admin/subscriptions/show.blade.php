@extends('admin.layouts.app')

@section('title', 'Subscription Details | PayPulse')

@section('content')

    <header class="admin-topbar">

        <div class="page-heading">
            <h1>Subscription Details</h1>
            <p>Customer service and subscription information.</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>

    </header>

    <a href="{{ route('admin.subscriptions.index') }}" class="back-link">
        &larr; Back to Subscriptions
    </a>

    @php
        $isExpired = $subscription->expires_at
            && $subscription->expires_at->isPast();

        $displayStatus = $isExpired
            ? 'Expired'
            : ucfirst(str_replace('_', ' ', $subscription->status));
    @endphp

    {{-- Subscription Overview --}}
    <section class="payments-section customer-profile-section">

        <div class="customer-profile-header">

            <div class="customer-profile-avatar">
                W
            </div>

            <div>
                <h2>Subscription #{{ $subscription->id }}</h2>

                <p>
                    Created {{ $subscription->created_at?->format('d M Y, H:i') }}
                </p>
            </div>

        </div>

        <div class="customer-details-grid">

            <div>
                <span>Subscription Status</span>

                <strong>
                    <span class="status-badge status-{{ $isExpired ? 'failed' : ($subscription->status === 'active' ? 'active' : 'pending') }}">
                        {{ $displayStatus }}
                    </span>
                </strong>
            </div>

            <div>
                <span>Device MAC Address</span>
                <strong>{{ $subscription->mac_address ?? 'Not assigned' }}</strong>
            </div>

            <div>
                <span>Start Date</span>
                <strong>
                    {{ $subscription->starts_at?->format('d M Y, H:i:s') ?? 'Not started' }}
                </strong>
            </div>

            <div>
                <span>Expiry Date</span>
                <strong>
                    {{ $subscription->expires_at?->format('d M Y, H:i:s') ?? 'Not set' }}
                </strong>
            </div>

        </div>

    </section>

    {{-- Customer Information --}}
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Customer Information</h2>
                <p>Customer associated with this subscription.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Customer Name</span>
                <strong>
                    {{ $subscription->customer?->name ?? 'Unknown Customer' }}
                </strong>
            </div>

            <div>
                <span>Phone Number</span>
                <strong>
                    {{ $subscription->customer?->phone ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>Email Address</span>
                <strong>
                    {{ $subscription->customer?->email ?? 'Not provided' }}
                </strong>
            </div>

            <div>
                <span>Customer ID</span>
                <strong>
                    #{{ $subscription->customer_id }}
                </strong>
            </div>

        </div>

    </section>


    {{-- Router Assignment --}}
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Router Assignment</h2>
                <p>Choose which network router will manage this subscription.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Currently Assigned Router</span>

                <strong>
                    {{ $subscription->router?->name ?? 'No router assigned' }}
                </strong>
            </div>

            <div>
                <span>Router Host</span>

                <strong>
                    {{ $subscription->router?->host ?? 'Not available' }}
                </strong>
            </div>

            <div>
                <span>API Port</span>

                <strong>
                    {{ $subscription->router?->api_port ?? 'Not available' }}
                </strong>
            </div>

        </div>

        @if(session('success'))
            <div class="router-alert router-alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($subscription->status === 'pending_activation')

            <form
                method="POST"
                action="{{ route('admin.subscriptions.assign-router', $subscription) }}"
                class="router-assignment-form"
            >
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="router_id">Select Network Router</label>

                    <select
                        name="router_id"
                        id="router_id"
                        class="form-control"
                    >
                        <option value="">No router assigned</option>

                        @foreach($routers as $router)
                            <option
                                value="{{ $router->id }}"
                                @selected(old('router_id', $subscription->router_id) == $router->id)
                            >
                                {{ $router->name }} — {{ $router->host }}
                            </option>
                        @endforeach
                    </select>

                    @error('router_id')
                        <small class="error-message">{{ $message }}</small>
                    @enderror
                </div>

                <button type="submit" class="primary-button">
                    Save Router Assignment
                </button>

            </form>

            @if($routers->isEmpty())
                <p class="empty-table">
                    No enabled routers are available. Enable a router before assigning it.
                </p>
            @endif

        @else

            <p class="router-information-note">
                Router assignment cannot be changed after activation.
                An active subscription requires a coordinated router migration.
            </p>

        @endif

    </section>


    {{-- Package Information --}}
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Wi-Fi Package</h2>
                <p>Package associated with this subscription.</p>
            </div>
        </div>

        <div class="customer-details-grid">

            <div>
                <span>Package Name</span>
                <strong>
                    {{ $subscription->wifiPackage?->name ?? 'Unknown Package' }}
                </strong>
            </div>

            <div>
                <span>Package Price</span>
                <strong>
                    @if ($subscription->wifiPackage)
                        KES {{ number_format((float) $subscription->wifiPackage->price, 2) }}
                    @else
                        Not available
                    @endif
                </strong>
            </div>

            <div>
                <span>Package ID</span>
                <strong>#{{ $subscription->wifi_package_id }}</strong>
            </div>

        </div>

    </section>

    {{-- Payment Information --}}
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Associated Payment</h2>
                <p>Payment used to create this subscription.</p>
            </div>

            @if ($subscription->payment)
                <a href="{{ route('admin.payments.show', $subscription->payment) }}"
                   class="customer-name-link">
                    View Payment
                </a>
            @endif
        </div>

        @if ($subscription->payment)

            <div class="customer-details-grid">

                <div>
                    <span>Payment Reference</span>
                    <strong>{{ $subscription->payment->reference }}</strong>
                </div>

                <div>
                    <span>Amount Paid</span>
                    <strong>
                        {{ $subscription->payment->currency }}
                        {{ number_format((float) $subscription->payment->amount, 2) }}
                    </strong>
                </div>

                <div>
                    <span>Payment Status</span>
                    <strong>
                        <span class="status-badge status-{{ $subscription->payment->status }}">
                            {{ ucfirst($subscription->payment->status) }}
                        </span>
                    </strong>
                </div>

                <div>
                    <span>M-Pesa Receipt</span>
                    <strong>
                        {{ $subscription->payment->mpesa_receipt_number ?? 'Not available' }}
                    </strong>
                </div>

                <div>
                    <span>Payment Date</span>
                    <strong>
                        {{ $subscription->payment->paid_at?->format('d M Y, H:i') ?? 'Not confirmed' }}
                    </strong>
                </div>

            </div>

        @else

            <p class="empty-table">
                No associated payment record found.
            </p>

        @endif

    </section>

    {{-- Device Change History --}}
    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Device Change History</h2>
                <p>History of device changes requested for this subscription.</p>
            </div>

            <span class="section-count">
                {{ $subscription->deviceChanges->count() }} Changes
            </span>
        </div>

        <div class="table-container">

            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Old MAC Address</th>
                        <th>New MAC Address</th>
                        <th>Status</th>
                        <th>Reason</th>
                        <th>Requested</th>
                        <th>Completed</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($subscription->deviceChanges as $change)

                        <tr>

                            <td>{{ $change->old_mac_address }}</td>

                            <td>{{ $change->new_mac_address }}</td>

                            <td>
                                <span class="status-badge status-{{ $change->status === 'completed' ? 'active' : ($change->status === 'failed' || $change->status === 'cleanup_failed' ? 'failed' : 'pending') }}">
                                    {{ ucfirst(str_replace('_', ' ', $change->status)) }}
                                </span>
                            </td>

                            <td>
                                {{ $change->reason ?? 'Not provided' }}
                            </td>

                            <td>
                                {{ $change->requested_at?->format('d M Y, H:i') ?? 'Not available' }}
                            </td>

                            <td>
                                {{ $change->completed_at?->format('d M Y, H:i') ?? 'Not completed' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="empty-table">
                                No device changes have been recorded.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

@endsection