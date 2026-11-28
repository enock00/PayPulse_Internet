<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\WifiPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    /**
     * Create a customer with an active subscription.
     */
    private function createCustomerWithSubscription(): array
    {
        $this->sequence++;

        $customer = Customer::create([
            'name' => 'Test Customer ' . $this->sequence,
            'phone' => '25470000000' . $this->sequence,
            'email' => 'customer' . $this->sequence . '@example.com',
        ]);

        $package = WifiPackage::create([
            'name' => 'Daily Package ' . $this->sequence,
            'slug' => 'daily-package-' . $this->sequence,
            'price' => 50,
            'duration_minutes' => 1440,
            'speed_mbps' => 10,
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'wifi_package_id' => $package->id,
            'package_name' => $package->name,
            'reference' => 'TEST-PAYMENT-' . $this->sequence,
            'amount' => 50,
            'duration_minutes' => 1440,
            'speed_mbps' => 10,
            'phone_number' => $customer->phone,
            'status' => 'paid',
            'activation_status' => 'activated',
        ]);

        $subscription = Subscription::create([
            'customer_id' => $customer->id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $package->id,
            'mac_address' => 'AA:BB:CC:DD:EE:01',
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addDays(5),
        ]);

        return [
            'customer' => $customer,
            'package' => $package,
            'subscription' => $subscription,
        ];
    }

    /**
     * Guests cannot access subscriptions.
     */
    public function test_guest_cannot_access_customer_subscriptions(): void
    {
        $response = $this->get(
            route('customer.subscriptions.index')
        );

        $response->assertRedirect(
            route('customer.login')
        );
    }

    /**
     * Customers can view their own subscriptions.
     */
    public function test_customer_can_view_own_subscriptions(): void
    {
        $data = $this->createCustomerWithSubscription();

        $this->actingAs($data['customer'], 'customer');

        $response = $this->get(
            route('customer.subscriptions.index')
        );

        $response->assertOk();

        $response->assertSee(
            $data['package']->name
        );
    }

    /**
     * Customers cannot view another customer's subscription.
     */
    public function test_customer_cannot_view_another_customers_subscription(): void
    {
        $owner = $this->createCustomerWithSubscription();

        $otherCustomer = $this->createCustomerWithSubscription();

        $this->actingAs($otherCustomer['customer'], 'customer');

        $response = $this->get(
            route('customer.subscriptions.show', [
                'subscription' => $owner['subscription']->id,
            ])
        );

        $response->assertNotFound();
    }

    /**
     * Customers cannot change another customer's device.
     */
    public function test_customer_cannot_change_another_customers_device(): void
    {
        $owner = $this->createCustomerWithSubscription();

        $otherCustomer = $this->createCustomerWithSubscription();

        $this->actingAs($otherCustomer['customer'], 'customer');

        $response = $this->post(
            route('customer.subscriptions.device-change', [
                'subscription' => $owner['subscription']->id,
            ]),
            [
                'mac_address' => 'AA:BB:CC:DD:EE:02',
                'reason' => 'Testing subscription ownership',
            ]
        );

        $response->assertNotFound();

        $this->assertDatabaseHas('subscriptions', [
            'id' => $owner['subscription']->id,
            'mac_address' => 'AA:BB:CC:DD:EE:01',
        ]);

        $this->assertDatabaseCount(
            'subscription_device_changes',
            0
        );
    }
}
