<?php

namespace App\Services;

use App\SmsGatewaySetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Twilio\Exceptions\TwilioException;
use Twilio\Rest\Client as TwilioClient;

class SmsNotificationService
{
    public const PROVIDERS = [
        'twilio' => 'Twilio (International / Global)',
        'afromessage' => 'AfroMessage (Ethiopia)',
        'custom_http' => 'Custom Ethiopian SMS API (JSON POST)',
    ];

    public function isConfigured(): bool
    {
        $settings = SmsGatewaySetting::find(1);
        if (!$settings || !$settings->enabled || !$settings->auth_token) {
            return false;
        }

        $provider = strtolower((string) ($settings->provider ?? 'twilio'));
        if ($provider === 'afromessage') {
            return (bool) ($settings->account_sid || $settings->sender_id);
        }
        if ($provider === 'custom_http') {
            return (bool) $settings->api_url;
        }

        return (bool) ($settings->account_sid && $settings->from_number);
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

        $provider = strtolower((string) ($settings->provider ?? 'twilio'));
        if ($provider === 'twilio' && !function_exists('curl_init')) {
            return ['sent' => false, 'reason' => 'curl_missing'];
        }

        $bodyText = mb_substr(trim($message), 0, 480);

        try {
            $authToken = Crypt::decrypt($settings->auth_token);

            if ($provider === 'afromessage') {
                $endpoint = trim((string) ($settings->api_url ?: 'https://api.afromessage.com/api/send'));
                $payload = [
                    'to' => $normalized,
                    'message' => $bodyText,
                ];
                if ($settings->account_sid) {
                    $payload['from'] = $settings->account_sid;
                }
                if ($settings->sender_id) {
                    $payload['sender'] = $settings->sender_id;
                }

                $response = Http::withToken($authToken)
                    ->acceptJson()
                    ->timeout(12)
                    ->post($endpoint, $payload);

                if (!$response->successful()) {
                    Log::warning('AfroMessage SMS delivery failed.', [
                        'to' => $normalized,
                        'status' => $response->status(),
                    ]);

                    return ['sent' => false, 'reason' => 'delivery_failed'];
                }

                return ['sent' => true, 'to' => $normalized, 'provider' => 'afromessage'];
            }

            if ($provider === 'custom_http') {
                $endpoint = trim((string) $settings->api_url);
                if ($endpoint === '') {
                    return ['sent' => false, 'reason' => 'gateway_disabled'];
                }

                $response = Http::withToken($authToken)
                    ->acceptJson()
                    ->timeout(12)
                    ->post($endpoint, [
                        'to' => $normalized,
                        'message' => $bodyText,
                        'sender' => $settings->sender_id ?: $settings->from_number,
                    ]);

                if (!$response->successful()) {
                    Log::warning('Custom HTTP SMS delivery failed.', [
                        'to' => $normalized,
                        'status' => $response->status(),
                    ]);

                    return ['sent' => false, 'reason' => 'delivery_failed'];
                }

                return ['sent' => true, 'to' => $normalized, 'provider' => 'custom_http'];
            }

            $client = new TwilioClient($settings->account_sid, $authToken);
            $client->messages->create($normalized, [
                'from' => $settings->from_number,
                'body' => $bodyText,
            ]);

            return ['sent' => true, 'to' => $normalized, 'provider' => 'twilio'];
        } catch (\Throwable $exception) {
            Log::warning('SMS delivery skipped or failed.', [
                'to' => $normalized,
                'exception' => $exception instanceof TwilioException ? $exception->getMessage() : get_class($exception),
            ]);

            return ['sent' => false, 'reason' => 'delivery_failed'];
        }
    }
}
