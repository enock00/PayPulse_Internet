@extends('admin.layouts.app')

@section('title', 'Router Details | PayPulse')

@section('content')

<div class="admin-topbar">
    <div class="page-heading">
        <h1>Router Details</h1>
        <p>View the registered MikroTik router configuration.</p>
    </div>

    <a href="{{ route('admin.routers.index') }}" class="primary-button">
        Back to Routers
    </a>
</div>

@if(session('success'))
    <div class="router-alert router-alert-success">
        {{ session('success') }}
    </div>
@endif

@if(session('connection_test'))
    <div class="router-alert router-alert-success">
        <strong>Simulation Test:</strong>
        {{ session('connection_test.message') }}

        <p>
            Physical connection:
            Not tested
        </p>
    </div>
@endif

<div class="routers-section">

    <div class="section-header">
        <div>
            <h2>{{ $router->name }}</h2>
            <p>Router configuration information</p>
        </div>

        @if($router->is_active)
            <span class="payment-status status-success">
                Configuration Enabled
            </span>
        @else
            <span class="payment-status status-failed">
                Configuration Disabled
            </span>
        @endif
    </div>

    <div class="router-details-grid">

        <div class="router-detail-item">
            <span>Router Name</span>
            <strong>{{ $router->name }}</strong>
        </div>

        <div class="router-detail-item">
            <span>Host Address</span>
            <strong>{{ $router->host }}</strong>
        </div>

        <div class="router-detail-item">
            <span>API Port</span>
            <strong>{{ $router->api_port }}</strong>
        </div>

        <div class="router-detail-item">
            <span>API Username</span>
            <strong>{{ $router->username }}</strong>
        </div>

        <div class="router-detail-item">
            <span>API Password</span>
            <strong>Stored securely</strong>
        </div>

        <div class="router-detail-item">
            <span>Configuration Created</span>
            <strong>{{ $router->created_at->format('d M Y, H:i') }}</strong>
        </div>

        <div class="router-detail-item">
            <span>Last Updated</span>
            <strong>{{ $router->updated_at->format('d M Y, H:i') }}</strong>
        </div>

    </div>

    <div class="router-details-actions">

        <a href="{{ route('admin.routers.edit', $router) }}"
           class="primary-button">
            Edit Configuration
        </a>

        <form method="POST"
              action="{{ route('admin.routers.toggle-status', $router) }}">

            @csrf
            @method('PATCH')

            <button type="submit" class="secondary-button">
                {{ $router->is_active ? 'Disable Configuration' : 'Enable Configuration' }}
            </button>

        </form>

        <form method="POST"
      action="{{ route('admin.routers.test-connection', $router) }}">

    @csrf

    <button type="submit" class="secondary-button">
        Test Connection (Simulation)
    </button>

</form>

    </div>

    <div class="router-information-note">
        <strong>Connection status:</strong>
        This page displays saved configuration details only. It does not
        confirm whether a physical MikroTik router is online or reachable.
    </div>

</div>

@endsection
