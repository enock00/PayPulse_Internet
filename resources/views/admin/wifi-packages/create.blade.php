@extends('admin.layouts.app')

@section('title', 'Add Wi-Fi Package | PayPulse')

@section('content')

    <!-- Page Header -->
    <header class="admin-topbar">

        <div class="page-heading">
            <h1>Add Wi-Fi Package</h1>
            <p>Create a new internet subscription package.</p>
        </div>

        <a href="{{ route('admin.wifi-packages.index') }}"
           class="clear-filter back-button">
            <span aria-hidden="true">&larr;</span>
            Back to Packages
        </a>

    </header>

    <!-- Package Form -->
    <section class="package-form-section">

        <div class="package-form-card">

            <div class="package-form-heading">
                <h2>Package Information</h2>
                <p>Enter the details of the internet package.</p>
            </div>

            <!-- Validation Errors -->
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

            <form method="POST" action="{{ route('admin.wifi-packages.store') }}">
                @csrf

                <div class="package-form-grid">

                    <div class="form-group">
                        <label for="name">Package Name *</label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="e.g. Daily Unlimited"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="price">Price (KES) *</label>

                        <input
                            type="number"
                            id="price"
                            name="price"
                            value="{{ old('price') }}"
                            min="0"
                            step="0.01"
                            placeholder="e.g. 50"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="duration_minutes">Duration (Minutes) *</label>

                        <input
                            type="number"
                            id="duration_minutes"
                            name="duration_minutes"
                            value="{{ old('duration_minutes') }}"
                            min="1"
                            placeholder="e.g. 1440"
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
                            value="{{ old('speed_mbps') }}"
                            min="1"
                            placeholder="e.g. 10"
                        >

                        <small>Leave blank if speed is not specified.</small>
                    </div>

                    <div class="form-group">
                        <label for="data_limit_mb">Data Limit (MB)</label>

                        <input
                            type="number"
                            id="data_limit_mb"
                            name="data_limit_mb"
                            value="{{ old('data_limit_mb') }}"
                            min="1"
                            placeholder="Leave blank for unlimited"
                        >

                        <small>1024 MB equals 1 GB.</small>
                    </div>

                    <div class="form-group">
                        <label for="sort_order">Display Order</label>

                        <input
                            type="number"
                            id="sort_order"
                            name="sort_order"
                            value="{{ old('sort_order', 0) }}"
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
                        >{{ old('description') }}</textarea>
                    </div>

                    <div class="form-group full-width">
                        <label class="package-active-label">

                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                {{ old('is_active', '1') ? 'checked' : '' }}
                            >

                            Make this package available to customers

                        </label>
                    </div>

                </div>

                <!-- Form Actions -->
                <div class="package-form-actions">

                    <a href="{{ route('admin.wifi-packages.index') }}"
                       class="cancel-button">
                        Cancel
                    </a>

                    <button type="submit" class="primary-button">
                        Create Package
                    </button>

                </div>

            </form>

        </div>

    </section>

@endsection
