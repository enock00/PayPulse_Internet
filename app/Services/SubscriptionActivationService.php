<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SubscriptionActivationService
{
    public function __construct(
        private MikrotikService $mikrotikService
    ) {
    }

    public function activate(
        Subscription $subscription,
        string $macAddress
    ): Subscription {
        // 1. Normalize and validate the MAC address.
        $macAddress = strtoupper(
            str_replace('-', ':', trim($macAddress))
        );

        if (! preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $macAddress
        )) {
            throw ValidationException::withMessages([
                'mac_address' => 'Invalid device MAC address.',
            ]);
        }

        // 2. Prepare activation under a database lock.
        $prepared = DB::transaction(function () use ($subscription) {
            $lockedSubscription = Subscription::query()
                ->with('router')
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($lockedSubscription->payment_id);

            if ($payment->status !== 'paid') {
                throw ValidationException::withMessages([
                    'payment' => 'Payment has not been confirmed.',
                ]);
            }

            // Do not restart an existing subscription.
            if (
                $lockedSubscription->status === 'active' &&
                $lockedSubscription->starts_at &&
                $lockedSubscription->expires_at
            ) {
                return 'already_active';
            }

            if ($lockedSubscription->status !== 'pending_activation') {
                throw ValidationException::withMessages([
                    'subscription' => 'Subscription cannot be activated.',
                ]);
            }

            // Require an assigned router.
            if (! $lockedSubscription->router_id) {
                throw ValidationException::withMessages([
                    'router_id' => 'No router has been assigned to this subscription.',
                ]);
            }

            // Require an enabled router.
            if (
                ! $lockedSubscription->router ||
                ! $lockedSubscription->router->is_active
            ) {
                throw ValidationException::withMessages([
                    'router_id' => 'The assigned router is unavailable or disabled.',
                ]);
            }

            if ($payment->activation_status === 'processing') {
                throw ValidationException::withMessages([
                    'activation' => 'Activation is already being processed.',
                ]);
            }

            if ((int) $payment->duration_minutes <= 0) {
                throw ValidationException::withMessages([
                    'duration' => 'Invalid purchased package duration.',
                ]);
            }

            $payment->update([
                'activation_status' => 'processing',
                'activation_attempted_at' => now(),
            ]);

            return $lockedSubscription->router;
        });

        if ($prepared === 'already_active') {
            return $subscription->fresh();
        }

        // 3. Request authorization from the assigned router.
        try {
            $routerResult = $this->mikrotikService->authorizeDevice(
                $macAddress,
                $prepared
            );

            if (($routerResult['success'] ?? false) !== true) {
                throw new \RuntimeException(
                    $routerResult['message']
                    ?? 'Router did not confirm device authorization.'
                );
            }

            if (
                strtoupper($routerResult['mac_address'] ?? '') !==
                $macAddress
            ) {
                throw new \RuntimeException(
                    'Router authorization returned a different MAC address.'
                );
            }

            if (
                isset($routerResult['router_id']) &&
                (int) $routerResult['router_id'] !== (int) $prepared->id
            ) {
                throw new \RuntimeException(
                    'Authorization was returned for an unexpected router.'
                );
            }
        } catch (\Throwable $exception) {
            Payment::whereKey($subscription->payment_id)
                ->where('activation_status', 'processing')
                ->update([
                    'activation_status' => 'failed',
                ]);

            Log::error('Subscription activation failed.', [
                'subscription_id' => $subscription->id,
                'router_id' => $prepared->id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        // 4. Start the subscription timer after authorization.
        return DB::transaction(function () use (
            $subscription,
            $macAddress,
            $prepared
        ) {
            $lockedSubscription = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($lockedSubscription->payment_id);

            if (
                $lockedSubscription->status !== 'pending_activation' ||
                (int) $lockedSubscription->router_id !== (int) $prepared->id ||
                $payment->status !== 'paid' ||
                $payment->activation_status !== 'processing'
            ) {
                throw new \RuntimeException(
                    'Subscription activation state changed unexpectedly.'
                );
            }

            $startsAt = now();

            $expiresAt = $startsAt->copy()->addMinutes(
                (int) $payment->duration_minutes
            );

            $lockedSubscription->update([
                'mac_address' => $macAddress,
                'status' => 'active',
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
            ]);

            $payment->update([
                'activation_status' => 'active',
                'activated_at' => $startsAt,
                'expires_at' => $expiresAt,
            ]);

            return $lockedSubscription->fresh();
        });
    }
}
