<?php

namespace App\Services;

use App\SmsGatewaySetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Twilio\Exceptions\TwilioException;
use Twilio\Rest\Client as TwilioClient;

class SmsNotificationService
{
    public function isConfigured(): bool
    {
        $settings = SmsGatewaySetting::find(1);

        return (bool) ($settings && $settings->enabled && $settings->account_sid && $settings->auth_token && $settings->from_number);
    }

    public function normalizeEthiopianPhone(?string $phone): ?string
    {
        $raw = preg_replace('/[\s\-\(\)]+/', '', (string) $phone);
        if ($raw === '') {
            return null;
        }

        if (strpos($raw, '+') === 0 && preg_match('/^\+[1-9][0-9]{7,14}$/', $raw)) {
            return $raw;
        }

        if (strpos($raw, '00') === 0) {
            $candidate = '+'.substr($raw, 2);
            return preg_match('/^\+[1-9][0-9]{7,14}$/', $candidate) ? $candidate : null;
        }

        if (preg_match('/^0[79][0-9]{8}$/', $raw)) {
            return '+251'.substr($raw, 1);
        }

        if (preg_match('/^251[79][0-9]{8}$/', $raw)) {
            return '+'.$raw;
        }

        return null;
    }

    public function send(?string $phone, string $message): array
    {
        $normalized = $this->normalizeEthiopianPhone($phone);
        if (!$normalized) {
            return ['sent' => false, 'reason' => 'invalid_phone'];
        }

        $settings = SmsGatewaySetting::find(1);
        if (!$settings || !$settings->enabled || !$settings->auth_token) {
            return ['sent' => false, 'reason' => 'gateway_disabled'];
        }

        if (!function_exists('curl_init')) {
            return ['sent' => false, 'reason' => 'curl_missing'];
        }

        try {
            $authToken = Crypt::decrypt($settings->auth_token);
            $client = new TwilioClient($settings->account_sid, $authToken);
            $client->messages->create($normalized, [
                'from' => $settings->from_number,
                'body' => mb_substr(trim($message), 0, 480),
            ]);

            return ['sent' => true, 'to' => $normalized];
        } catch (\Throwable $exception) {
            Log::warning('SMS delivery skipped or failed.', [
                'to' => $normalized,
                'exception' => $exception instanceof TwilioException ? $exception->getMessage() : get_class($exception),
            ]);

            return ['sent' => false, 'reason' => 'delivery_failed'];
        }
    }
}
