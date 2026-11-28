<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MpesaService
{
    /**
     * Get a valid Daraja access token.
     */
    public function getAccessToken(): string
    {
        // Reuse a cached token if available.
        $cachedToken = Cache::get('mpesa_access_token');

        if ($cachedToken) {
            return $cachedToken;
        }

        $consumerKey = config('services.mpesa.consumer_key');
        $consumerSecret = config('services.mpesa.consumer_secret');
        $baseUrl = rtrim(config('services.mpesa.base_url', ''), '/');

        if (!$consumerKey || !$consumerSecret || !$baseUrl) {
            throw new RuntimeException(
                'M-Pesa configuration is incomplete.'
            );
        }

        // Request an OAuth access token.
        $response = Http::withBasicAuth(
            $consumerKey,
            $consumerSecret
        )
            ->acceptJson()
            ->timeout(20)
            ->get(
                $baseUrl . '/oauth/v1/generate',
                ['grant_type' => 'client_credentials']
            );

        $response->throw();

        $data = $response->json();

        $accessToken = $data['access_token'] ?? null;

        if (!$accessToken) {
            throw new RuntimeException(
                'Daraja did not return an access token.'
            );
        }

        // Cache the token slightly less than its actual lifetime.
        $expiresIn = (int) ($data['expires_in'] ?? 3600);

        Cache::put(
            'mpesa_access_token',
            $accessToken,
            now()->addSeconds(max(60, $expiresIn - 60))
        );

        return $accessToken;
    }

    /**
     * Initiate an M-Pesa STK Push request.
     */
    
public function initiateStkPush(Payment $payment): array
{
    $shortcode = config('services.mpesa.shortcode');
    $passkey = config('services.mpesa.passkey');
    $callbackUrl = config('services.mpesa.callback_url');
    $baseUrl = rtrim(config('services.mpesa.base_url', ''), '/');

    if (!$shortcode || !$passkey || !$callbackUrl || !$baseUrl) {
        throw new RuntimeException('M-Pesa STK Push configuration is incomplete.');
    }

    $amount = (int) round((float) $payment->amount);

    if ($amount < 1 || abs((float) $payment->amount - $amount) > 0.001) {
        throw new RuntimeException('The payment amount must be a positive whole number.');
    }

    $timestamp = now()->format('YmdHis');
    $password = base64_encode($shortcode . $passkey . $timestamp);
    $accessToken = $this->getAccessToken();

    $response = Http::withToken($accessToken)
        ->acceptJson()
        ->timeout(30)
        ->post($baseUrl . '/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $payment->phone_number,
            'PartyB' => $shortcode,
            'PhoneNumber' => $payment->phone_number,
            'CallBackURL' => $callbackUrl,
            'AccountReference' => 'PP' . $payment->id,
            'TransactionDesc' => 'PayPulse WiFi',
        ]);

    // HTTP/network errors remain exceptions.
    $response->throw();

    $data = $response->json();

    if (
        !is_array($data) ||
        !array_key_exists('ResponseCode', $data) ||
        !is_scalar($data['ResponseCode'])
    ) {
        throw new RuntimeException(
            'Daraja returned an invalid STK Push response.'
        );
    }

    // A valid rejection is returned to the controller.
    // It must not be treated as an accepted STK Push.
    if ((string) $data['ResponseCode'] !== '0') {
        return $data;
    }

    // An accepted request must include both request identifiers.
    if (
        empty($data['MerchantRequestID']) ||
        empty($data['CheckoutRequestID'])
    ) {
        throw new RuntimeException(
            'Daraja accepted the request but returned incomplete request identifiers.'
        );
    }

    // Save identifiers only after Daraja accepts the request.
    $payment->update([
        'merchant_request_id' => $data['MerchantRequestID'],
        'checkout_request_id' => $data['CheckoutRequestID'],
    ]);

    return $data;
}

    /**
     * Query the status of an existing STK Push request.
     */
    public function queryStkPush(Payment $payment): array
    {
        $shortcode = config('services.mpesa.shortcode');
        $passkey = config('services.mpesa.passkey');
        $baseUrl = rtrim(config('services.mpesa.base_url', ''), '/');

        if (!$shortcode || !$passkey || !$baseUrl) {
            throw new RuntimeException(
                'M-Pesa query configuration is incomplete.'
            );
        }

        if (!$payment->checkout_request_id) {
            throw new RuntimeException(
                'This payment has no CheckoutRequestID.'
            );
        }

        $timestamp = now()->format('YmdHis');

        $password = base64_encode(
            $shortcode . $passkey . $timestamp
        );

        $accessToken = $this->getAccessToken();

        // Ask Daraja for the status of the existing request.
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(30)
            ->post(
                $baseUrl . '/mpesa/stkpushquery/v1/query',
                [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $timestamp,
                    'CheckoutRequestID' => $payment->checkout_request_id,
                ]
            );

        $response->throw();

        $data = $response->json();

        // Validate the query response structure and request identity.
        if (
            !is_array($data) ||
            !isset($data['ResponseCode']) ||
            empty($data['CheckoutRequestID'])
        ) {
            throw new RuntimeException(
                'Daraja returned an invalid STK Push query response.'
            );
        }

        if (
            $data['CheckoutRequestID'] !== $payment->checkout_request_id
        ) {
            throw new RuntimeException(
                'Daraja returned a different CheckoutRequestID.'
            );
        }

        // Do not interpret ResultCode here.
        // The callback controller handles the transaction outcome.
        return $data;
    }
}

