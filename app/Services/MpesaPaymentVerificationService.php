<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class MpesaPaymentVerificationService
{
    /**
     * Store the callback while the payment is still pending.
     */
    public function storeCallback(
        Payment $payment,
        array $callback
    ): bool {
        return DB::transaction(function () use ($payment, $callback) {
            $lockedPayment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedPayment || $lockedPayment->status !== 'pending') {
                return false;
            }

            $metadata = $lockedPayment->metadata ?? [];

            $metadata['daraja_callback'] = $callback;
            $metadata['callback_received_at'] = now()->toIso8601String();

            $lockedPayment->update([
                'metadata' => $metadata,
            ]);

            return true;
        });
    }

    /**
     * Verify the callback and query response before finalizing.
     *
     * Expected callback: either the full Daraja payload or
     * the extracted Body.stkCallback array.
     */
    public function finalize(
        Payment $payment,
        array $callback,
        array $queryResult
    ): string {
        return DB::transaction(function () use (
            $payment,
            $callback,
            $queryResult
        ) {
            $lockedPayment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                return $lockedPayment->status === 'paid'
                    ? 'already_paid'
                    : 'not_pending';
            }

            $metadata = $lockedPayment->metadata ?? [];

            // Preserve the provider responses for investigation.
            $metadata['daraja_callback'] = $callback;
            $metadata['daraja_query'] = $queryResult;

            $callbackData = $this->extractCallback($callback);

            if (!$callbackData) {
                $metadata['verification_status'] = 'invalid_callback';
                $lockedPayment->update(['metadata' => $metadata]);

                return 'verification_mismatch';
            }

            $callbackResultCode = $callbackData['ResultCode'] ?? null;
            $queryResultCode = $queryResult['ResultCode'] ?? null;

            // Both result codes must be valid numeric values.
            if (
                !$this->isNumericCode($callbackResultCode) ||
                !$this->isNumericCode($queryResultCode)
            ) {
                $metadata['verification_status'] = 'invalid_result_code';
                $lockedPayment->update(['metadata' => $metadata]);

                return 'verification_mismatch';
            }

            // Daraja must confirm that the query was accepted.
            if ((string) ($queryResult['ResponseCode'] ?? '') !== '0') {
                $metadata['verification_status'] = 'query_not_confirmed';
                $lockedPayment->update(['metadata' => $metadata]);

                return 'verification_mismatch';
            }

            // All transaction identifiers must match the stored payment.
            $identifiersMatch =
                !empty($lockedPayment->checkout_request_id) &&
                !empty($lockedPayment->merchant_request_id) &&
                (string) ($callbackData['CheckoutRequestID'] ?? '') ===
                    (string) $lockedPayment->checkout_request_id &&
                (string) ($queryResult['CheckoutRequestID'] ?? '') ===
                    (string) $lockedPayment->checkout_request_id &&
                (string) ($callbackData['MerchantRequestID'] ?? '') ===
                    (string) $lockedPayment->merchant_request_id &&
                (string) ($queryResult['MerchantRequestID'] ?? '') ===
                    (string) $lockedPayment->merchant_request_id;

            if (!$identifiersMatch) {
                $metadata['verification_status'] = 'identifier_mismatch';
                $lockedPayment->update(['metadata' => $metadata]);

                return 'verification_mismatch';
            }

            // Callback and query must report the same outcome.
            if ((string) $callbackResultCode !== (string) $queryResultCode) {
                $metadata['verification_status'] = 'result_code_mismatch';
                $lockedPayment->update(['metadata' => $metadata]);

                return 'verification_mismatch';
            }

            /*
             * Successful payment verification.
             */
            if ((string) $queryResultCode === '0') {
                $items = collect(
                    data_get($callbackData, 'CallbackMetadata.Item', [])
                )->pluck('Value', 'Name');

                $amount = $items->get('Amount');
                $receipt = trim((string) $items->get('MpesaReceiptNumber', ''));
                $callbackPhone = $items->get('PhoneNumber');

                if (
                    !is_numeric($amount) ||
                    $this->moneyToCents($amount) !==
                        $this->moneyToCents($lockedPayment->amount)
                ) {
                    $metadata['verification_status'] = 'amount_mismatch';
                    $lockedPayment->update(['metadata' => $metadata]);

                    return 'amount_mismatch';
                }

                $storedPhone = $this->normalizeKenyanPhone(
                    $lockedPayment->phone_number
                );

                $receivedPhone = $this->normalizeKenyanPhone(
                    (string) $callbackPhone
                );

                if (
                    !$storedPhone ||
                    !$receivedPhone ||
                    $storedPhone !== $receivedPhone
                ) {
                    $metadata['verification_status'] = 'phone_mismatch';
                    $lockedPayment->update(['metadata' => $metadata]);

                    return 'phone_mismatch';
                }

                if ($receipt === '') {
                    $metadata['verification_status'] = 'missing_receipt';
                    $lockedPayment->update(['metadata' => $metadata]);

                    return 'missing_receipt';
                }

                $receiptUsed = Payment::where(
                    'mpesa_receipt_number',
                    $receipt
                )
                    ->where('id', '!=', $lockedPayment->id)
                    ->exists();

                if ($receiptUsed) {
                    $metadata['verification_status'] = 'duplicate_receipt';
                    $lockedPayment->update(['metadata' => $metadata]);

                    return 'duplicate_receipt';
                }

                $metadata['verification_status'] = 'verified_success';

                $lockedPayment->update([
                    'status' => 'paid',
                    'result_code' => '0',
                    'result_description' =>
                        $queryResult['ResultDesc'] ?? 'Payment successful.',
                    'mpesa_receipt_number' => $receipt,
                    'paid_at' => now(),
                    'activation_status' => 'pending',
                    'metadata' => $metadata,
                ]);

                Subscription::firstOrCreate(
                    ['payment_id' => $lockedPayment->id],
                    [
                        'customer_id' => $lockedPayment->customer_id,
                        'wifi_package_id' => $lockedPayment->wifi_package_id,
                        'status' => 'pending_activation',
                    ]
                );

                return 'paid';
            }

            /*
             * Verified unsuccessful payment.
             * The matching nonzero result code is required above.
             */
            $metadata['verification_status'] = 'verified_failure';

            $lockedPayment->update([
                'status' => 'failed',
                'result_code' => (string) $queryResultCode,
                'result_description' =>
                    $queryResult['ResultDesc'] ?? 'Payment unsuccessful.',
                'metadata' => $metadata,
            ]);

            return 'failed';
        });
    }

    /**
     * Extract the inner stkCallback when a full Daraja payload is supplied.
     */
    private function extractCallback(array $callback): array
    {
        $inner = data_get($callback, 'Body.stkCallback');

        return is_array($inner) ? $inner : $callback;
    }

    /**
     * Accept only non-negative integer result codes.
     */
    private function isNumericCode(mixed $value): bool
    {
        return is_scalar($value) &&
            preg_match('/^\d+$/', (string) $value) === 1;
    }

    /**
     * Convert a monetary value to integer cents for comparison.
     */
    private function moneyToCents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * Normalize Kenyan phone numbers to 254XXXXXXXXX.
     */
    private function normalizeKenyanPhone(string $phone): ?string
    {
        $phone = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }

        if (preg_match('/^254[17]\d{8}$/', $phone) !== 1) {
            return null;
        }

        return $phone;
    }
}
