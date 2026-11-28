<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Wi-Fi Package | PayPulse Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=11">
</head>
<body>

<div class="admin-layout">

    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <h2>PayPulse</h2>
            <span>Administration</span>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <a href="{{ route('admin.customers.index') }}">Customers</a>
            <a href="{{ route('admin.wifi-packages.index') }}" class="active">Wi-Fi Packages</a>
            <a href="#">Payments</a>
            <a href="#">Subscriptions</a>
            <a href="#">MikroTik</a>
        </nav>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="logout-button">Logout</button>
        </form>
    </aside>

    <main class="admin-main">

        <header class="admin-topbar">
            <div class="page-heading">
                <h1>Edit Wi-Fi Package</h1>
                <p>Update the details of {{ $wifiPackage->name }}.</p>
            </div>

            <a href="{{ route('admin.wifi-packages.index') }}" class="clear-filter back-button">
                <span aria-hidden="true">&larr;</span>
                Back to Packages
            </a>
        </header>

        <section class="package-form-section">

            <div class="package-form-card">

                <div class="package-form-heading">
                    <h2>Package Information</h2>
                    <p>Modify the package details below.</p>
                </div>

                @if ($errors->any())
                    <div class="form-error-summary">
                        <strong>Please correct the following errors:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST"
                      action="{{ route('admin.wifi-packages.update', $wifiPackage) }}">

                    @csrf
                    @method('PUT')

                    <div class="package-form-grid">

                        <div class="form-group">
                            <label for="name">Package Name *</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $wifiPackage->name) }}"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="price">Price (KES) *</label>
                            <input
                                type="number"
                                id="price"
                                name="price"
                                value="{{ old('price', $wifiPackage->price) }}"
                                min="0"
                                step="0.01"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="duration_minutes">Duration (Minutes) *</label>
                            <input
                                type="number"
                                id="duration_minutes"
                                name="duration_minutes"
                                value="{{ old('duration_minutes', $wifiPackage->duration_minutes) }}"
                                min="1"
                                required
                            >
                            <small>1440 minutes equals 24 hours.</small>
                        </div>

                        <div class="form-group">
                            <label for="speed_mbps">Internet Speed (Mbps)</label>
                            <input
                                type="number"
                                id="speed_mbps"
                                name="speed_mbps"
                                value="{{ old('speed_mbps', $wifiPackage->speed_mbps) }}"
                                min="1"
                            >
                            <small>Leave blank if speed is not specified.</small>
                        </div>

                        <div class="form-group">
                            <label for="data_limit_mb">Data Limit (MB)</label>
                            <input
                                type="number"
                                id="data_limit_mb"
                                name="data_limit_mb"
                                value="{{ old('data_limit_mb', $wifiPackage->data_limit_mb) }}"
                                min="1"
                            >
                            <small>1024 MB equals 1 GB.</small>
                        </div>

                        <div class="form-group">
                            <label for="sort_order">Display Order</label>
                            <input
                                type="number"
                                id="sort_order"
                                name="sort_order"
                                value="{{ old('sort_order', $wifiPackage->sort_order) }}"
                                min="0"
                            >
                            <small>Lower numbers appear first.</small>
                        </div>

                        <div class="form-group full-width">
                            <label for="description">Package Description</label>
                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="Describe what customers receive with this package..."
                            >{{ old('description', $wifiPackage->description) }}</textarea>
                        </div>

                        <div class="form-group full-width">
                            <label class="package-active-label">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    {{ old('is_active', $wifiPackage->is_active) ? 'checked' : '' }}
                                >
                                Make this package available to customers
                            </label>
                        </div>

                    </div>

                    <div class="package-form-actions">

                        <a href="{{ route('admin.wifi-packages.index') }}"
                           class="cancel-button">
                            Cancel
                        </a>

                        <button type="submit" class="primary-button">
                            Save Changes
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>
</div>

</body>
</html>
