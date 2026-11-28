<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\WifiPackage;
use App\Services\MpesaPaymentVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MpesaPaymentVerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createPayment(
        string $phone = '254700000001',
        string $merchantId = 'MERCHANT-123',
        string $checkoutId = 'CHECKOUT-123'
    ): Payment {
        $package = WifiPackage::create([
            'name' => 'Test Package',
            'slug' => 'test-' . uniqid(),
            'price' => 10,
            'duration_minutes' => 60,
            'speed_mbps' => 5,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $customer = Customer::create([
            'phone' => $phone,
        ]);

        return Payment::create([
            'customer_id' => $customer->id,
            'wifi_package_id' => $package->id,
            'package_name' => $package->name,
            'reference' => 'TEST-' . uniqid(),
            'amount' => 10,
            'duration_minutes' => 60,
            'currency' => 'KES',
            'phone_number' => $phone,
            'payment_method' => 'mpesa',
            'provider' => 'daraja',
            'merchant_request_id' => $merchantId,
            'checkout_request_id' => $checkoutId,
            'status' => 'pending',
            'activation_status' => 'pending',
        ]);
    }

    private function makeCallbackPayload(
        int $resultCode = 0,
        int $amount = 10,
        string $receipt = 'TEST123ABC',
        string $phone = '254700000001'
    ): array {
        $data = [
            'MerchantRequestID' => 'MERCHANT-123',
            'CheckoutRequestID' => 'CHECKOUT-123',
            'ResultCode' => $resultCode,
            'ResultDesc' => 'Test result.',
        ];

        if ($resultCode === 0) {
            $data['CallbackMetadata'] = [
                'Item' => [
                    ['Name' => 'Amount', 'Value' => $amount],
                    ['Name' => 'MpesaReceiptNumber', 'Value' => $receipt],
                    ['Name' => 'PhoneNumber', 'Value' => $phone],
                ],
            ];
        }

        return ['Body' => ['stkCallback' => $data]];
    }

    private function query(
        int $resultCode = 0,
        string $checkoutId = 'CHECKOUT-123',
        string $merchantId = 'MERCHANT-123'
    ): array {
        return [
            'ResponseCode' => '0',
            'ResultCode' => (string) $resultCode,
            'CheckoutRequestID' => $checkoutId,
            'MerchantRequestID' => $merchantId,
            'ResultDesc' => 'Test result.',
        ];
    }

    public function test_verified_success_marks_payment_paid_and_creates_subscription(): void
    {
        $payment = $this->createPayment();

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(),
            $this->query()
        );

        $this->assertSame('paid', $result);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'mpesa_receipt_number' => 'TEST123ABC',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'payment_id' => $payment->id,
            'status' => 'pending_activation',
        ]);

        $this->assertSame(
            1,
            Subscription::where('payment_id', $payment->id)->count()
        );
    }

    public function test_verified_failure_marks_payment_failed(): void
    {
        $payment = $this->createPayment();

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(1032),
            $this->query(1032)
        );

        $this->assertSame('failed', $result);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
            'result_code' => '1032',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_query_response_code_must_be_zero(): void
    {
        $payment = $this->createPayment();
        $query = $this->query();
        $query['ResponseCode'] = '1';

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(),
            $query
        );

        $this->assertSame('verification_mismatch', $result);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_makeCallbackPayload_and_query_identifiers_must_match(): void
    {
        $payment = $this->createPayment();

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(),
            $this->query(0, 'WRONG-CHECKOUT')
        );

        $this->assertSame('verification_mismatch', $result);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_makeCallbackPayload_and_query_result_codes_must_match(): void
    {
        $payment = $this->createPayment();

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(1032),
            $this->query(0)
        );

        $this->assertSame('verification_mismatch', $result);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_amount_mismatch_keeps_payment_pending(): void
    {
        $payment = $this->createPayment();

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(0, 99),
            $this->query()
        );

        $this->assertSame('amount_mismatch', $result);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_phone_mismatch_keeps_payment_pending(): void
    {
        $payment = $this->createPayment();

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(0, 10, 'TEST123ABC', '254711111111'),
            $this->query()
        );

        $this->assertSame('phone_mismatch', $result);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_duplicate_receipt_is_rejected(): void
    {
        $payment = $this->createPayment();

        $anotherPayment = $this->createPayment(
            '254711111111',
            'MERCHANT-456',
            'CHECKOUT-456'
        );

        $anotherPayment->update([
            'status' => 'paid',
            'mpesa_receipt_number' => 'TEST123ABC',
        ]);

        $result = app(MpesaPaymentVerificationService::class)->finalize(
            $payment,
            $this->makeCallbackPayload(),
            $this->query()
        );

        $this->assertSame('duplicate_receipt', $result);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_repeated_successful_makeCallbackPayload_does_not_duplicate_subscription(): void
    {
        $payment = $this->createPayment();
        $service = app(MpesaPaymentVerificationService::class);

        $first = $service->finalize(
            $payment,
            $this->makeCallbackPayload(),
            $this->query()
        );

        $second = $service->finalize(
            $payment,
            $this->makeCallbackPayload(),
            $this->query()
        );

        $this->assertSame('paid', $first);
        $this->assertSame('already_paid', $second);

        $this->assertSame(
            1,
            Subscription::where('payment_id', $payment->id)->count()
        );
    }

    public function test_makeCallbackPayload_can_be_stored_without_finalizing_payment(): void
    {
        $payment = $this->createPayment();
        $service = app(MpesaPaymentVerificationService::class);

        $stored = $service->storeCallback(
            $payment,
            $this->makeCallbackPayload()
        );

        $this->assertTrue($stored);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNotEmpty(
            $payment->fresh()->metadata['daraja_callback']
        );
    }
}
