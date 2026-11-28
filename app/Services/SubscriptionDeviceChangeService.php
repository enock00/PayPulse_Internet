<?php

namespace App\Services;

use App\Models\Router;
use App\Models\Subscription;
use App\Models\SubscriptionDeviceChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionDeviceChangeService
{
    public function __construct(
        protected MikrotikService $mikrotik
    ) {
    }

    /**
     * Change the device assigned to an active subscription.
     */
    public function changeDevice(
        Subscription $subscription,
        string $newMacAddress,
        ?string $reason = null
    ): SubscriptionDeviceChange {
        // Normalize the new MAC address.
        $newMacAddress = strtoupper(
            str_replace('-', ':', trim($newMacAddress))
        );

        // Validate MAC address format.
        if (! preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $newMacAddress
        )) {
            throw ValidationException::withMessages([
                'mac_address' => 'The new MAC address is invalid.',
            ]);
        }

        $subscriptionId = $subscription->id;

        // Validate subscription and create history record atomically.
        [$deviceChange, $router] = DB::transaction(function () use (
            $subscriptionId,
            $newMacAddress,
            $reason
        ) {
            $lockedSubscription = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscriptionId);

            // Check subscription status.
            if ($lockedSubscription->status !== 'active') {
                throw ValidationException::withMessages([
                    'subscription' => 'Only active subscriptions can change devices.',
                ]);
            }

            // Check expiration.
            if (
                ! $lockedSubscription->expires_at ||
                $lockedSubscription->expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'subscription' => 'This subscription has expired.',
                ]);
            }

            // Require an assigned router.
            if (! $lockedSubscription->router_id) {
                throw ValidationException::withMessages([
                    'router_id' => 'No router has been assigned to this subscription.',
                ]);
            }

            // Lock and retrieve the assigned router.
            $router = Router::query()
                ->lockForUpdate()
                ->find($lockedSubscription->router_id);

            if (! $router || ! $router->is_active) {
                throw ValidationException::withMessages([
                    'router_id' => 'The assigned router is unavailable or disabled.',
                ]);
            }

            // Check existing device.
            if (! $lockedSubscription->mac_address) {
                throw ValidationException::withMessages([
                    'mac_address' => 'This subscription has no assigned device.',
                ]);
            }

            $oldMacAddress = strtoupper(
                str_replace('-', ':', $lockedSubscription->mac_address)
            );

            // Prevent assigning the same device.
            if ($oldMacAddress === $newMacAddress) {
                throw ValidationException::withMessages([
                    'mac_address' => 'This device is already assigned.',
                ]);
            }

            // Prevent overlapping device changes.
            $existingChange = $lockedSubscription->deviceChanges()
                ->whereIn('status', [
                    'pending',
                    'authorized',
                    'pending_disconnect',
                    'cleanup_failed',
                ])
                ->exists();

            if ($existingChange) {
                throw ValidationException::withMessages([
                    'device' => 'Another device change is already being processed.',
                ]);
            }

            // Create the history record.
            $deviceChange = $lockedSubscription->deviceChanges()->create([
                'old_mac_address' => $oldMacAddress,
                'new_mac_address' => $newMacAddress,
                'status' => 'pending',
                'reason' => $reason,
                'requested_at' => now(),
            ]);

            return [$deviceChange, $router];
        });

        // Authorize the new device on the assigned router.
        $result = $this->mikrotik->authorizeDevice(
            $newMacAddress,
            $router
        );

        $authorizationSucceeded =
            ($result['success'] ?? false) === true &&
            strtoupper($result['mac_address'] ?? '') === $newMacAddress &&
            (
                ! isset($result['router_id']) ||
                (int) $result['router_id'] === (int) $router->id
            );

        if (! $authorizationSucceeded) {
            $deviceChange->update([
                'status' => 'failed',
                'failure_reason' => $result['message']
                    ?? 'Device authorization failed.',
                'completed_at' => now(),
            ]);

            throw ValidationException::withMessages([
                'device' => 'The new device could not be authorized.',
            ]);
        }

        // Update the subscription after authorization succeeds.
        DB::transaction(function () use (
            $deviceChange,
            $newMacAddress,
            $router
        ) {
            $lockedSubscription = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($deviceChange->subscription_id);

            $currentMacAddress = strtoupper(
                str_replace('-', ':', $lockedSubscription->mac_address ?? '')
            );

            if ($currentMacAddress !== $deviceChange->old_mac_address) {
                throw ValidationException::withMessages([
                    'device' => 'The subscription device has changed. Please try again.',
                ]);
            }

            if ((int) $lockedSubscription->router_id !== (int) $router->id) {
                throw ValidationException::withMessages([
                    'router_id' => 'The assigned router has changed. Please try again.',
                ]);
            }

            // Only update the MAC address.
            $lockedSubscription->update([
                'mac_address' => $newMacAddress,
            ]);

            $deviceChange->update([
                'status' => 'pending_disconnect',
            ]);
        });

        // Disconnect the old device from the same router.
        $disconnectResult = $this->mikrotik->disconnectDevice(
            $deviceChange->old_mac_address,
            $router
        );

        if (! ($disconnectResult['success'] ?? false)) {
            $deviceChange->update([
                'status' => 'cleanup_failed',
                'failure_reason' => 'Old device disconnection failed.',
            ]);

            return $deviceChange->fresh();
        }

        // Remove old device authorization from the same router.
        $removeResult = $this->mikrotik->removeDeviceAuthorization(
            $deviceChange->old_mac_address,
            $router
        );

        if (! ($removeResult['success'] ?? false)) {
            $deviceChange->update([
                'status' => 'cleanup_failed',
                'failure_reason' => 'Old device authorization removal failed.',
            ]);

            return $deviceChange->fresh();
        }

        // Mark the operation completed.
        $deviceChange->update([
            'status' => 'completed',
            'failure_reason' => null,
            'completed_at' => now(),
        ]);

        return $deviceChange->fresh();
    }

    /**
     * Retry cleanup after an unsuccessful old-device removal.
     */
    public function retryCleanup(
        SubscriptionDeviceChange $deviceChange
    ): SubscriptionDeviceChange {
        $deviceChange->refresh();

        if (! in_array($deviceChange->status, [
            'cleanup_failed',
            'pending_disconnect',
        ], true)) {
            throw ValidationException::withMessages([
                'device' => 'This device change does not require cleanup.',
            ]);
        }

        $subscription = Subscription::findOrFail(
            $deviceChange->subscription_id
        );

        $currentMacAddress = strtoupper(
            str_replace('-', ':', $subscription->mac_address ?? '')
        );

        if ($currentMacAddress !== $deviceChange->new_mac_address) {
            throw ValidationException::withMessages([
                'device' => 'The subscription device has changed. Cleanup cannot continue.',
            ]);
        }

        // Retrieve the router currently assigned to the subscription.
        if (! $subscription->router_id) {
            return $this->markCleanupFailed(
                $deviceChange,
                'No router is assigned to this subscription.'
            );
        }

        $router = Router::find($subscription->router_id);

        if (! $router || ! $router->is_active) {
            return $this->markCleanupFailed(
                $deviceChange,
                'The assigned router is unavailable or disabled.'
            );
        }

        return $this->cleanupOldDevice($deviceChange, $router);
    }

    /**
     * Disconnect and remove authorization for the old device.
     */
    private function cleanupOldDevice(
        SubscriptionDeviceChange $deviceChange,
        Router $router
    ): SubscriptionDeviceChange {
        $disconnect = $this->mikrotik->disconnectDevice(
            $deviceChange->old_mac_address,
            $router
        );

        if (! ($disconnect['success'] ?? false)) {
            return $this->markCleanupFailed(
                $deviceChange,
                'Old device disconnection failed.'
            );
        }

        $removal = $this->mikrotik->removeDeviceAuthorization(
            $deviceChange->old_mac_address,
            $router
        );

        if (! ($removal['success'] ?? false)) {
            return $this->markCleanupFailed(
                $deviceChange,
                'Old device authorization removal failed.'
            );
        }

        $deviceChange->update([
            'status' => 'completed',
            'failure_reason' => null,
            'completed_at' => now(),
        ]);

        return $deviceChange->fresh();
    }

    /**
     * Record a cleanup failure.
     */
    private function markCleanupFailed(
        SubscriptionDeviceChange $deviceChange,
        string $reason
    ): SubscriptionDeviceChange {
        $deviceChange->update([
            'status' => 'cleanup_failed',
            'failure_reason' => $reason,
        ]);

        return $deviceChange->fresh();
    }
}
