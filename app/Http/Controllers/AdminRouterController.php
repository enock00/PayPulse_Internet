<?php

namespace App\Http\Controllers;

use App\Models\Router;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\MikrotikService;

class AdminRouterController extends Controller
{
    /**
     * Display all registered routers.
     */
    public function index()
    {
        $routers = Router::latest()->paginate(10);

        return view('admin.routers.index', compact('routers'));
    }

    /**
     * Display the router registration form.
     */
    public function create()
    {
        return view('admin.routers.create');
    }

    /**
     * Save a new router configuration.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'host' => ['required', 'string', 'max:255'],
            'api_port' => ['required', 'integer', 'between:1,65535'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        Router::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.routers.index')
            ->with('success', 'Router configuration saved successfully.');
    }

    /**
     * Display a router's details.
     */
    public function show(Router $router)
    {
        return view('admin.routers.show', compact('router'));
    }

    /**
     * Display the router editing form.
     */
    public function edit(Router $router)
    {
        return view('admin.routers.edit', compact('router'));
    }

    /**
     * Update an existing router configuration.
     */
    public function update(Request $request, Router $router)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'host' => ['required', 'string', 'max:255'],
            'api_port' => ['required', 'integer', 'between:1,65535'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $router->update($validated);

        return redirect()
            ->route('admin.routers.index')
            ->with('success', 'Router configuration updated successfully.');
    }

    /**
     * Enable or disable a router configuration.
     */
    public function toggleStatus(Router $router)
    {
        $router->update([
            'is_active' => ! $router->is_active,
        ]);

        return back()->with(
            'success',
            'Router configuration status updated successfully.'
        );
    }

    /**
 * Run a simulated router connection test.
 */
public function testConnection(
    Router $router,
    MikrotikService $mikrotik
) {
    $result = $mikrotik->testConnection();

    return redirect()
        ->route('admin.routers.show', $router)
        ->with('connection_test', $result);
}
}
