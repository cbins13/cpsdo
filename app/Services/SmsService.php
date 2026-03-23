<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    protected string $apiKey;
    protected string $apiUrl;

    public function __construct()
    {
        $this->apiKey = config('services.sms.api_key');
        $this->apiUrl = config('services.sms.api_url');
    }

    /**
     * Send an SMS message to the given recipient.
     *
     * @param string $recipient Phone number in +639XXXXXXXXX format
     * @param string $message   The SMS body
     * @return bool Whether the SMS was sent successfully
     */
    public function send(string $recipient, string $message): bool
    {
        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl, [
                'recipient' => $recipient,
                'message' => $message,
            ]);

            if ($response->successful()) {
                Log::info('SMS sent successfully', ['recipient' => $this->maskPhone($recipient)]);
                return true;
            }

            Log::error('SMS sending failed', [
                'recipient' => $this->maskPhone($recipient),
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('SMS sending exception', [
                'recipient' => $this->maskPhone($recipient),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send a verification OTP code via SMS.
     */
    public function sendOtp(string $recipient, string $code): bool
    {
        return $this->send($recipient, "Your CPSDO verification code is {$code}. It expires in 10 minutes. Do not share this code.");
    }

    /**
     * Mask a phone number for logging: +639XXXXXXXXX -> +639 XXXXXX12
     */
    protected function maskPhone(string $phone): string
    {
        if (strlen($phone) < 6) {
            return '***';
        }

        return substr($phone, 0, 4) . ' ' . str_repeat('X', strlen($phone) - 6) . substr($phone, -2);
    }
}
