<?php

namespace App\Services;

use App\FeePaymentTransaction;
use App\Http\Helpers\AppHelper;
use App\StudentFeeInvoice;
use App\StudentFeePayment;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class EthiopianPaymentGatewayService
{
    public const GATEWAYS = [
        'chapa' => 'Chapa (Telebirr / CBE / Card)',
        'telebirr' => 'Telebirr Direct',
    ];

    public function getConfig(): array
    {
        $saved = Schema::hasTable('app_metas')
            ? AppHelper::getAppSettings('payment_gateway_settings')
            : [];
        if (!is_array($saved)) {
            $saved = [];
        }

        $chapaSecret = $this->decryptOrFallback($saved['chapa_secret_key'] ?? null, config('services.chapa.secret_key'));
        $chapaWebhook = $this->decryptOrFallback($saved['chapa_webhook_secret'] ?? null, config('services.chapa.webhook_secret'));
        $telebirrAppKey = $this->decryptOrFallback($saved['telebirr_app_key'] ?? null, config('services.telebirr.app_key'));
        $telebirrWebhook = $this->decryptOrFallback($saved['telebirr_webhook_secret'] ?? null, config('services.telebirr.webhook_secret'));

        return [
            'chapa' => [
                'enabled' => !empty($saved['chapa_enabled']) || !empty(config('services.chapa.secret_key')),
                'secret_key' => $chapaSecret,
                'webhook_secret' => $chapaWebhook,
                'base_url' => rtrim((string) ($saved['chapa_base_url'] ?? config('services.chapa.base_url', 'https://api.chapa.co/v1')), '/'),
            ],
            'telebirr' => [
                'enabled' => !empty($saved['telebirr_enabled']) || (!empty(config('services.telebirr.app_id')) && !empty(config('services.telebirr.app_key'))),
                'app_id' => (string) ($saved['telebirr_app_id'] ?? config('services.telebirr.app_id')),
                'app_key' => $telebirrAppKey,
                'short_code' => (string) ($saved['telebirr_short_code'] ?? config('services.telebirr.short_code')),
                'webhook_secret' => $telebirrWebhook,
                'base_url' => rtrim((string) ($saved['telebirr_base_url'] ?? config('services.telebirr.base_url', 'https://app.ethiomobilemoney.et:2121')), '/'),
            ],
        ];
    }

    public function configuredGateways(): array
    {
        $cfg = $this->getConfig();
        $active = [];

        if (!empty($cfg['chapa']['enabled']) && !empty($cfg['chapa']['secret_key'])) {
            $active['chapa'] = self::GATEWAYS['chapa'];
        }
        if (!empty($cfg['telebirr']['enabled']) && !empty($cfg['telebirr']['app_id']) && !empty($cfg['telebirr']['app_key'])) {
            $active['telebirr'] = self::GATEWAYS['telebirr'];
        }

        return $active;
    }

    public function initializeCheckout(
        StudentFeeInvoice $invoice,
        string $gateway,
        float $amount,
        User $payer,
        string $callbackUrl,
        string $webhookUrl
    ): FeePaymentTransaction {
        $cfg = $this->getConfig();
        $gateway = strtolower(trim($gateway));
        if (!array_key_exists($gateway, self::GATEWAYS)) {
            throw new RuntimeException('Unsupported payment gateway selected.');
        }

        $active = $this->configuredGateways();
        if (!isset($active[$gateway])) {
            throw new RuntimeException(ucfirst($gateway) . ' online payment is not configured yet.');
        }

        $txRef = strtoupper($gateway) . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(8));
        $callbackUrl = str_replace('__TX_REF__', $txRef, $callbackUrl);
        $studentName = trim((string) optional($invoice->student)->name) ?: $payer->name;
        $parts = preg_split('/\s+/', $studentName, 2);
        $firstName = $parts[0] ?: 'Student';
        $lastName = $parts[1] ?? $firstName;
        $email = filter_var($payer->email, FILTER_VALIDATE_EMAIL)
            ? $payer->email
            : 'payments@school.local';

        if ($gateway === 'chapa') {
            $response = Http::withToken($cfg['chapa']['secret_key'])
                ->acceptJson()
                ->timeout(15)
                ->post($cfg['chapa']['base_url'] . '/transaction/initialize', [
                    'amount' => number_format($amount, 2, '.', ''),
                    'currency' => 'ETB',
                    'email' => $email,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'tx_ref' => $txRef,
                    'callback_url' => $webhookUrl,
                    'return_url' => $callbackUrl,
                    'customization' => [
                        'title' => Str::limit($invoice->title, 16, ''),
                        'description' => 'Invoice ' . $invoice->invoice_no,
                    ],
                ]);

            $body = $response->json();
            $checkoutUrl = $body['data']['checkout_url'] ?? null;
            if (!$response->successful() || !$checkoutUrl) {
                Log::warning('Chapa payment initialize failed.', [
                    'tx_ref' => $txRef,
                    'status' => $response->status(),
                    'body' => $body,
                ]);
                throw new RuntimeException($body['message'] ?? 'Unable to initialize Chapa payment.');
            }
        } else {
            $payload = [
                'appId' => $cfg['telebirr']['app_id'],
                'notifyUrl' => $webhookUrl,
                'outTradeNo' => $txRef,
                'receiveName' => config('app.name', 'TINISHU METTI HIGH SCHOOL'),
                'returnUrl' => $callbackUrl,
                'shortCode' => $cfg['telebirr']['short_code'],
                'subject' => 'Fee ' . $invoice->invoice_no,
                'timeoutExpress' => '30',
                'timestamp' => (string) now()->timestamp,
                'totalAmount' => number_format($amount, 2, '.', ''),
                'nonce' => Str::random(16),
            ];
            $payload['sign'] = hash_hmac('sha256', json_encode($payload), $cfg['telebirr']['app_key']);

            $response = Http::acceptJson()
                ->timeout(15)
                ->post($cfg['telebirr']['base_url'] . '/ammapi/payment/service-openup/toTradeWebPay', $payload);

            $body = $response->json();
            $checkoutUrl = $body['data']['toPayUrl'] ?? ($body['toPayUrl'] ?? null);
            if (!$response->successful() || !$checkoutUrl) {
                Log::warning('Telebirr payment initialize failed.', [
                    'tx_ref' => $txRef,
                    'status' => $response->status(),
                    'body' => $body,
                ]);
                throw new RuntimeException($body['msg'] ?? ($body['message'] ?? 'Unable to initialize Telebirr payment.'));
            }
        }

        return FeePaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'tx_ref' => $txRef,
            'gateway' => $gateway,
            'amount' => $amount,
            'currency' => 'ETB',
            'status' => 'PENDING',
            'checkout_url' => $checkoutUrl,
            'initiated_by' => $payer->id,
            'raw_payload' => json_encode($body),
        ]);
    }

    public function verifyWebhookSignature(string $gateway, Request $request): bool
    {
        $cfg = $this->getConfig();
        $gateway = strtolower(trim($gateway));
        if (!isset($cfg[$gateway])) {
            return false;
        }

        $secret = (string) ($cfg[$gateway]['webhook_secret'] ?? '');
        if ($secret === '') {
            return false;
        }

        $raw = (string) $request->getContent();
        $expected = hash_hmac('sha256', $raw, $secret);

        if ($gateway === 'chapa') {
            $provided = (string) ($request->header('Chapa-Signature') ?: $request->header('x-chapa-signature'));
        } else {
            $provided = (string) $request->header('X-Telebirr-Signature');
        }

        return $provided !== '' && hash_equals($expected, $provided);
    }

    public function verifyWithGateway(FeePaymentTransaction $tx): array
    {
        $cfg = $this->getConfig();
        if ($tx->gateway === 'chapa') {
            $secret = (string) ($cfg['chapa']['secret_key'] ?? '');
            if ($secret === '') {
                return ['paid' => false, 'reason' => 'not_configured'];
            }

            $response = Http::withToken($secret)
                ->acceptJson()
                ->timeout(15)
                ->get($cfg['chapa']['base_url'] . '/transaction/verify/' . urlencode($tx->tx_ref));

            $body = $response->json() ?: [];
            $status = strtolower((string) ($body['data']['status'] ?? ($body['status'] ?? '')));

            return [
                'paid' => $response->successful() && $status === 'success',
                'reference' => (string) ($body['data']['reference'] ?? ($body['data']['ref_id'] ?? $tx->tx_ref)),
                'payload' => $body,
            ];
        }

        return [
            'paid' => $tx->status === 'PAID',
            'reference' => (string) ($tx->gateway_reference ?: $tx->tx_ref),
            'payload' => [],
        ];
    }

    public function settlePaidTransaction(
        string $txRef,
        string $gatewayReference,
        array $payload = [],
        ?AuditLogger $auditLogger = null,
        ?RealtimeNotificationService $realtime = null,
        ?SmsNotificationService $smsService = null
    ): ?StudentFeePayment {
        $payment = DB::transaction(function () use ($txRef, $gatewayReference, $payload) {
            $tx = FeePaymentTransaction::where('tx_ref', $txRef)->lockForUpdate()->first();
            if (!$tx || $tx->status === 'PAID') {
                return null;
            }

            $invoice = StudentFeeInvoice::lockForUpdate()->findOrFail($tx->invoice_id);
            $remaining = max(0, round((float) $invoice->net_amount - (float) $invoice->paid_amount, 2));
            $credited = min((float) $tx->amount, $remaining);

            if ($credited <= 0) {
                $tx->status = 'PAID';
                $tx->gateway_reference = $gatewayReference;
                $tx->paid_at = now();
                $tx->raw_payload = json_encode($payload);
                $tx->save();

                return null;
            }

            $payment = StudentFeePayment::create([
                'invoice_id' => $invoice->id,
                'receipt_no' => $this->nextReceiptNo(),
                'amount' => $credited,
                'payment_method' => strtoupper($tx->gateway === 'telebirr' ? 'TELEBIRR' : 'CBE_TRANSFER'),
                'reference_no' => $gatewayReference ?: $tx->tx_ref,
                'paid_at' => now()->toDateString(),
                'received_by' => $tx->initiated_by,
                'notes' => 'Online payment via ' . strtoupper($tx->gateway) . ' (' . $tx->tx_ref . ')',
            ]);

            $newPaid = round((float) $invoice->paid_amount + $credited, 2);
            $invoice->paid_amount = $newPaid;
            $invoice->status = $newPaid >= (float) $invoice->net_amount ? 'PAID' : 'PARTIAL';
            $invoice->save();

            $tx->status = 'PAID';
            $tx->gateway_reference = $gatewayReference ?: $tx->tx_ref;
            $tx->paid_at = now();
            $tx->raw_payload = json_encode($payload);
            $tx->save();

            return $payment;
        });

        if ($payment) {
            ($auditLogger ?: app(AuditLogger::class))->record('fees.online_payment_settled', $payment, [
                'tx_ref' => $txRef,
                'gateway_reference' => $gatewayReference,
            ]);

            $invoice = $payment->invoice()->with('student')->first();
            if ($invoice) {
                $fallbackMsg = "Online Payment Received: ETB {$payment->amount} for {$invoice->title} (Receipt {$payment->receipt_no}).";
                $renderedMsg = app(NotificationTemplateService::class)->render('fee_payment_receipt', [
                    'student_name' => optional($invoice->student)->name ?? '',
                    'amount' => $payment->amount,
                    'invoice_title' => $invoice->title,
                    'receipt_no' => $payment->receipt_no,
                    'payment_method' => $payment->payment_method,
                ], $fallbackMsg);
                ($realtime ?: app(RealtimeNotificationService::class))->notifyStudentAndParents(
                    (int) $invoice->student_id,
                    'success',
                    $renderedMsg ?: $fallbackMsg
                );
                $sms = $smsService ?: app(SmsNotificationService::class);
                if ($sms->isConfigured() && $renderedMsg !== null) {
                    $phone = optional($invoice->student)->guardian_phone_no
                        ?: optional($invoice->student)->father_phone_no
                        ?: optional($invoice->student)->mother_phone_no
                        ?: optional($invoice->student)->phone_no;
                    $sms->send($phone, $renderedMsg);
                }
            }
        }

        return $payment;
    }

    private function decryptOrFallback(?string $encrypted, ?string $fallback): string
    {
        if (is_string($encrypted) && $encrypted !== '') {
            try {
                return (string) Crypt::decrypt($encrypted);
            } catch (\Throwable $e) {
                return (string) ($fallback ?: '');
            }
        }

        return (string) ($fallback ?: '');
    }

    private function nextReceiptNo(): string
    {
        $prefix = 'RCP-' . now()->format('Ym') . '-';
        $count = StudentFeePayment::withTrashed()->where('receipt_no', 'like', $prefix . '%')->count() + 1;

        return $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
