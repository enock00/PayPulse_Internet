@extends('admin.layouts.app')

@section('title', 'Subscriptions | PayPulse')

@section('content')

    <header class="admin-topbar">
        <div class="page-heading">
            <h1>Subscriptions</h1>
            <p>Monitor customer Wi-Fi subscriptions and service expiry.</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>
    </header>

    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Subscription Directory</h2>
                <p>Search and review customer subscriptions.</p>
            </div>

            <span class="section-count">
                {{ $subscriptions->total() }} Subscriptions
            </span>
        </div>

        {{-- Search and Filters --}}
        <form method="GET"
              action="{{ route('admin.subscriptions.index') }}"
              class="customer-search-form">

            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Search customer, phone, MAC or subscription ID..."
            >

            <select name="status">
                <option value="">All Subscription Statuses</option>

                <option value="active" @selected($status === 'active')>
                    Active
                </option>

                <option value="pending_activation" @selected($status === 'pending_activation')>
                    Pending Activation
                </option>
            </select>

            <button type="submit">Apply Filters</button>

            @if ($search || $status)
                <a href="{{ route('admin.subscriptions.index') }}">
                    Clear
                </a>
            @endif

        </form>

        {{-- Subscription Table --}}
        <div class="table-container">

            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Subscription</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Device MAC</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>Expiry Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($subscriptions as $subscription)

                        @php
                            $isExpired = $subscription->expires_at
                                && $subscription->expires_at->isPast();
                        @endphp

                        <tr>

                            <td>
                                <strong>
                                    #{{ $subscription->id }}
                                </strong>
                            </td>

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
                                            {{ $subscription->customer?->phone ?? 'No phone number' }}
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
                                @if ($isExpired)
                                    <span class="status-badge status-failed">
                                        Expired
                                    </span>
                                @else
                                    <span class="status-badge status-{{ $subscription->status === 'active' ? 'active' : 'pending' }}">
                                        {{ ucfirst(str_replace('_', ' ', $subscription->status)) }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $subscription->starts_at?->format('d M Y, H:i') ?? 'Not started' }}
                            </td>

                            <td>
                                {{ $subscription->expires_at?->format('d M Y, H:i') ?? 'Not set' }}
                            </td>

                            <td>
                                <a href="{{ route('admin.subscriptions.show', $subscription) }}"
                                   class="customer-name-link">
                                    View Details
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="empty-table">
                                No subscriptions found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        <div class="customer-pagination">
            {{ $subscriptions->links() }}
        </div>

    </section>

@endsection