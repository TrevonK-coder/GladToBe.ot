<?php

namespace App\Services;

use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Http;

class MpesaDarajaService
{
    public function validateStkConfiguration(): array
    {
        $config = $this->config();

        $missing = [];
        if (! filled($config['consumer_key'] ?? null)) {
            $missing[] = 'Consumer Key';
        }
        if (! filled($config['consumer_secret'] ?? null)) {
            $missing[] = 'Consumer Secret';
        }
        if (! filled($config['shortcode'] ?? null)) {
            $missing[] = 'Business Shortcode';
        }
        if (! filled($config['passkey'] ?? null)) {
            $missing[] = 'Passkey';
        }
        if (! filled($config['callback_url'] ?? null)) {
            $missing[] = 'Callback URL';
        }

        if (! empty($missing)) {
            return [
                'success' => false,
                'message' => 'STK configuration is incomplete.',
                'details' => ['Missing: ' . implode(', ', $missing)],
            ];
        }

        if (! filter_var((string) $config['callback_url'], FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'message' => 'STK callback URL is invalid.',
                'details' => ['Set a valid callback URL.'],
            ];
        }

        $token = $this->accessTokenFromCredentials(
            (string) $config['consumer_key'],
            (string) $config['consumer_secret'],
            (string) $config['environment']
        );

        if (! $token) {
            return [
                'success' => false,
                'message' => 'STK OAuth authentication failed.',
                'details' => ['Check Consumer Key/Secret and selected environment.'],
            ];
        }

        return [
            'success' => true,
            'message' => 'STK configuration test passed.',
            'details' => ['OAuth token acquired successfully.', 'Simulation only: no STK push was sent.'],
        ];
    }

    public function validateB2cConfiguration(): array
    {
        $config = $this->b2cConfig();

        $missing = [];
        if (! filled($config['consumer_key'] ?? null)) {
            $missing[] = 'Consumer Key';
        }
        if (! filled($config['consumer_secret'] ?? null)) {
            $missing[] = 'Consumer Secret';
        }
        if (! filled($config['shortcode'] ?? null)) {
            $missing[] = 'Shortcode (PartyA)';
        }
        if (! filled($config['initiator_name'] ?? null)) {
            $missing[] = 'Initiator Name';
        }
        if (! filled($config['security_credential'] ?? null)) {
            $missing[] = 'Security Credential';
        }
        if (! filled($config['result_url'] ?? null)) {
            $missing[] = 'Result URL';
        }
        if (! filled($config['timeout_url'] ?? null)) {
            $missing[] = 'Timeout URL';
        }

        if (! empty($missing)) {
            return [
                'success' => false,
                'message' => 'B2C configuration is incomplete.',
                'details' => ['Missing: ' . implode(', ', $missing)],
            ];
        }

        if (! filter_var((string) $config['result_url'], FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'message' => 'B2C result URL is invalid.',
                'details' => ['Set a valid HTTPS result URL.'],
            ];
        }

        if (! filter_var((string) $config['timeout_url'], FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'message' => 'B2C timeout URL is invalid.',
                'details' => ['Set a valid HTTPS timeout URL.'],
            ];
        }

        $token = $this->accessTokenFromCredentials(
            (string) $config['consumer_key'],
            (string) $config['consumer_secret'],
            (string) $config['environment']
        );

        if (! $token) {
            return [
                'success' => false,
                'message' => 'B2C OAuth authentication failed.',
                'details' => ['Check B2C Consumer Key/Secret and selected environment.'],
            ];
        }

        return [
            'success' => true,
            'message' => 'B2C configuration test passed.',
            'details' => ['OAuth token acquired successfully.', 'Simulation only: no B2C payout was sent.'],
        ];
    }

    public function config(): array
    {
        return [
            'environment' => PlatformSettings::get('mpesa_environment', env('MPESA_ENVIRONMENT', 'sandbox')),
            'consumer_key' => PlatformSettings::get('mpesa_consumer_key', env('MPESA_CONSUMER_KEY')),
            'consumer_secret' => PlatformSettings::get('mpesa_consumer_secret', env('MPESA_CONSUMER_SECRET')),
            'shortcode' => PlatformSettings::get('mpesa_shortcode', env('MPESA_SHORTCODE')),
            'passkey' => PlatformSettings::get('mpesa_passkey', env('MPESA_PASSKEY')),
            'callback_url' => PlatformSettings::get('mpesa_callback_url', env('MPESA_CALLBACK_URL')),
        ];
    }

    public function enabled(): bool
    {
        $config = $this->config();

        return filled($config['consumer_key'])
            && filled($config['consumer_secret'])
            && filled($config['shortcode'])
            && filled($config['passkey']);
    }

