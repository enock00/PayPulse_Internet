<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\WifiPackage;
use App\Services\PaymentReconciliationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ReconcilePendingPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createTestCustomerAndPackage(): array
    {
        $package = WifiPackage::create([
            'name' => 'Test Package',
            'slug' => 'test-package',
            'price' => 10,
            'duration_minutes' => 60,
            'speed_mbps' => 5,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $customer = Customer::create([
            'phone' => '254700000001',
        ]);

        return [$customer, $package];
    }

    
private function createPayment(
    Customer $customer,
    WifiPackage $package,
    array $overrides = []
): Payment {
    $uniqueId = uniqid();

    return Payment::create(array_merge([
        'customer_id' => $customer->id,
        'wifi_package_id' => $package->id,
        'package_name' => $package->name,
        'reference' => 'TEST-' . $uniqueId,
        'amount' => 10,
        'duration_minutes' => 60,
        'currency' => 'KES',
        'phone_number' => '254700000001',
        'payment_method' => 'mpesa',
        'provider' => 'daraja',
        'merchant_request_id' => 'MERCHANT-' . $uniqueId,
        'checkout_request_id' => 'CHECKOUT-' . $uniqueId,
        'status' => 'pending',
        'activation_status' => 'pending',
        'reconciliation_attempts' => 0,
    ], $overrides));
}


    public function test_command_only_processes_eligible_pending_payments(): void
    {
        Carbon::setTestNow('2026-11-27 12:00:00');

        [$customer, $package] = $this->createTestCustomerAndPackage();

        // Eligible payment: 10 minutes old.
        $eligible = $this->createPayment($customer, $package);

        $eligible->forceFill([
            'created_at' => now()->subMinutes(10),
        ])->saveQuietly();

        // Too recent: only two minutes old.
        $tooYoung = $this->createPayment($customer, $package, [
            'reference' => 'TOO-YOUNG',
        ]);

        $tooYoung->forceFill([
            'created_at' => now()->subMinutes(2),
        ])->saveQuietly();

        // Retry limit reached.
        $this->createPayment($customer, $package, [
            'reference' => 'MAX-ATTEMPTS',
            'reconciliation_attempts' => 5,
        ]);

        // Reconciled too recently.
        $this->createPayment($customer, $package, [
            'reference' => 'RECENT-RETRY',
            'last_reconciled_at' => now()->subMinutes(5),
        ]);

        // Payment is no longer pending.
        $this->createPayment($customer, $package, [
            'reference' => 'ALREADY-PAID',
            'status' => 'paid',
        ]);

        // Not a Daraja payment.
        $this->createPayment($customer, $package, [
            'reference' => 'OTHER-PROVIDER',
            'provider' => 'other',
        ]);

        // Missing Daraja request IDs.
        $this->createPayment($customer, $package, [
            'reference' => 'MISSING-IDS',
            'checkout_request_id' => null,
        ]);

        $this->mock(
            PaymentReconciliationService::class,
            function ($mock) use ($eligible) {
                $mock->shouldReceive('reconcile')
                    ->once()
                    ->with(Mockery::on(
                        fn (Payment $payment) =>
                            $payment->id === $eligible->id
                    ))
                    ->andReturn('success_reported');
            }
        );

        $this->artisan('app:reconcile-pending-payments')
            ->expectsOutput('Payments checked: 1')
            ->assertExitCode(0);
    }

    public function test_command_does_nothing_when_no_payments_are_eligible(): void
    {
        Carbon::setTestNow('2026-11-27 12:00:00');

        [$customer, $package] = $this->createTestCustomerAndPackage();

        $this->createPayment($customer, $package, [
            'created_at' => now()->subMinutes(2),
        ]);

        $this->mock(
            PaymentReconciliationService::class,
            function ($mock) {
                $mock->shouldNotReceive('reconcile');
            }
        );

        $this->artisan('app:reconcile-pending-payments')
            ->expectsOutput('Payments checked: 0')
            ->assertExitCode(0);
    }
}
