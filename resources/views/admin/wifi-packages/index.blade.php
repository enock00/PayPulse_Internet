@extends('admin.layouts.app')

@section('title', 'Wi-Fi Packages | PayPulse')

@section('content')

    <!-- Page Header -->
    <header class="admin-topbar">

        <div>
            <h1>Wi-Fi Packages</h1>
            <p>Manage internet packages offered to customers.</p>
        </div>

        <a href="{{ route('admin.wifi-packages.create') }}"
           class="primary-button">
            + Add Package
        </a>

    </header>

    <!-- Package Directory -->
    <section class="packages-section">

        <div class="section-header">
            <div>
                <h2>Package Directory</h2>
                <p>View and manage your internet packages.</p>
            </div>

            <span>{{ $packages->total() }} packages</span>
        </div>

        <!-- Search and Filters -->
        <form method="GET"
              action="{{ route('admin.wifi-packages.index') }}"
              class="customer-search-form package-filter-form">

            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search by package name or slug..."
            >

            <select name="status">
                <option value="">All packages</option>

                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>
                    Active
                </option>

                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>
                    Inactive
                </option>
            </select>

            <button type="submit" class="primary-button">
                Filter
            </button>

            <a href="{{ route('admin.wifi-packages.index') }}"
               class="clear-filter">
                Clear
            </a>

        </form>

        <!-- Packages Table -->
        <div class="table-container">

            <table class="payments-table packages-table">

                <thead>
                    <tr>
                        <th>Package</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Speed</th>
                        <th>Data Limit</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($packages as $package)

                        <tr>

                            <td>
                                <div class="customer-info">
                                    <div>
                                        <strong>{{ $package->name }}</strong>
                                        <small>{{ $package->slug }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                KES {{ number_format((float) $package->price, 2) }}
                            </td>

                            <td>
                                @if ($package->duration_minutes >= 1440)
                                    {{ number_format($package->duration_minutes / 1440, 1) }} days
                                @else
                                    {{ $package->duration_minutes }} minutes
                                @endif
                            </td>

                            <td>
                                {{ $package->speed_mbps
                                    ? $package->speed_mbps . ' Mbps'
                                    : 'Not specified' }}
                            </td>

                            <td>
                                {{ $package->data_limit_mb
                                    ? number_format($package->data_limit_mb / 1024, 2) . ' GB'
                                    : 'Unlimited' }}
                            </td>

                            <td>
                                <span class="payment-status {{ $package->is_active ? 'paid' : 'failed' }}">
                                    {{ $package->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('admin.wifi-packages.edit', $package) }}"
                                   class="customer-name-link">
                                    Edit
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="empty-table">
                                No Wi-Fi packages found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <!-- Pagination -->
        <div class="customer-pagination">
            {{ $packages->links() }}
        </div>

    </section>

@endsection
