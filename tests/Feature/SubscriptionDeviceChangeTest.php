<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Subscription;
use App\Models\SubscriptionDeviceChange;
use App\Models\WifiPackage;
use App\Services\MikrotikService;
use App\Services\SubscriptionDeviceChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class SubscriptionDeviceChangeTest extends TestCase
{
    use RefreshDatabase;

    private string $oldMac = 'AA:BB:CC:DD:EE:01';

    private string $newMac = 'AA:BB:CC:DD:EE:02';

    /**
     * Create a test simulation router.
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
     * Create a realistic active subscription with an assigned router.
     */
    private function createActiveSubscription(
        array $overrides = []
    ): Subscription {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '254700000001',
            'email' => 'customer@example.com',
        ]);

        $package = WifiPackage::create([
            'name' => 'Daily Package',
            'slug' => 'daily-package',
            'price' => 50,
            'duration_minutes' => 1440,
            'speed_mbps' => 10,
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'wifi_package_id' => $package->id,
            'package_name' => $package->name,
            'reference' => 'TEST-PAYMENT-001',
            'amount' => 50,
            'duration_minutes' => 1440,
            'speed_mbps' => 10,
            'phone_number' => $customer->phone,
            'status' => 'paid',
            'activation_status' => 'activated',
        ]);

        $router = $this->createRouter();

        return Subscription::create(array_merge([
            'customer_id' => $customer->id,
            'payment_id' => $payment->id,
            'wifi_package_id' => $package->id,
            'router_id' => $router->id,
            'mac_address' => $this->oldMac,
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addDays(5),
        ], $overrides));
    }

    /**
     * Register a mocked MikroTik service.
     */
    private function mockMikrotik(): \Mockery\MockInterface
    {
        $mikrotik = Mockery::mock(MikrotikService::class);

        $this->app->instance(MikrotikService::class, $mikrotik);

        return $mikrotik;
    }

    /**
     * Successful device change.
     */
    public function test_customer_can_successfully_change_device(): void
    {
        $subscription = $this->createActiveSubscription();

        $expiryBefore = $subscription->expires_at->toDateTimeString();

        $mikrotik = $this->mockMikrotik();

        $mikrotik->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                $this->newMac,
                Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => true,
                'mac_address' => $this->newMac,
            ]);

        $mikrotik->shouldReceive('disconnectDevice')
            ->once()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(['success' => true]);

        $mikrotik->shouldReceive('removeDeviceAuthorization')
            ->once()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(['success' => true]);

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $result = $service->changeDevice(
            $subscription,
            $this->newMac,
            'Customer purchased a new phone'
        );

        $this->assertSame('completed', $result->status);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'mac_address' => $this->newMac,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('subscription_device_changes', [
            'subscription_id' => $subscription->id,
            'old_mac_address' => $this->oldMac,
            'new_mac_address' => $this->newMac,
            'status' => 'completed',
            'reason' => 'Customer purchased a new phone',
        ]);

        $this->assertEquals(
            $expiryBefore,
            $subscription->fresh()->expires_at->toDateTimeString()
        );
    }

    /**
     * Invalid MAC address must be rejected.
     */
    public function test_invalid_mac_address_is_rejected(): void
    {
        $subscription = $this->createActiveSubscription();

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        try {
            $service->changeDevice(
                $subscription,
                'INVALID-MAC'
            );

            $this->fail('Expected validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'mac_address',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount(
            'subscription_device_changes',
            0
        );
    }

    /**
     * Inactive subscriptions cannot change devices.
     */
    public function test_inactive_subscription_cannot_change_device(): void
    {
        $subscription = $this->createActiveSubscription([
            'status' => 'expired',
        ]);

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $this->expectException(ValidationException::class);

        $service->changeDevice($subscription, $this->newMac);
    }

    /**
     * Expired subscriptions cannot change devices.
     */
    public function test_expired_subscription_cannot_change_device(): void
    {
        $subscription = $this->createActiveSubscription([
            'expires_at' => now()->subDay(),
        ]);

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $this->expectException(ValidationException::class);

        $service->changeDevice($subscription, $this->newMac);
    }

    /**
     * Subscription without an assigned MAC cannot change devices.
     */
    public function test_subscription_without_mac_cannot_change_device(): void
    {
        $subscription = $this->createActiveSubscription([
            'mac_address' => null,
        ]);

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $this->expectException(ValidationException::class);

        $service->changeDevice($subscription, $this->newMac);
    }

    /**
     * The same MAC address cannot be assigned twice.
     */
    public function test_same_mac_address_is_rejected(): void
    {
        $subscription = $this->createActiveSubscription();

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $this->expectException(ValidationException::class);

        $service->changeDevice($subscription, $this->oldMac);
    }

    /**
     * Another unfinished device change blocks new requests.
     */
    public function test_existing_device_change_blocks_another_request(): void
    {
        $subscription = $this->createActiveSubscription();

        $subscription->deviceChanges()->create([
            'old_mac_address' => $this->oldMac,
            'new_mac_address' => 'AA:BB:CC:DD:EE:03',
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $this->expectException(ValidationException::class);

        $service->changeDevice($subscription, $this->newMac);
    }

    /**
     * Failed authorization must preserve the old MAC.
     */
    public function test_failed_authorization_does_not_change_subscription_mac(): void
    {
        $subscription = $this->createActiveSubscription();

        $mikrotik = $this->mockMikrotik();

        $mikrotik->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                $this->newMac,
                Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => false,
                'message' => 'Router authorization failed.',
            ]);

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        try {
            $service->changeDevice(
                $subscription,
                $this->newMac
            );

            $this->fail('Expected validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'device',
                $exception->errors()
            );
        }

        $this->assertSame(
            $this->oldMac,
            $subscription->fresh()->mac_address
        );

        $this->assertDatabaseHas('subscription_device_changes', [
            'subscription_id' => $subscription->id,
            'status' => 'failed',
        ]);
    }

    /**
     * Failed disconnection must be recorded for later cleanup.
     */
    public function test_failed_old_device_disconnection_is_recorded(): void
    {
        $subscription = $this->createActiveSubscription();

        $mikrotik = $this->mockMikrotik();

        $mikrotik->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                $this->newMac,
                Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => true,
                'mac_address' => $this->newMac,
            ]);

        $mikrotik->shouldReceive('disconnectDevice')
            ->once()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(['success' => false]);

        $mikrotik->shouldNotReceive('removeDeviceAuthorization');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $result = $service->changeDevice(
            $subscription,
            $this->newMac
        );

        $this->assertSame('cleanup_failed', $result->status);

        $this->assertSame(
            $this->newMac,
            $subscription->fresh()->mac_address
        );
    }

    /**
     * Failed authorization removal must be recorded.
     */
    public function test_failed_old_device_removal_is_recorded(): void
    {
        $subscription = $this->createActiveSubscription();

        $mikrotik = $this->mockMikrotik();

        $mikrotik->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                $this->newMac,
                Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => true,
                'mac_address' => $this->newMac,
            ]);

        $mikrotik->shouldReceive('disconnectDevice')
            ->once()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(['success' => true]);

        $mikrotik->shouldReceive('removeDeviceAuthorization')
            ->once()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(['success' => false]);

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $result = $service->changeDevice(
            $subscription,
            $this->newMac
        );

        $this->assertSame('cleanup_failed', $result->status);

        $this->assertDatabaseHas('subscription_device_changes', [
            'subscription_id' => $subscription->id,
            'status' => 'cleanup_failed',
            'failure_reason' => 'Old device authorization removal failed.',
        ]);
    }

    /**
     * Cleanup can be retried after failure.
     */
    public function test_failed_cleanup_can_be_retried(): void
    {
        $subscription = $this->createActiveSubscription();

        $mikrotik = $this->mockMikrotik();

        $mikrotik->shouldReceive('authorizeDevice')
            ->once()
            ->with(
                $this->newMac,
                Mockery::type(Router::class)
            )
            ->andReturn([
                'success' => true,
                'mac_address' => $this->newMac,
            ]);

        $mikrotik->shouldReceive('disconnectDevice')
            ->twice()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(
                ['success' => false],
                ['success' => true]
            );

        $mikrotik->shouldReceive('removeDeviceAuthorization')
            ->once()
            ->with(
                $this->oldMac,
                Mockery::type(Router::class)
            )
            ->andReturn(['success' => true]);

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        $failedChange = $service->changeDevice(
            $subscription,
            $this->newMac
        );

        $this->assertSame('cleanup_failed', $failedChange->status);

        $completedChange = $service->retryCleanup($failedChange);

        $this->assertSame('completed', $completedChange->status);

        $this->assertNotNull($completedChange->completed_at);
    }

    /**
     * A subscription without a router cannot change devices.
     */
    public function test_subscription_without_router_cannot_change_device(): void
    {
        $subscription = $this->createActiveSubscription([
            'router_id' => null,
        ]);

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        try {
            $service->changeDevice(
                $subscription,
                $this->newMac
            );

            $this->fail('A subscription without a router must not change devices.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'router_id',
                $exception->errors()
            );
        }

        $this->assertSame(
            $this->oldMac,
            $subscription->fresh()->mac_address
        );

        $this->assertDatabaseCount(
            'subscription_device_changes',
            0
        );
    }

    /**
     * A subscription assigned to a disabled router cannot change devices.
     */
    public function test_subscription_with_disabled_router_cannot_change_device(): void
    {
        $subscription = $this->createActiveSubscription();

        $subscription->router->update([
            'is_active' => false,
        ]);

        $this->mockMikrotik()
            ->shouldNotReceive('authorizeDevice');

        $service = $this->app->make(
            SubscriptionDeviceChangeService::class
        );

        try {
            $service->changeDevice(
                $subscription,
                $this->newMac
            );

            $this->fail('A disabled router must not authorize device changes.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'router_id',
                $exception->errors()
            );
        }

        $this->assertSame(
            $this->oldMac,
            $subscription->fresh()->mac_address
        );

        $this->assertDatabaseCount(
            'subscription_device_changes',
            0
        );
    }
}
