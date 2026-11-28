<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerOtpService;
use App\Services\CustomerOtpNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAuthController extends Controller
{
    /**
     * Display the customer login page.
     */
    public function showLogin()
    {
        return view('customer.auth.login');
    }

    /**
     * Generate and send a customer OTP.
     */
    public function sendOtp(
        Request $request,
        CustomerOtpService $otpService,
        CustomerOtpNotificationService $notificationService
    ) {
        $validated = $request->validate([
            'phone' => [
                'required',
                'string',
                'regex:/^(?:\+254|254|0)(?:7|1)\d{8}$/',
            ],
        ]);

        $phone = preg_replace('/\D+/', '', $validated['phone']);

        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }

        // Keep the phone number in the session for verification.
        $request->session()->put('customer_otp_phone', $phone);

        $customer = Customer::where('phone', $phone)->first();

        if ($customer) {
            $code = $otpService->generate($customer);

            $notificationService->send($customer, $code);
        }

        // Use the same response whether the customer exists or not.
        return redirect()
            ->route('customer.otp.form')
            ->with('status', 'If your number is registered, a verification code has been sent.');
    }

    /**
     * Display the OTP verification page.
     */
    public function showVerify(Request $request)
    {
        if (!$request->session()->has('customer_otp_phone')) {
            return redirect()->route('customer.login');
        }

        return view('customer.auth.verify');
    }

    /**
     * Verify OTP and authenticate the customer.
     */
    public function verifyOtp(
        Request $request,
        CustomerOtpService $otpService
    ) {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $phone = $request->session()->get('customer_otp_phone');

        if (!$phone) {
            return redirect()->route('customer.login');
        }

        $customer = Customer::where('phone', $phone)->first();

        if (!$customer || !$otpService->verify($customer, $validated['code'])) {
            return back()->withErrors([
                'code' => 'The verification code is invalid or expired.',
            ]);
        }

        // Authenticate using the separate customer guard.
        Auth::guard('customer')->login($customer);

        // Prevent session fixation.
        $request->session()->regenerate();

        $request->session()->forget('customer_otp_phone');

        $customer->update([
            'last_seen_at' => now(),
        ]);

        return redirect()->route('customer.dashboard');
    }

    /**
     * Display the customer dashboard.
     */
    public function dashboard()
{
    /** @var \App\Models\Customer $customer */
    $customer = Auth::guard('customer')->user();

    $subscriptions = $customer->subscriptions()
        ->latest()
        ->get();

    return view('customer.dashboard', compact(
        'customer',
        'subscriptions'
    ));
}

    /**
     * Log out the customer.
     */
    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('customer.login');
    }
}

