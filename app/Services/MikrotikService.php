<?php

namespace App\Services;

use App\Models\Router;

class MikrotikService
{
    /**
     * Simulate testing a router connection.
     */
    public function testConnection(): array
    {
        return [
            'mode' => 'simulation',
            'connected' => null,
            'message' => 'Simulation completed. No physical router connection was attempted.',
        ];
    }

    /**
     * Simulate authorizing a device on a router.
     */
    public function authorizeDevice(
        string $macAddress,
        ?Router $router = null
    ): array {
        if ($router && ! $router->is_active) {
            return [
                'success' => false,
                'message' => 'The assigned router is disabled.',
                'mac_address' => $macAddress,
                'router_id' => $router->id,
                'mode' => 'simulation',
            ];
        }

        return [
            'success' => true,
            'message' => 'Device authorization simulated successfully.',
            'mac_address' => $macAddress,
            'router_id' => $router?->id,
            'router_name' => $router?->name,
            'mode' => 'simulation',
        ];
    }

    /**
     * Simulate disconnecting a device from a router.
     */
    public function disconnectDevice(
        string $macAddress,
        ?Router $router = null
    ): array {
        if ($router && ! $router->is_active) {
            return [
                'success' => false,
                'message' => 'The assigned router is disabled.',
                'mac_address' => $macAddress,
                'router_id' => $router->id,
                'mode' => 'simulation',
            ];
        }

        return [
            'success' => true,
            'message' => 'Device disconnection simulated successfully.',
            'mac_address' => $macAddress,
            'router_id' => $router?->id,
            'mode' => 'simulation',
        ];
    }

    /**
     * Simulate removing a device authorization from a router.
     */
    public function removeDeviceAuthorization(
        string $macAddress,
        ?Router $router = null
    ): array {
        if ($router && ! $router->is_active) {
            return [
                'success' => false,
                'message' => 'The assigned router is disabled.',
                'mac_address' => $macAddress,
                'router_id' => $router->id,
                'mode' => 'simulation',
            ];
        }

        return [
            'success' => true,
            'message' => 'Device authorization removal simulated successfully.',
            'mac_address' => $macAddress,
            'router_id' => $router?->id,
            'mode' => 'simulation',
        ];
    }
}
