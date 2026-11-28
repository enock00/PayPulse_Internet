@extends('admin.layouts.app')

@section('title', 'Customers | PayPulse')

@section('content')

    <header class="admin-topbar">

        <div class="page-heading">
            <h1>Customers</h1>
            <p>Manage registered PayPulse customers.</p>
        </div>

        <div class="admin-profile">
            Administrator
        </div>

    </header>

    <section class="payments-section">

        <div class="section-header">
            <div>
                <h2>Customer Directory</h2>
                <p>View and search registered Wi-Fi customers</p>
            </div>

            <span class="section-count">
                {{ $customers->total() }} Customers
            </span>
        </div>

        <!-- Customer Search -->
        <form method="GET"
              action="{{ route('admin.customers.index') }}"
              class="customer-search-form">

            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="Search by name, phone or email..."
            >

            <button type="submit">Search</button>

            @if ($search)
                <a href="{{ route('admin.customers.index') }}">
                    Clear
                </a>
            @endif

        </form>

        <!-- Customer Table -->
        <div class="table-container">

            <table class="payments-table">

                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone Number</th>
                        <th>Email</th>
                        <th>Payments</th>
                        <th>Subscriptions</th>
                        <th>Last Activity</th>
                        <th>Registered</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($customers as $customer)

                        <tr>

                            <td>
                                <div class="customer-info">

                                    <div class="customer-avatar">
                                        {{ strtoupper(substr($customer->name ?? 'U', 0, 1)) }}
                                    </div>

                                    <div>
                                        <strong>
                                            <a href="{{ route('admin.customers.show', $customer) }}"
                                               class="customer-name-link">
                                                {{ $customer->name ?? 'Unnamed Customer' }}
                                            </a>
                                        </strong>

                                        <small>
                                            Customer #{{ $customer->id }}
                                        </small>
                                    </div>

                                </div>
                            </td>

                            <td>{{ $customer->phone }}</td>

                            <td>{{ $customer->email ?? 'Not provided' }}</td>

                            <td>{{ $customer->payments_count }}</td>

                            <td>{{ $customer->subscriptions_count }}</td>

                            <td>
                                {{ $customer->last_seen_at?->format('d M Y, H:i') ?? 'Never' }}
                            </td>

                            <td>
                                {{ $customer->created_at?->format('d M Y') }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty-table">
                                No customers found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <!-- Pagination -->
        <div class="customer-pagination">
            {{ $customers->links() }}
        </div>

    </section>

@endsection