    public function callbackUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/payments/mpesa/callback';
    }

    public function b2cConfig(): array
    {
        return [
            'environment' => PlatformSettings::get('b2c_environment', env('B2C_ENVIRONMENT', PlatformSettings::get('mpesa_environment', env('MPESA_ENVIRONMENT', 'sandbox')))),
            'consumer_key' => PlatformSettings::get('b2c_consumer_key', env('B2C_CONSUMER_KEY', PlatformSettings::get('mpesa_consumer_key', env('MPESA_CONSUMER_KEY')))),
            'consumer_secret' => PlatformSettings::get('b2c_consumer_secret', env('B2C_CONSUMER_SECRET', PlatformSettings::get('mpesa_consumer_secret', env('MPESA_CONSUMER_SECRET')))),
            'shortcode' => PlatformSettings::get('b2c_shortcode', env('B2C_SHORTCODE', PlatformSettings::get('mpesa_shortcode', env('MPESA_SHORTCODE')))),
            'initiator_name' => PlatformSettings::get('b2c_initiator_name', env('B2C_INITIATOR_NAME')),
            'security_credential' => PlatformSettings::get('b2c_security_credential', env('B2C_SECURITY_CREDENTIAL')),
            'command_id' => PlatformSettings::get('b2c_command_id', env('B2C_COMMAND_ID', 'BusinessPayment')),
            'result_url' => PlatformSettings::get('b2c_result_url', env('B2C_RESULT_URL', $this->b2cResultUrl())),
            'timeout_url' => PlatformSettings::get('b2c_timeout_url', env('B2C_TIMEOUT_URL', $this->b2cTimeoutUrl())),
        ];
    }

    public function b2cEnabled(): bool
    {
        $config = $this->b2cConfig();

        return filled($config['consumer_key'])
            && filled($config['consumer_secret'])
            && filled($config['shortcode'])
            && filled($config['initiator_name'])
            && filled($config['security_credential'])
            && filled($config['result_url'])
            && filled($config['timeout_url']);
    }

    public function b2cResultUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/payments/mpesa/b2c/result';
    }

    public function b2cTimeoutUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/payments/mpesa/b2c/timeout';
    }

    public function initiateB2cPayout(int $amount, string $phoneNumber, ?string $remarks = null, ?string $occasion = null): array
    {
        if (! $this->b2cEnabled()) {
            return [
                'success' => false,
                'error' => 'M-Pesa B2C is not fully configured. Complete B2C settings in Payment Methods.',
            ];
        }

        $config = $this->b2cConfig();
        $token = $this->accessTokenFromCredentials((string) $config['consumer_key'], (string) $config['consumer_secret'], (string) $config['environment']);

        if (! $token) {
            return [
                'success' => false,
                'error' => 'Unable to authenticate with Safaricom Daraja API for B2C.',
            ];
        }

        $phone = $this->formatPhoneNumber($phoneNumber);
        if (! $phone) {
            return [
                'success' => false,
                'error' => 'Invalid recipient phone number for B2C payout.',
            ];
        }

        $payload = [
            'InitiatorName' => (string) $config['initiator_name'],
            'SecurityCredential' => (string) $config['security_credential'],
            'CommandID' => (string) ($config['command_id'] ?: 'BusinessPayment'),
            'Amount' => max(1, $amount),
            'PartyA' => (string) $config['shortcode'],
            'PartyB' => $phone,
            'Remarks' => mb_substr((string) ($remarks ?: 'Vendor withdrawal payout'), 0, 100),
            'QueueTimeOutURL' => (string) $config['timeout_url'],
            'ResultURL' => (string) $config['result_url'],
            'Occasion' => mb_substr((string) ($occasion ?: 'VendorWithdrawal'), 0, 100),
        ];

        $url = $this->baseUrlForEnvironment((string) $config['environment']) . '/mpesa/b2c/v1/paymentrequest';

        try {
            $response = Http::withToken($token)
                ->asJson()
                ->timeout(30)
                ->post($url, $payload);

            $body = $response->json() ?? [];

            $conversationId = (string) ($body['ConversationID'] ?? '');
            $originatorConversationId = (string) ($body['OriginatorConversationID'] ?? '');
            $accepted = $response->ok() && ($conversationId !== '' || $originatorConversationId !== '');

            if (! $accepted) {
                return [
                    'success' => false,
                    'error' => (string) ($body['errorMessage'] ?? $body['ResponseDescription'] ?? 'B2C payout initiation failed.'),
                    'response' => $body,
                    'request' => $payload,
                    'http_status' => $response->status(),
                ];
            }

            return [
                'success' => true,
                'conversation_id' => $conversationId,
                'originator_conversation_id' => $originatorConversationId,
                'response' => $body,
                'request' => $payload,
                'http_status' => $response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => 'B2C request error: ' . $e->getMessage(),
                'request' => $payload,
            ];
        }
    }

    public function initiateStkPush(int $amount, string $phoneNumber, string $accountReference, string $description): array
    {
        if (! $this->enabled()) {
            return [
                'success' => false,
                'error' => 'M-Pesa Daraja is not fully configured. Add API credentials in Payment Methods settings.',
            ];
        }

        $token = $this->accessToken();

        if (! $token) {
            return [
                'success' => false,
                'error' => 'Unable to authenticate with Safaricom Daraja API.',
            ];
        }

        $config = $this->config();
        $timestamp = now()->format('YmdHis');
        $phone = $this->formatPhoneNumber($phoneNumber);

        if (! $phone) {
            return [
                'success' => false,
                'error' => 'Invalid M-Pesa phone number format.',
            ];
        }

        $password = base64_encode((string) $config['shortcode'] . (string) $config['passkey'] . $timestamp);

        $payload = [
            'BusinessShortCode' => (string) $config['shortcode'],
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => max(1, $amount),
            'PartyA' => $phone,
            'PartyB' => (string) $config['shortcode'],
            'PhoneNumber' => $phone,
            'CallBackURL' => $this->callbackUrl(),
            'AccountReference' => mb_substr($accountReference, 0, 20),
            'TransactionDesc' => mb_substr($description, 0, 40),
        ];

        $url = $this->baseUrl() . '/mpesa/stkpush/v1/processrequest';

        try {
            $response = Http::withToken($token)
                ->asJson()
                ->timeout(20)
                ->post($url, $payload);

            $body = $response->json() ?? [];

            if ($response->ok() && isset($body['CheckoutRequestID'])) {
                return [
                    'success' => true,
                    'checkout_request_id' => (string) $body['CheckoutRequestID'],
                    'merchant_request_id' => (string) ($body['MerchantRequestID'] ?? ''),
                    'response' => $body,
                    'request' => $payload,
                ];
            }

            return [
                'success' => false,
                'error' => (string) ($body['errorMessage'] ?? $body['ResponseDescription'] ?? 'M-Pesa STK push failed.'),
                'response' => $body,
                'request' => $payload,
                'http_status' => $response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => 'M-Pesa request error: ' . $e->getMessage(),
                'request' => $payload,
            ];
        }
    }

    public function formatPhoneNumber(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '254' . substr($digits, 1);
        }

        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            return $digits;
        }

        return null;
    }

    public function queryStkPush(string $checkoutRequestId): array
    {
        if (! $this->enabled()) {
            return [
                'success' => false,
                'error' => 'M-Pesa Daraja is not fully configured.',
            ];
        }

        if (trim($checkoutRequestId) === '') {
            return [
                'success' => false,
                'error' => 'Missing checkout request ID.',
            ];
        }

        $token = $this->accessToken();

        if (! $token) {
            return [
                'success' => false,
                'error' => 'Unable to authenticate with Safaricom Daraja API.',
            ];
        }

        $config = $this->config();
        $timestamp = now()->format('YmdHis');
        $password = base64_encode((string) $config['shortcode'] . (string) $config['passkey'] . $timestamp);

        $payload = [
            'BusinessShortCode' => (string) $config['shortcode'],
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ];

        $url = $this->baseUrl() . '/mpesa/stkpushquery/v1/query';

        try {
            $response = Http::withToken($token)
                ->asJson()
                ->timeout(20)
                ->post($url, $payload);

            $body = $response->json() ?? [];
            $resultCode = isset($body['ResultCode']) ? (int) $body['ResultCode'] : null;

            return [
                'success' => $response->ok() && $resultCode !== null,
                'result_code' => $resultCode,
                'result_desc' => (string) ($body['ResultDesc'] ?? $body['errorMessage'] ?? ''),
                'response' => $body,
                'request' => $payload,
                'http_status' => $response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => 'M-Pesa query error: ' . $e->getMessage(),
                'request' => $payload,
            ];
        }
    }

    private function accessToken(): ?string
    {
        $config = $this->config();

        return $this->accessTokenFromCredentials(
            (string) ($config['consumer_key'] ?? ''),
            (string) ($config['consumer_secret'] ?? ''),
            (string) ($config['environment'] ?? 'sandbox')
        );
    }

    private function accessTokenFromCredentials(string $consumerKey, string $consumerSecret, string $environment): ?string
    {
        $auth = base64_encode($consumerKey . ':' . $consumerSecret);
        $url = $this->baseUrlForEnvironment($environment) . '/oauth/v1/generate?grant_type=client_credentials';

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Basic ' . $auth,
            ])->timeout(20)->get($url);

            if (! $response->ok()) {
                return null;
            }

            return $response->json('access_token');
        } catch (\Throwable) {
            return null;
        }
    }

    private function baseUrlForEnvironment(string $environment): string
    {
        return strtolower($environment) === 'live'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    private function baseUrl(): string
    {
        $environment = (string) ($this->config()['environment'] ?? 'sandbox');

        return $this->baseUrlForEnvironment($environment);
    }
}
