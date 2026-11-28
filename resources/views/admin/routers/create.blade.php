@extends('admin.layouts.app')

@section('title', 'Add Router | PayPulse')

@section('content')

<div class="admin-topbar">
    <div class="page-heading">
        <h1>Add MikroTik Router</h1>
        <p>Register a router configuration in PayPulse.</p>
    </div>

    <a href="{{ route('admin.routers.index') }}" class="primary-button">
        Back to Routers
    </a>
</div>

<div class="package-form-container">

    <div class="package-form-card">

        <div class="package-form-heading">
            <h2>Router Details</h2>
            <p>Enter the connection details for your MikroTik router.</p>
        </div>

        <form method="POST" action="{{ route('admin.routers.store') }}">
            @csrf

            <div class="package-form-grid">

                <div class="package-form-group">
                    <label for="name">Router Name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="e.g. Main Office Router"
                        required
                    >

                    @error('name')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="package-form-group">
                    <label for="host">Host Address / IP</label>

                    <input
                        type="text"
                        id="host"
                        name="host"
                        value="{{ old('host') }}"
                        placeholder="e.g. 192.168.88.1"
                        required
                    >

                    @error('host')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="package-form-group">
                    <label for="api_port">API Port</label>

                    <input
                        type="number"
                        id="api_port"
                        name="api_port"
                        value="{{ old('api_port', 8728) }}"
                        min="1"
                        max="65535"
                        required
                    >

                    @error('api_port')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="package-form-group">
                    <label for="username">API Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        placeholder="Router API username"
                        required
                    >

                    @error('username')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="package-form-group">
                    <label for="password">API Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Router API password"
                        required
                    >

                    @error('password')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="package-form-actions">
                <a href="{{ route('admin.routers.index') }}"
                   class="secondary-button">
                    Cancel
                </a>

                <button type="submit" class="primary-button">
                    Save Router Configuration
                </button>
            </div>

        </form>

    </div>

</div>

@endsection
