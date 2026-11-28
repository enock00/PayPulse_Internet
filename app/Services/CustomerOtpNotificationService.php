<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CustomerOtpNotificationService
{
    public function send(Customer $customer, string $code): void
    {
        // Development simulator: write the OTP to the local Laravel log.
        if (app()->environment('local')) {
            Log::info('PayPulse development OTP', [
                'phone' => $customer->phone,
                'code' => $code,
            ]);

            return;
        }

        // Do not silently pretend an SMS was sent in production.
        throw new RuntimeException(
            'No production OTP delivery provider has been configured.'
        );
    }
}
