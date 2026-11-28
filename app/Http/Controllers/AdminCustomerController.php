<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class AdminCustomerController extends Controller
{
    /**
     * Display all customers with search and pagination.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $customers = Customer::query()
            ->withCount(['payments', 'subscriptions'])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.customers.index', compact(
            'customers',
            'search'
        ));
    }


/**
 * Display an individual customer's profile and activity.
 */
public function show(Customer $customer)
{
    $customer->loadCount([
        'payments',
        'subscriptions',
    ]);

    $payments = $customer->payments()
        ->latest()
        ->take(10)
        ->get();

    $subscriptions = $customer->subscriptions()
        ->with('wifiPackage')
        ->latest()
        ->take(10)
        ->get();

    return view('admin.customers.show', compact(
        'customer',
        'payments',
        'subscriptions'
    ));
}

}
