<?php

namespace App\Http\Controllers;

use App\Models\WifiPackage;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\MpesaService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class CustomerPortalController extends Controller
{
    /**
     * Display the customer WiFi portal.
     */
    public function index()
{
    $packages = WifiPackage::where('is_active', true)
        ->orderBy('sort_order')
        ->get();

    $checkoutToken = (string) Str::uuid();

    return view('customer.home', compact(
        'packages',
        'checkoutToken'
    ));
}

    /**
     * Validate the customer's package selection and phone number.
     */
    

     
public function checkout(Request $request, MpesaService $mpesaService)
{
    // 1. Validate customer input and checkout token.
    $validated = $request->validate([
        'checkout_token' => [
            'required',
            'uuid',
        ],

        'wifi_package_id' => [
            'required',
            'integer',
            Rule::exists('wifi_packages', 'id'),
        ],

        'phone' => [
            'required',
            'string',
            'regex:/^(?:\+254|254|0)(?:7|1)\d{8}$/',
        ],
    ], [
        'checkout_token.required' => 'Invalid checkout session. Please refresh the page.',
        'checkout_token.uuid' => 'Invalid checkout session. Please refresh the page.',
        'wifi_package_id.required' => 'Please select a WiFi package.',
        'phone.required' => 'Please enter your phone number.',
        'phone.regex' => 'Enter a valid Kenyan phone number, e.g. 0712345678.',
    ]);

    // 2. Normalize the phone number.
    $phone = preg_replace('/\D/', '', $validated['phone']);

    if (str_starts_with($phone, '0')) {
        $phone = '254' . substr($phone, 1);
    }

    $checkoutToken = $validated['checkout_token'];
    $packageId = (int) $validated['wifi_package_id'];

    // 3. Create a payment only if this token has not been used.
    // 3. Check whether this checkout token has already been used.
$existingPayment = Payment::where(
    'checkout_token',
    $checkoutToken
)->first();

if ($existingPayment) {
    // Reuse the original payment for repeated submissions.
    $payment = $existingPayment;
    $created = false;

} else {
    // Validate the package before creating a customer.
    WifiPackage::where('is_active', true)
        ->findOrFail($packageId);

    // Find or create the customer using the normalized phone number.
    $customer = Customer::firstOrCreate([
        'phone' => $phone,
    ]);

    try {
        [$payment, $created] = DB::transaction(function () use (
            $checkoutToken,
            $packageId,
            $phone,
            $customer
        ) {
            // Lock the customer to serialize simultaneous checkouts.
            Customer::whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Recheck the token after acquiring the customer lock.
            $existingPayment = Payment::where(
                'checkout_token',
                $checkoutToken
            )
                ->lockForUpdate()
                ->first();

            if ($existingPayment) {
                return [$existingPayment, false];
            }

            // Check for another unresolved payment.
            $pendingPayment = Payment::where(
                'customer_id',
                $customer->id
            )
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($pendingPayment) {
                throw ValidationException::withMessages([
                    'phone' => 'You already have an M-Pesa payment awaiting confirmation. Please wait for its result before starting another checkout.',
                ]);
            }

            // Only active packages can be purchased.
            $package = WifiPackage::where('is_active', true)
                ->findOrFail($packageId);

            // Create the new payment.
            $payment = Payment::create([
                'customer_id' => $customer->id,
                'wifi_package_id' => $package->id,
                'package_name' => $package->name,

                'reference' => 'PP-' . Str::upper(Str::uuid()),
                'checkout_token' => $checkoutToken,

                'amount' => $package->price,
                'duration_minutes' => $package->duration_minutes,
                'speed_mbps' => $package->speed_mbps,
                'data_limit_mb' => $package->data_limit_mb,

                'currency' => 'KES',
                'phone_number' => $phone,
                'payment_method' => 'mpesa',
                'provider' => 'daraja',

                'status' => 'pending',
                'activation_status' => 'pending',
            ]);

            return [$payment, true];
        });

    } catch (QueryException $exception) {
        // Handle a simultaneous request using the same unique token.
        $payment = Payment::where(
            'checkout_token',
            $checkoutToken
        )->first();

        if (!$payment) {
            throw $exception;
        }

        $created = false;
    }
}

    // 4. Prevent a token from being reused with different checkout details.
    if (
        (int) $payment->wifi_package_id !== $packageId ||
        $payment->phone_number !== $phone
    ) {
        abort(409, 'This checkout session has already been used. Please refresh the page.');
    }

    // 5. Load the package associated with this payment.
    $package = $payment->wifiPackage;

    // 6. Default checkout result flags.
    $stkPushAccepted = false;
    $stkPushRejected = false;
    $stkPushUncertain = false;

    // 7. Send an STK Push ONLY for a newly created payment.
    if ($created) {
        try {
            $response = $mpesaService->initiateStkPush($payment);

            if ((string) ($response['ResponseCode'] ?? '') === '0') {
                $stkPushAccepted = true;
            } else {
                $stkPushRejected = true;

                $payment->update([
                    'status' => 'failed',
                    'result_code' => $response['ResponseCode'] ?? null,
                    'result_description' =>
                        $response['ResponseDescription']
                        ?? 'Safaricom did not accept the STK Push request.',
                ]);
            }

        } catch (\Throwable $exception) {
            $stkPushUncertain = true;

            Log::channel('payment-reconciliation')->error(
                'PayPulse STK Push request outcome is uncertain.',
                [
                    'payment_id' => $payment->id,
                    'exception' => get_class($exception),
                ]
            );
        }
    }

    // 8. Generate a signed payment-status URL.
    $paymentStatusUrl = URL::temporarySignedRoute(
        'customer.payment.status',
        now()->addMinutes(30),
        ['payment' => $payment->id]
    );

    // 9. Display checkout.
    return view('customer.checkout', compact(
        'package',
        'phone',
        'payment',
        'stkPushAccepted',
        'stkPushRejected',
        'stkPushUncertain',
        'paymentStatusUrl'
    ));
}

     /**
 * Return the current payment status.
 */
/**
 * Return the current payment status.
 */

 public function paymentStatus(Payment $payment)
 {
     $message = match (true) {
         $payment->status === 'paid' =>
             'Payment confirmed successfully!',
 
         $payment->status === 'failed' &&
             (string) $payment->result_code === '1032' =>
             'You cancelled the M-Pesa payment prompt. Please try again if you still want WiFi access.',
 
         $payment->status === 'failed' =>
             $payment->result_description
                 ?: 'Payment was not completed. Please try again.',
 
         default =>
             'Waiting for M-Pesa payment confirmation...',
     };
 
     return response()->json([
         'status' => $payment->status,
         'activation_status' => $payment->activation_status,
         'receipt' => $payment->mpesa_receipt_number,
         'message' => $message,
     ]);
 }
 
     
}