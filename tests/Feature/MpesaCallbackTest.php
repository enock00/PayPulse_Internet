<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\WifiPackage;
use App\Services\MpesaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MpesaCallbackTest extends TestCase
{
    use RefreshDatabase;

    private function createPayment(
        string $phone = '254700000001',
        string $merchantRequestId = 'MERCHANT-123',
        string $checkoutRequestId = 'CHECKOUT-123'
    ): Payment {
        $package = WifiPackage::create([
            'name' => 'Test Package',
            'slug' => 'test-package-' . uniqid(),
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
            'merchant_request_id' => $merchantRequestId,
            'checkout_request_id' => $checkoutRequestId,
            'status' => 'pending',
            'activation_status' => 'pending',
        ]);
    }

    private function successfulCallback(): array
    {
        return [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MERCHANT-123',
                    'CheckoutRequestID' => 'CHECKOUT-123',
                    'ResultCode' => 0,
                    'ResultDesc' => 'Payment successful.',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 10],
                            [
                                'Name' => 'MpesaReceiptNumber',
                                'Value' => 'TEST123ABC',
                            ],
                            [
                                'Name' => 'PhoneNumber',
                                'Value' => 254700000001,
                            ],
                        ],
                    ],
                ],
            ],
        ];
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

    public function test_successful_callback_marks_payment_paid_and_creates_subscription(): void
    {
        $payment = $this->createPayment();

        $queryResponse = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $response = $this->postJson(
            route('mpesa.callback'),
            $this->successfulCallback()
        );

        $response->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'mpesa_receipt_number' => 'TEST123ABC',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'payment_id' => $payment->id,
            'status' => 'pending_activation',
            'mac_address' => null,
            'starts_at' => null,
            'expires_at' => null,
        ]);

        $this->assertSame(
            1,
            Subscription::where('payment_id', $payment->id)->count()
        );
    }

    public function test_duplicate_successful_callback_does_not_create_duplicate_subscription(): void
    {
        $payment = $this->createPayment();

        $queryResponse = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $payload = $this->successfulCallback();

        // First callback.
        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        // Duplicate callback.
        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        $this->assertSame(
            1,
            Subscription::where('payment_id', $payment->id)->count()
        );
    }

    public function test_cancelled_callback_marks_payment_failed_without_creating_subscription(): void
    {
        $payment = $this->createPayment();

        $queryResponse = [
            'ResponseCode' => '0',
            'ResultCode' => '1032',
            'CheckoutRequestID' => 'CHECKOUT-123',
            'MerchantRequestID' => 'MERCHANT-123',
            'ResultDesc' => 'Request cancelled by user.',
        ];

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $payload = [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MERCHANT-123',
                    'CheckoutRequestID' => 'CHECKOUT-123',
                    'ResultCode' => 1032,
                    'ResultDesc' => 'Request cancelled by user.',
                ],
            ],
        ];

        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
            'result_code' => '1032',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_nonzero_query_response_code_does_not_mark_payment_paid(): void
    {
        $payment = $this->createPayment();

        $queryResponse = [
            'ResponseCode' => '1',
            'ResultCode' => '0',
            'CheckoutRequestID' => 'CHECKOUT-123',
            'MerchantRequestID' => 'MERCHANT-123',
        ];

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $this->postJson(
            route('mpesa.callback'),
            $this->successfulCallback()
        )->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_unverified_failure_callback_keeps_payment_pending(): void
    {
        $payment = $this->createPayment();

        $queryResponse = [
            'ResponseCode' => '1',
            'ResultCode' => '1032',
            'CheckoutRequestID' => 'CHECKOUT-123',
            'MerchantRequestID' => 'MERCHANT-123',
        ];

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $payload = [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MERCHANT-123',
                    'CheckoutRequestID' => 'CHECKOUT-123',
                    'ResultCode' => 1032,
                    'ResultDesc' => 'Request cancelled by user.',
                ],
            ],
        ];

        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_unsuccessful_callback_does_not_overwrite_paid_payment(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
        ]);

        $this->mock(MpesaService::class, function ($mock) {
            $mock->shouldNotReceive('queryStkPush');
        });

        $payload = [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MERCHANT-123',
                    'CheckoutRequestID' => 'CHECKOUT-123',
                    'ResultCode' => 1032,
                    'ResultDesc' => 'Request cancelled by user.',
                ],
            ],
        ];

        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }

    public function test_amount_mismatch_does_not_mark_payment_paid(): void
    {
        $payment = $this->createPayment();

        $queryResponse = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $payload = $this->successfulCallback();

        // Change the callback amount from KES 10 to KES 99.
        $payload['Body']['stkCallback']['CallbackMetadata']['Item'][0]['Value'] = 99;

        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_phone_number_mismatch_does_not_mark_payment_paid(): void
    {
        $payment = $this->createPayment();

        $queryResponse = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $payload = $this->successfulCallback();

        // Change the callback phone number.
        $payload['Body']['stkCallback']['CallbackMetadata']['Item'][2]['Value'] = 254711111111;

        $this->postJson(route('mpesa.callback'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }

    public function test_duplicate_mpesa_receipt_is_rejected(): void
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

        $queryResponse = $this->successfulQuery();

        $this->mock(MpesaService::class, function ($mock) use ($queryResponse) {
            $mock->shouldReceive('queryStkPush')
                ->once()
                ->andReturn($queryResponse);
        });

        $this->postJson(
            route('mpesa.callback'),
            $this->successfulCallback()
        )->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $anotherPayment->id,
            'status' => 'paid',
            'mpesa_receipt_number' => 'TEST123ABC',
        ]);

        $this->assertDatabaseMissing('subscriptions', [
            'payment_id' => $payment->id,
        ]);
    }
}
