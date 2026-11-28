<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\SubscriptionDeviceChangeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerSubscriptionController extends Controller
{
    /**
     * Display all subscriptions belonging to the logged-in customer.
     */
    public function index()
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $subscriptions = $customer->subscriptions()
            ->with(['wifiPackage', 'deviceChanges'])
            ->latest()
            ->get();

        return view('customer.subscriptions.index', compact(
            'customer',
            'subscriptions'
        ));
    }

    /**
     * Display one subscription belonging to the logged-in customer.
     */
    public function show(int $subscription)
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $subscription = $customer->subscriptions()
            ->with(['wifiPackage', 'deviceChanges'])
            ->findOrFail($subscription);

        return view('customer.subscriptions.show', compact(
            'customer',
            'subscription'
        ));
    }

    /**
     * Request a device change for an owned subscription.
     */
    public function changeDevice(
        Request $request,
        int $subscription,
        SubscriptionDeviceChangeService $deviceChangeService
    ) {
        $validated = $request->validate([
            'mac_address' => [
                'required',
                'string',
                'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
            ],
            'reason' => [
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        // Only retrieve subscriptions owned by this customer.
        $ownedSubscription = $customer->subscriptions()
            ->findOrFail($subscription);

        $deviceChange = $deviceChangeService->changeDevice(
            $ownedSubscription,
            $validated['mac_address'],
            $validated['reason'] ?? null
        );

        if ($deviceChange->status === 'completed') {
            return redirect()
                ->route('customer.subscriptions.show', $ownedSubscription->id)
                ->with('status', 'Your device has been changed successfully.');
        }

        return redirect()
            ->route('customer.subscriptions.show', $ownedSubscription->id)
            ->with(
                'status',
                'The new device was assigned, but the old device requires cleanup.'
            );
    }
}
