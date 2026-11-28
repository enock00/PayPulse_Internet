<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\PaymentReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcilePendingPayments extends Command
{
    protected $signature = 'app:reconcile-pending-payments';

    protected $description = 'Reconcile eligible pending M-Pesa payments with Daraja';

    private const MINIMUM_PAYMENT_AGE_MINUTES = 5;
    private const RETRY_INTERVAL_MINUTES = 15;
    private const MAX_ATTEMPTS = 5;
    private const BATCH_SIZE = 100;

    public function handle(
        PaymentReconciliationService $reconciliationService
    ): int {
        $log = Log::channel('payment-reconciliation');

        $startedAt = now();

        $this->info('Starting pending payment reconciliation...');

        $log->info('Payment reconciliation started.', [
            'started_at' => $startedAt->toIso8601String(),
        ]);

        $checked = 0;
        $results = [];

        try {
            Payment::query()
                ->where('status', 'pending')
                ->where('provider', 'daraja')
                ->whereNotNull('merchant_request_id')
                ->whereNotNull('checkout_request_id')
                ->where('created_at', '<=', now()->subMinutes(
                    self::MINIMUM_PAYMENT_AGE_MINUTES
                ))
                ->where('reconciliation_attempts', '<', self::MAX_ATTEMPTS)
                ->where(function ($query) {
                    $query->whereNull('last_reconciled_at')
                        ->orWhere(
                            'last_reconciled_at',
                            '<=',
                            now()->subMinutes(
                                self::RETRY_INTERVAL_MINUTES
                            )
                        );
                })
                ->chunkById(self::BATCH_SIZE, function ($payments) use (
                    $reconciliationService,
                    $log,
                    &$checked,
                    &$results
                ) {
                    foreach ($payments as $payment) {
                        $checked++;

                        try {
                            $result = $reconciliationService->reconcile(
                                $payment
                            );
                        } catch (Throwable $exception) {
                            $result = 'command_error';

                            $log->error(
                                'Unexpected reconciliation error.',
                                [
                                    'payment_id' => $payment->id,
                                    'exception' => get_class($exception),
                                ]
                            );
                        }

                        $results[$result] = ($results[$result] ?? 0) + 1;

                        $log->info('Payment reconciliation processed.', [
                            'payment_id' => $payment->id,
                            'result' => $result,
                        ]);

                        $this->line(
                            "Payment #{$payment->id}: {$result}"
                        );
                    }
                });

        } catch (Throwable $exception) {
            $log->error('Payment reconciliation command failed.', [
                'exception' => get_class($exception),
            ]);

            $this->error('Payment reconciliation encountered an error.');

            return self::FAILURE;
        }

        $finishedAt = now();

        $summary = [
            'payments_checked' => $checked,
            'results' => $results,
            'started_at' => $startedAt->toIso8601String(),
            'finished_at' => $finishedAt->toIso8601String(),
        ];

        $log->info('Payment reconciliation completed.', $summary);

        $this->newLine();
        $this->info("Payments checked: {$checked}");

        foreach ($results as $result => $count) {
            $this->line("{$result}: {$count}");
        }

        $this->info('Reconciliation process completed.');

        return self::SUCCESS;
    }
}
