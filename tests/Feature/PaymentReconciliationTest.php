<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\WifiPackage;
use App\Services\MpesaService;
use App\Services\PaymentReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PaymentReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function createPayment(
        ?string $merchantRequestId = 'MERCHANT-123',
        ?string $checkoutRequestId = 'CHECKOUT-123'
    ): Payment {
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

        return Payment::create([
            'customer_id' => $customer->id,
            'wifi_package_id' => $package->id,
            'package_name' => $package->name,
            'reference' => 'TEST-' . uniqid(),
            'amount' => 10,
            'duration_minutes' => 60,
            'currency' => 'KES',
            'phone_number' => '254700000001',
            'payment_method' => 'mpesa',
            'provider' => 'daraja',
            'merchant_request_id' => $merchantRequestId,
            'checkout_request_id' => $checkoutRequestId,
            'status' => 'pending',
            'activation_status' => 'pending',
        ]);
    }

    private function successfulQuery(): array
    {
        return [
            'ResponseCode' => '0',
            'ResultCode' => '0',
            'CheckoutRequestID' => 'CHECKOUT-123',
            'MerchantRequestID' => 'MERCHANT-123',
            'ResultDesc' => 'Payment successful.',
        ];
    }

    public function test_successful_query_is_recorded_without_marking_payment_paid(): void
    {
        $payment = $this->createPayment();
        $query = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($query) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($query);
        });

        $result = app(PaymentReconciliationService::class)
            ->reconcile($payment);

        $payment->refresh();

        $this->assertSame('success_reported', $result);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(1, $payment->reconciliation_attempts);
        $this->assertNotNull($payment->last_reconciled_at);
        $this->assertSame(
            'success_reported',
            $payment->metadata['reconciliation']['status']
        );
    }

    public function test_unsuccessful_query_is_recorded_without_marking_payment_failed(): void
    {
        $payment = $this->createPayment();

        $query = [
            'ResponseCode' => '0',
            'ResultCode' => '1032',
            'CheckoutRequestID' => 'CHECKOUT-123',
            'MerchantRequestID' => 'MERCHANT-123',
            'ResultDesc' => 'Request cancelled by user.',
        ];

        $this->mock(MpesaService::class, function ($mock) use ($query) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($query);
        });

        $result = app(PaymentReconciliationService::class)
            ->reconcile($payment);

        $payment->refresh();

        $this->assertSame('failure_reported', $result);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(1, $payment->reconciliation_attempts);
        $this->assertSame(
            'failure_reported',
            $payment->metadata['reconciliation']['status']
        );
    }

    public function test_mismatched_checkout_id_is_not_trusted(): void
    {
        $payment = $this->createPayment();

        $query = $this->successfulQuery();
        $query['CheckoutRequestID'] = 'WRONG-CHECKOUT';

        $this->mock(MpesaService::class, function ($mock) use ($query) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($query);
        });

        $result = app(PaymentReconciliationService::class)
            ->reconcile($payment);

        $payment->refresh();

        $this->assertSame('unverified', $result);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(1, $payment->reconciliation_attempts);
    }

    public function test_missing_request_ids_require_manual_investigation(): void
    {
        $payment = $this->createPayment(null, null);

        $this->mock(MpesaService::class, function ($mock) {
            $mock->shouldNotReceive('queryStkPush');
        });

        $result = app(PaymentReconciliationService::class)
            ->reconcile($payment);

        $payment->refresh();

        $this->assertSame('missing_request_ids', $result);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(1, $payment->reconciliation_attempts);
        $this->assertSame(
            'manual_investigation',
            $payment->metadata['reconciliation']['status']
        );
    }

    public function test_query_exception_is_recorded_without_changing_payment_status(): void
    {
        $payment = $this->createPayment();

        $this->mock(MpesaService::class, function ($mock) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andThrow(new RuntimeException('Connection timeout.'));
        });

        $result = app(PaymentReconciliationService::class)
            ->reconcile($payment);

        $payment->refresh();

        $this->assertSame('query_error', $result);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(1, $payment->reconciliation_attempts);
        $this->assertSame(
            'query_error',
            $payment->metadata['reconciliation']['status']
        );
    }

    public function test_payment_paid_during_query_is_not_modified_by_reconciliation(): void
    {
        $payment = $this->createPayment();
        $query = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($query, $payment) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturnUsing(function () use ($query, $payment) {
                    // Simulate a callback confirming payment while
                    // the reconciliation request is in progress.
                    Payment::whereKey($payment->id)->update([
                        'status' => 'paid',
                    ]);

                    return $query;
                });
        });

        $result = app(PaymentReconciliationService::class)
            ->reconcile($payment);

        $payment->refresh();

        $this->assertSame('not_pending', $result);
        $this->assertSame('paid', $payment->status);
        $this->assertSame(0, $payment->reconciliation_attempts);
        $this->assertNull($payment->last_reconciled_at);
    }
}
