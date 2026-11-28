<?php

namespace App\Http\Controllers;

use App\Models\Router;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminSubscriptionController extends Controller
{
    /**
     * Display subscriptions with search and status filters.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $status = $request->input('status', '');

        $allowedStatuses = [
            'active',
            'pending_activation',
        ];

        if (! in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $subscriptions = Subscription::query()
            ->with([
                'customer',
                'wifiPackage',
                'payment',
                'router',
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('id', 'like', "%{$search}%")
                        ->orWhere('mac_address', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.subscriptions.index', compact(
            'subscriptions',
            'search',
            'status'
        ));
    }

    /**
     * Display an individual subscription.
     */
    public function show(Subscription $subscription)
    {
        $subscription->load([
            'customer',
            'payment',
            'wifiPackage',
            'deviceChanges',
            'router',
        ]);

        $routers = Router::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.subscriptions.show', compact(
            'subscription',
            'routers'
        ));
    }

    /**
     * Assign an enabled router to a pending subscription.
     */
    public function assignRouter(
        Request $request,
        Subscription $subscription
    ) {
        if ($subscription->status !== 'pending_activation') {
            throw ValidationException::withMessages([
                'router_id' => 'Router assignment can only be changed before subscription activation.',
            ]);
        }

        $validated = $request->validate([
            'router_id' => [
                'nullable',
                'integer',
                Rule::exists('routers', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $subscription->update([
            'router_id' => $validated['router_id'] ?? null,
        ]);

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with(
                'success',
                $validated['router_id'] ?? null
                    ? 'Router assigned successfully.'
                    : 'Router assignment removed successfully.'
            );
    }
}
