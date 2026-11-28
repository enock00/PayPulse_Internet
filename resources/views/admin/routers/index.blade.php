@extends('admin.layouts.app')

@section('title', 'MikroTik Routers | PayPulse')

@section('content')

<div class="admin-topbar">
    <div class="page-heading">
        <h1>MikroTik Routers</h1>
        <p>Manage your network router configurations.</p>
    </div>

    <a href="{{ route('admin.routers.create') }}" class="primary-button">
        + Add Router
    </a>
</div>

@if(session('success'))
    <div class="router-alert router-alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="routers-section">

    <div class="section-header">
        <div>
            <h2>Registered Routers</h2>
            <p>Router configurations registered in PayPulse.</p>
        </div>

        <span class="section-count">
            {{ $routers->total() }} Routers
        </span>
    </div>

    <div class="table-container">
        <table class="payments-table routers-table">
            <thead>
                <tr>
                    <th>Router</th>
                    <th>Host Address</th>
                    <th>API Port</th>
                    <th>Username</th>
                    <th>Configuration Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($routers as $router)
                    <tr>
                        <td>
                            <strong>{{ $router->name }}</strong>
                        </td>

                        <td>{{ $router->host }}</td>

                        <td>{{ $router->api_port }}</td>

                        <td>{{ $router->username }}</td>

                        <td>
                            @if($router->is_active)
                                <span class="payment-status status-success">
                                    Enabled
                                </span>
                            @else
                                <span class="payment-status status-failed">
                                    Disabled
                                </span>
                            @endif
                        </td>

                        <td>
                            <div class="router-actions">
                                <a href="{{ route('admin.routers.show', $router) }}"
                                   class="customer-name-link">
                                    View
                                </a>

                                <a href="{{ route('admin.routers.edit', $router) }}"
                                   class="customer-name-link">
                                    Edit
                                </a>

                                <form method="POST"
                                      action="{{ route('admin.routers.toggle-status', $router) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                            class="router-toggle-button">
                                        {{ $router->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-table">
                            No routers have been registered yet.
                            Click Add Router to register your first router.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="customer-pagination">
        {{ $routers->links() }}
    </div>

</div>

@endsection
