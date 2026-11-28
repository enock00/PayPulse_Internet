<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\WifiPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PaymentStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a temporary payment for testing.
     */
    private function createPayment(
        string $status = 'pending',
        ?string $resultCode = null,
        ?string $resultDescription = null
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
            'status' => $status,
            'activation_status' => 'pending',
            'result_code' => $resultCode,
            'result_description' => $resultDescription,
        ]);
    }

    /**
     * Generate a valid temporary signed payment-status URL.
     */
    private function paymentStatusUrl(Payment $payment): string
    {
        return URL::temporarySignedRoute(
            'customer.payment.status',
            now()->addMinutes(5),
            ['payment' => $payment->id]
        );
    }

    public function test_pending_payment_returns_waiting_message(): void
    {
        $payment = $this->createPayment();

        $response = $this->getJson(
            $this->paymentStatusUrl($payment)
        );

        $response->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath(
                'message',
                'Waiting for M-Pesa payment confirmation...'
            );
    }

    public function test_paid_payment_returns_success_message(): void
    {
        $payment = $this->createPayment('paid');

        $response = $this->getJson(
            $this->paymentStatusUrl($payment)
        );

        $response->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath(
                'message',
                'Payment confirmed successfully!'
            );
    }

    public function test_failed_payment_returns_failure_description(): void
    {
        $payment = $this->createPayment(
            'failed',
            '1',
            'The transaction was unsuccessful.'
        );

        $response = $this->getJson(
            $this->paymentStatusUrl($payment)
        );

        $response->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath(
                'message',
                'The transaction was unsuccessful.'
            );
    }

    public function test_cancelled_payment_returns_cancellation_message(): void
    {
        $payment = $this->createPayment(
            'failed',
            '1032',
            'Request cancelled by user.'
        );

        $response = $this->getJson(
            $this->paymentStatusUrl($payment)
        );

        $response->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath(
                'message',
                'You cancelled the M-Pesa payment prompt. Please try again if you still want WiFi access.'
            );
    }


public function test_invalid_signature_is_rejected(): void
{
    $payment = $this->createPayment();

    $validUrl = $this->paymentStatusUrl($payment);

    // Deliberately corrupt the signature.
    $tamperedUrl = str_replace(
        'signature=',
        'signature=invalid',
        $validUrl
    );

    $response = $this->get($tamperedUrl);

    $response->assertForbidden();
}

}
