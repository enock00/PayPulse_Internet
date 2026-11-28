<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\WifiPackage;
use App\Services\MpesaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private function createPackage(): WifiPackage
    {
        return WifiPackage::create([
            'name' => 'Test WiFi Package',
            'slug' => 'test-wifi-package',
            'price' => 50,
            'duration_minutes' => 120,
            'speed_mbps' => 10,
            'data_limit_mb' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function checkoutData(
        WifiPackage $package,
        string $token
    ): array {
        return [
            'checkout_token' => $token,
            'wifi_package_id' => $package->id,
            'phone' => '0712345678',
        ];
    }

    public function test_repeated_checkout_token_creates_only_one_payment_and_one_stk_push(): void
    {
        $package = $this->createPackage();
        $token = (string) Str::uuid();

        $mpesa = \Mockery::mock(MpesaService::class);

        $mpesa->shouldReceive('initiateStkPush')
            ->once()
            ->andReturn([
                'ResponseCode' => '0',
                'ResponseDescription' => 'Success',
            ]);

        $this->app->instance(MpesaService::class, $mpesa);

        // First checkout submission.
        $firstResponse = $this->post(
            route('customer.checkout'),
            $this->checkoutData($package, $token)
        );

        $firstResponse->assertOk()
            ->assertViewIs('customer.checkout');

        $firstPayment = Payment::firstOrFail();

        // Submit the same checkout form again.
        $secondResponse = $this->post(
            route('customer.checkout'),
            $this->checkoutData($package, $token)
        );

        $secondResponse->assertOk()
            ->assertViewIs('customer.checkout')
            ->assertViewHas(
                'payment',
                fn ($payment) => $payment->id === $firstPayment->id
            );

        // Only one payment should exist.
        $this->assertDatabaseCount('payments', 1);

        // Only one customer should exist.
        $this->assertDatabaseCount('customers', 1);
    }

    
public function test_fresh_checkout_token_is_blocked_while_previous_payment_is_pending(): void
{
    $package = $this->createPackage();

    $mpesa = \Mockery::mock(MpesaService::class);

    $mpesa->shouldReceive('initiateStkPush')
        ->once()
        ->andReturn([
            'ResponseCode' => '0',
            'ResponseDescription' => 'Success',
        ]);

    $this->app->instance(MpesaService::class, $mpesa);

    // First checkout creates a pending payment.
    $this->post(
        route('customer.checkout'),
        $this->checkoutData(
            $package,
            (string) Str::uuid()
        )
    )->assertOk();

    // Second checkout uses a different token.
    $response = $this->from('/')
        ->post(
            route('customer.checkout'),
            $this->checkoutData(
                $package,
                (string) Str::uuid()
            )
        );

    $response->assertRedirect('/')
        ->assertSessionHasErrors('phone');

    // The second payment must not be created.
    $this->assertDatabaseCount('payments', 1);

    // Both attempts belong to the same customer.
    $this->assertDatabaseCount('customers', 1);
}


public function test_new_checkout_is_allowed_after_previous_payment_fails(): void
{
    $package = $this->createPackage();

    $mpesa = \Mockery::mock(MpesaService::class);

    $mpesa->shouldReceive('initiateStkPush')
        ->twice()
        ->andReturn([
            'ResponseCode' => '0',
            'ResponseDescription' => 'Success',
        ]);

    $this->app->instance(MpesaService::class, $mpesa);

    // First checkout.
    $this->post(
        route('customer.checkout'),
        $this->checkoutData(
            $package,
            (string) Str::uuid()
        )
    )->assertOk();

    // Simulate a confirmed failed payment.
    Payment::firstOrFail()->update([
        'status' => 'failed',
    ]);

    // A new checkout should now be permitted.
    $this->post(
        route('customer.checkout'),
        $this->checkoutData(
            $package,
            (string) Str::uuid()
        )
    )->assertOk();

    $this->assertDatabaseCount('payments', 2);
    $this->assertDatabaseCount('customers', 1);
}


    public function test_checkout_token_cannot_be_reused_with_different_details(): void
    {
        $package = $this->createPackage();
        $token = (string) Str::uuid();

        $mpesa = \Mockery::mock(MpesaService::class);

        $mpesa->shouldReceive('initiateStkPush')
            ->once()
            ->andReturn([
                'ResponseCode' => '0',
                'ResponseDescription' => 'Success',
            ]);

        $this->app->instance(MpesaService::class, $mpesa);

        // Original checkout.
        $this->post(
            route('customer.checkout'),
            $this->checkoutData($package, $token)
        )->assertOk();

        // Attempt to reuse the token with another phone number.
        $response = $this->post(
            route('customer.checkout'),
            [
                'checkout_token' => $token,
                'wifi_package_id' => $package->id,
                'phone' => '0723456789',
            ]
        );

        $response->assertStatus(409);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('customers', 1);
    }
}

