<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentReconciliationService
{
    public function __construct(
        protected MpesaService $mpesaService
    ) {
    }

    /**
     * Reconcile a pending M-Pesa payment.
     */
    public function reconcile(Payment $payment): string
    {
        if ($payment->status !== 'pending') {
            return 'not_pending';
        }

        if (
            !$payment->checkout_request_id ||
            !$payment->merchant_request_id
        ) {
            $recorded = $this->recordResult($payment, [
                'status' => 'manual_investigation',
                'message' => 'Required Daraja request IDs are missing.',
            ]);

            return $recorded
                ? 'missing_request_ids'
                : 'not_pending';
        }

        try {
            $queryResult = $this->mpesaService->queryStkPush($payment);

            $validResponse =
                is_array($queryResult) &&
                isset($queryResult['ResponseCode']) &&
                is_scalar($queryResult['ResponseCode']) &&
                (string) $queryResult['ResponseCode'] === '0' &&
                isset($queryResult['ResultCode']) &&
                is_scalar($queryResult['ResultCode']) &&
                isset($queryResult['CheckoutRequestID']) &&
                $queryResult['CheckoutRequestID'] ===
                    $payment->checkout_request_id &&
                isset($queryResult['MerchantRequestID']) &&
                $queryResult['MerchantRequestID'] ===
                    $payment->merchant_request_id;

            if (!$validResponse) {
                $recorded = $this->recordResult($payment, [
                    'status' => 'unverified',
                    'response' => $queryResult,
                ]);

                return $recorded ? 'unverified' : 'not_pending';
            }

            $resultCode = (string) $queryResult['ResultCode'];

            if ($resultCode === '0') {
                $recorded = $this->recordResult($payment, [
                    'status' => 'success_reported',
                    'response' => $queryResult,
                    'message' => 'Daraja reports success. Complete payment verification is still required.',
                ]);

                return $recorded
                    ? 'success_reported'
                    : 'not_pending';
            }

            // A nonzero query result is recorded, not automatically
            // treated as a final failure.
            $recorded = $this->recordResult($payment, [
                'status' => 'failure_reported',
                'response' => $queryResult,
            ]);

            return $recorded
                ? 'failure_reported'
                : 'not_pending';

        } catch (Throwable $exception) {
            Log::channel('payment-reconciliation')->warning(
                'Payment reconciliation query failed.',
                [
                    'payment_id' => $payment->id,
                    'exception' => get_class($exception),
                ]
            );

            $recorded = $this->recordResult($payment, [
                'status' => 'query_error',
                'message' => 'The Daraja query could not be completed.',
            ]);

            return $recorded ? 'query_error' : 'not_pending';
        }
    }

    /**
     * Record reconciliation information only while payment is pending.
     */
    protected function recordResult(
        Payment $payment,
        array $result
    ): bool {
        return DB::transaction(function () use ($payment, $result) {
            $lockedPayment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if (
                !$lockedPayment ||
                $lockedPayment->status !== 'pending'
            ) {
                return false;
            }

            $metadata = $lockedPayment->metadata ?? [];

            $metadata['reconciliation'] = array_merge(
                $metadata['reconciliation'] ?? [],
                $result,
                [
                    'last_result_at' => now()->toIso8601String(),
                ]
            );

            $lockedPayment->update([
                'reconciliation_attempts' =>
                    $lockedPayment->reconciliation_attempts + 1,
                'last_reconciled_at' => now(),
                'metadata' => $metadata,
            ]);

            return true;
        });
    }
}
