<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\CustomerOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerOtpTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): Customer
    {
        return Customer::create([
            'phone' => '254712345678',
        ]);
    }

    public function test_it_generates_and_stores_a_hashed_otp(): void
    {
        $customer = $this->createCustomer();

        $service = app(CustomerOtpService::class);

        $code = $service->generate($customer);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $otp = $customer->otps()->first();

        $this->assertNotNull($otp);
        $this->assertTrue(Hash::check($code, $otp->code_hash));
        $this->assertEquals(0, $otp->attempts);
        $this->assertNull($otp->consumed_at);
    }

    public function test_it_verifies_a_correct_otp(): void
    {
        $customer = $this->createCustomer();

        $service = app(CustomerOtpService::class);

        $code = $service->generate($customer);

        $result = $service->verify($customer, $code);

        $this->assertTrue($result);
    }

    public function test_it_does_not_allow_an_otp_to_be_reused(): void
    {
        $customer = $this->createCustomer();

        $service = app(CustomerOtpService::class);

        $code = $service->generate($customer);

        $this->assertTrue($service->verify($customer, $code));

        $this->assertFalse($service->verify($customer, $code));
    }

    public function test_it_rejects_an_expired_otp(): void
    {
        $customer = $this->createCustomer();

        $service = app(CustomerOtpService::class);

        $code = $service->generate($customer);

        $customer->otps()->first()->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertFalse($service->verify($customer, $code));
    }

    public function test_it_locks_an_otp_after_five_incorrect_attempts(): void
    {
        $customer = $this->createCustomer();

        $service = app(CustomerOtpService::class);

        $code = $service->generate($customer);

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse(
                $service->verify($customer, '000000')
            );
        }

        $this->assertFalse($service->verify($customer, $code));

        $otp = $customer->otps()->first();

        $this->assertEquals(5, $otp->attempts);
        $this->assertNotNull($otp->consumed_at);
    }

    public function test_it_prevents_resending_an_otp_within_sixty_seconds(): void
    {
        $customer = $this->createCustomer();

        $service = app(CustomerOtpService::class);

        $service->generate($customer);

        $this->expectException(ValidationException::class);

        $service->generate($customer);
    }
}
