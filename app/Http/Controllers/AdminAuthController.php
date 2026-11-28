<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Subscription;

class AdminAuthController extends Controller
{
    /**
     * Display the admin login page.
     */
    public function showLogin()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    /**
     * Authenticate an administrator.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt($credentials)) {
            return back()
                ->withErrors([
                    'email' => 'The provided credentials are incorrect.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Display the admin dashboard.
     */
    /**
 * Display the admin dashboard.
 */
public function dashboard()
{
    $admin = Auth::guard('web')->user();

    // Payment statistics
    $totalRevenue = Payment::where('status', 'paid')
        ->sum('amount');

    $successfulPayments = Payment::where('status', 'paid')
        ->count();

    $pendingPayments = Payment::where('status', 'pending')
        ->count();

    $failedPayments = Payment::where('status', 'failed')
        ->count();

    // Payments received but Wi-Fi activation is not yet complete.
    $activationOutstanding = Payment::where('status', 'paid')
        ->where('activation_status', '!=', 'active')
        ->count();

    // Recent payment transactions
    $recentPayments = Payment::with('customer')
        ->latest()
        ->take(5)
        ->get();

    // Recent subscriptions
    $recentSubscriptions = Subscription::with([
        'customer',
        'wifiPackage',
    ])
        ->latest()
        ->take(5)
        ->get();

    return view('admin.dashboard', compact(
        'admin',
        'totalRevenue',
        'successfulPayments',
        'pendingPayments',
        'failedPayments',
        'activationOutstanding',
        'recentPayments',
        'recentSubscriptions'
    ));
}
    /**
     * Log out the administrator.
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
