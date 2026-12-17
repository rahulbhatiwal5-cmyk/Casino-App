<?php

namespace App\Game;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends OTP text messages through the Renflair SMS API (Indian mobile numbers).
 *
 * The API key travels in the request URL, so nothing here ever logs that URL.
 */
class RenflairSms
{
    /**
     * Text the OTP to the mobile number and report whether Renflair accepted it.
     */
    public function sendOtp(string $mobile, string $code): bool
    {
        $apiKey = config('services.renflair.key');

        if (blank($apiKey)) {
            Log::error('Renflair SMS: RENFLAIR_SMS_API_KEY is not set.');

            return false;
        }

        try {
            $response = Http::timeout(10)->acceptJson()->get(config('services.renflair.url'), [
                'API' => $apiKey,
                'PHONE' => $mobile,
                'OTP' => $code,
            ]);
        } catch (ConnectionException) {
            Log::warning('Renflair SMS: could not reach the SMS server.');

            return false;
        }

        /* Renflair doesn't publish its reply format, so treat any "status" other than success as a failure. */
        $status = strtolower(trim((string) $response->json('status', 'success')));

        if ($response->failed() || ! in_array($status, ['success', 'true', '1'], true)) {
            Log::warning('Renflair SMS: OTP was not sent.', [
                'http_status' => $response->status(),
                'response' => $response->body(),
            ]);

            return false;
        }

        return true;
    }
}
