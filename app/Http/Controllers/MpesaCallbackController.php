<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MpesaPaymentVerificationService;
use App\Services\MpesaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MpesaCallbackController extends Controller
{
    public function handle(
        Request $request,
        MpesaService $mpesaService,
        MpesaPaymentVerificationService $verificationService
    ) {
        $callback = $request->input('Body.stkCallback');

        if (
            !is_array($callback) ||
            empty($callback['CheckoutRequestID'])
        ) {
            Log::warning('Invalid M-Pesa callback received.');

            return response()->json([
                'ResultCode' => 1,
                'ResultDesc' => 'Invalid callback data.',
            ], 400);
        }

        $payment = Payment::where(
            'checkout_request_id',
            $callback['CheckoutRequestID']
        )->first();

        if (!$payment) {
            Log::warning('M-Pesa callback has no matching payment.');

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback received.',
            ]);
        }

        // Save the callback before attempting the Daraja query.
        // This preserves it if the query fails or times out.
        $stored = $verificationService->storeCallback(
            $payment,
            $callback
        );

        if (!$stored) {
            Log::info('Callback received for a payment that is no longer pending.', [
                'payment_id' => $payment->id,
                'payment_status' => $payment->status,
            ]);

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback received.',
            ]);
        }

        try {
            // Independently query Daraja for transaction verification.
            $queryResult = $mpesaService->queryStkPush($payment);

            // Finalize only when callback and query details agree.
            $result = $verificationService->finalize(
                $payment,
                $callback,
                $queryResult
            );

            Log::info('M-Pesa callback verification completed.', [
                'payment_id' => $payment->id,
                'verification_result' => $result,
            ]);

        } catch (\Throwable $exception) {
            // The callback has already been stored.
            // Leave the payment pending for later verification.
            Log::error('M-Pesa callback was saved but verification could not be completed.', [
                'payment_id' => $payment->id,
                'error' => $exception->getMessage(),
            ]);
        }

        // Acknowledge receipt so Daraja does not keep retrying the callback.
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Callback received.',
        ]);
    }
}
