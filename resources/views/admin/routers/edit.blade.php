@extends('admin.layouts.app')

@section('title', 'Edit Router | PayPulse')

@section('content')

<div class="admin-topbar">
    <div class="page-heading">
        <h1>Edit MikroTik Router</h1>
        <p>Update the router configuration.</p>
    </div>

    <a href="{{ route('admin.routers.index') }}" class="primary-button">
        Back to Routers
    </a>
</div>

<div class="package-form-container">

    <div class="package-form-card">

        <div class="package-form-heading">
            <h2>Router Details</h2>
            <p>Update the connection details for {{ $router->name }}.</p>
        </div>

        <form method="POST"
              action="{{ route('admin.routers.update', $router) }}">

            @csrf
            @method('PUT')

            <div class="package-form-grid">

                <div class="package-form-group">
                    <label for="name">Router Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $router->name) }}"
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
                        value="{{ old('host', $router->host) }}"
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
                        value="{{ old('api_port', $router->api_port) }}"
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
                        value="{{ old('username', $router->username) }}"
                        required
                    >

                    @error('username')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="package-form-group">
                    <label for="password">New API Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Leave blank to keep the current password"
                    >

                    <small>Leave this field blank if you don't want to change the password.</small>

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
                    Update Router
                </button>

            </div>

        </form>

    </div>

</div>

@endsection
