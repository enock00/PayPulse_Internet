<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscription;
use App\Models\WifiPackage;
use App\Services\MikrotikService;
use App\Services\SubscriptionActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubscriptionActivationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a test router.
     */
    private function createRouter(bool $isActive = true): Router
    {
        return Router::create([
            'name' => 'Test Simulation Router',
            'host' => '192.0.2.1',
            'api_port' => 8728,
            'username' => 'test_user',
            'password' => 'test_password',
            'is_active' => $isActive,
        ]);
    }

    /**
     * Create a test payment and its related customer/package.
     */
    private function createPayment(): Payment
    {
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
            'status' => 'pending',
            'activation_status' => 'pending',
        ]);
    }

    public function test_unpaid_payment_cannot_activate_subscription(): void
    {
        $payment = $this->createPayment();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'status' => 'pending_activation',
        ]);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('An unpaid payment should not activate a subscription.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment', $exception->errors());
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'pending',
            'activation_status' => 'pending',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'mac_address' => null,
            'starts_at' => null,
            'expires_at' => null,
        ]);
    }

    public function test_paid_payment_activates_subscription_and_starts_timer(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $activated = app(SubscriptionActivationService::class)->activate(
            $subscription,
            'aa-bb-cc-dd-ee-ff'
        );

        $activatedPayment = $payment->fresh();

        $this->assertSame('active', $activated->status);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $activated->mac_address);

        $this->assertNotNull($activated->starts_at);
        $this->assertNotNull($activated->expires_at);

        $expectedExpiry = $activated->starts_at->copy()->addMinutes(60);

        $this->assertTrue(
            $activated->expires_at->equalTo($expectedExpiry)
        );

        $this->assertSame('active', $activatedPayment->activation_status);
        $this->assertNotNull($activatedPayment->activated_at);
    }

    public function test_repeated_activation_does_not_restart_subscription_timer(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $service = app(SubscriptionActivationService::class);

        $firstActivation = $service->activate(
            $subscription,
            'AA:BB:CC:DD:EE:FF'
        );

        $originalStart = $firstActivation->starts_at->copy();
        $originalExpiry = $firstActivation->expires_at->copy();

        $secondActivation = $service->activate(
            $firstActivation,
            '11:22:33:44:55:66'
        );

        $this->assertTrue(
            $secondActivation->starts_at->equalTo($originalStart)
        );

        $this->assertTrue(
            $secondActivation->expires_at->equalTo($originalExpiry)
        );

        $this->assertSame(
            'AA:BB:CC:DD:EE:FF',
            $secondActivation->mac_address
        );
    }

    public function test_router_failure_does_not_start_subscription_timer(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);

        $router->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                'AA:BB:CC:DD:EE:FF',
                \Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => false,
                'mac_address' => 'AA:BB:CC:DD:EE:FF',
            ]);

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('Activation should fail when router authorization fails.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Router did not confirm device authorization.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'activation_status' => 'failed',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'mac_address' => null,
            'starts_at' => null,
            'expires_at' => null,
        ]);
    }

    public function test_invalid_mac_address_is_rejected(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);
        $router->shouldNotReceive('authorizeDevice');

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'INVALID-MAC'
            );

            $this->fail('Invalid MAC address should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('mac_address', $exception->errors());
        }

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'mac_address' => null,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'activation_status' => 'pending',
        ]);
    }

    public function test_zero_duration_payment_cannot_activate_subscription(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'duration_minutes' => 0,
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);
        $router->shouldNotReceive('authorizeDevice');

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('Zero-duration payment should not activate.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('duration', $exception->errors());
        }

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'starts_at' => null,
            'expires_at' => null,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'activation_status' => 'pending',
        ]);
    }

    public function test_subscription_cannot_be_activated_while_another_attempt_is_processing(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'activation_status' => 'processing',
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);
        $router->shouldNotReceive('authorizeDevice');

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('A processing activation should not be started again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('activation', $exception->errors());
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'activation_status' => 'processing',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'mac_address' => null,
            'starts_at' => null,
            'expires_at' => null,
        ]);
    }

    public function test_router_mac_mismatch_does_not_activate_subscription(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter();

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);

        $router->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                'AA:BB:CC:DD:EE:FF',
                \Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => true,
                'mac_address' => '11:22:33:44:55:66',
            ]);

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('A mismatched router MAC should be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Router authorization returned a different MAC address.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'activation_status' => 'failed',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'mac_address' => null,
            'starts_at' => null,
            'expires_at' => null,
        ]);
    }

    public function test_subscription_without_assigned_router_cannot_activate(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);
        $router->shouldNotReceive('authorizeDevice');

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('A subscription without a router must not activate.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('router_id', $exception->errors());
        }

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'router_id' => null,
            'mac_address' => null,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'activation_status' => 'pending',
        ]);
    }

    public function test_subscription_assigned_to_disabled_router_cannot_activate(): void
    {
        $payment = $this->createPayment();

        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $routerConfig = $this->createRouter(false);

        $subscription = Subscription::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $payment->wifi_package_id,
            'router_id' => $routerConfig->id,
            'status' => 'pending_activation',
        ]);

        $router = \Mockery::mock(MikrotikService::class);
        $router->shouldNotReceive('authorizeDevice');

        $this->app->instance(MikrotikService::class, $router);

        try {
            app(SubscriptionActivationService::class)->activate(
                $subscription,
                'AA:BB:CC:DD:EE:FF'
            );

            $this->fail('A disabled router must not activate subscriptions.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('router_id', $exception->errors());
        }

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => 'pending_activation',
            'router_id' => $routerConfig->id,
            'mac_address' => null,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'activation_status' => 'pending',
        ]);
    }
}
