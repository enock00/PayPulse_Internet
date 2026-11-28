@extends('admin.layouts.app')

@section('title', 'Payments | PayPulse')

@section('content')

    <header class="admin-topbar">

        <div class="page-heading">
            <h1>Payments</h1>
            <p>Monitor customer payments and Wi-Fi activation transactions.</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>

    </header>

    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Payment Directory</h2>
                <p>Search and review all customer transactions.</p>
            </div>

            <span class="section-count">
                {{ $payments->total() }} Payments
            </span>
        </div>

        <!-- Search and Filters -->
        <form method="GET"
              action="{{ route('admin.payments.index') }}"
              class="customer-search-form">

            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Search reference, receipt, customer or phone..."
            >

            <select name="status">
                <option value="">All Payment Statuses</option>
                <option value="pending" @selected($status === 'pending')>
                    Pending
                </option>
                <option value="paid" @selected($status === 'paid')>
                    Paid
                </option>
                <option value="failed" @selected($status === 'failed')>
                    Failed
                </option>
            </select>

            <select name="activation_status">
                <option value="">All Activation Statuses</option>
                <option value="pending" @selected($activationStatus === 'pending')>
                    Pending
                </option>
                <option value="processing" @selected($activationStatus === 'processing')>
                    Processing
                </option>
                <option value="active" @selected($activationStatus === 'active')>
                    Active
                </option>
                <option value="failed" @selected($activationStatus === 'failed')>
                    Failed
                </option>
            </select>

            <button type="submit">Apply Filters</button>

            @if ($search || $status || $activationStatus)
                <a href="{{ route('admin.payments.index') }}">
                    Clear
                </a>
            @endif

        </form>

        <!-- Payments Table -->
        <div class="table-container">

            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Payment Reference</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Activation</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($payments as $payment)

                        <tr>

                            <td>
                                <strong>{{ $payment->reference }}</strong>

                                <small>
                                    {{ $payment->mpesa_receipt_number ?? 'No M-Pesa receipt yet' }}
                                </small>
                            </td>

                            <td>
                                <div class="customer-info">

                                    <div class="customer-avatar">
                                        {{ strtoupper(substr($payment->customer->name ?? 'U', 0, 1)) }}
                                    </div>

                                    <div>
                                        <strong>
                                            {{ $payment->customer->name ?? 'Unknown Customer' }}
                                        </strong>

                                        <small>
                                            {{ $payment->phone_number }}
                                        </small>
                                    </div>

                                </div>
                            </td>

                            <td>
                                {{ $payment->package_name }}
                            </td>

                            <td>
                                <strong>
                                    {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                                </strong>
                            </td>

                            <td>
                                <span class="status-badge status-{{ $payment->status }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>

                            <td>
                                <span class="status-badge status-{{ $payment->activation_status }}">
                                    {{ ucfirst($payment->activation_status) }}
                                </span>
                            </td>

                            <td>
                                {{ $payment->created_at?->format('d M Y, H:i') }}
                            </td>

                            <td>
                                <a href="{{ route('admin.payments.show', $payment) }}"
                                   class="customer-name-link">
                                    View Details
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="empty-table">
                                No payments found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <!-- Pagination -->
        <div class="customer-pagination">
            {{ $payments->links() }}
        </div>

    </section>

@endsection