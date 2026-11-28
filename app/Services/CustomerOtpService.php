<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerOtp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerOtpService
{
    private const OTP_EXPIRY_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Generate and store a new OTP for a customer.
     *
     * Returns the plain OTP so a delivery service can send it.
     * Only its hash is stored in the database.
     */
    public function generate(Customer $customer): string
    {
        return DB::transaction(function () use ($customer) {

            // Lock the customer row to help prevent simultaneous OTP requests.
            $customer = Customer::whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $latestOtp = $customer->otps()
                ->latest()
                ->first();

            // Enforce the resend cooldown.
            if (
                $latestOtp &&
                $latestOtp->sent_at &&
                $latestOtp->sent_at->gt(
                    now()->subSeconds(self::RESEND_COOLDOWN_SECONDS)
                )
            ) {
                throw ValidationException::withMessages([
                    'phone' => 'Please wait before requesting another code.',
                ]);
            }

            // Invalidate any previously unused OTP.
            $customer->otps()
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                ]);

            $code = (string) random_int(100000, 999999);

            $customer->otps()->create([
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'attempts' => 0,
                'sent_at' => now(),
            ]);

            return $code;
        });
    }

    /**
     * Verify a customer's OTP.
     */
    public function verify(Customer $customer, string $code): bool
    {
        return DB::transaction(function () use ($customer, $code) {

            $otp = $customer->otps()
                ->whereNull('consumed_at')
                ->latest()
                ->lockForUpdate()
                ->first();

            if (!$otp) {
                return false;
            }

            // Expired OTPs cannot be used.
            if ($otp->expires_at->isPast()) {
                $otp->update([
                    'consumed_at' => now(),
                ]);

                return false;
            }

            // Enforce the maximum number of attempts.
            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->update([
                    'consumed_at' => now(),
                ]);

                return false;
            }

            // Check the submitted code against the stored hash.
            if (!Hash::check($code, $otp->code_hash)) {

                $attempts = $otp->attempts + 1;

                $otp->update([
                    'attempts' => $attempts,
                    'consumed_at' => $attempts >= self::MAX_ATTEMPTS
                        ? now()
                        : null,
                ]);

                return false;
            }

            // A successful OTP can only be used once.
            $otp->update([
                'consumed_at' => now(),
            ]);

            return true;
        });
    }
}

