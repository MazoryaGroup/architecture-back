<?php

namespace App\Services\Billing\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class ZarinpalProvider
{
    /*
    |--------------------------------------------------------------------------
    | Configuration
    |--------------------------------------------------------------------------
    */

    public function gatewayMode(): string
    {
        $mode = (string) config(
            'services.zarinpal.mode',
            'sandbox'
        );

        $this->merchantId($mode);

        return $mode;
    }

    private function baseUrl(string $mode): string
    {
        return match ($mode) {

            'sandbox' => 'https://sandbox.zarinpal.com',

            'live' => 'https://payment.zarinpal.com',

            default => throw new RuntimeException(
                'Invalid Zarinpal gateway mode.'
            ),
        };
    }

    private function merchantId(string $mode): string
    {
        if (!in_array($mode, ['sandbox', 'live'], true)) {

            throw new RuntimeException(
                'Invalid Zarinpal gateway mode.'
            );
        }

        if (
            $mode === 'sandbox'
            && !app()->environment('local', 'testing', 'staging')
        ) {

            throw new RuntimeException(
                'Sandbox payments are disabled in this environment.'
            );
        }

        if (
            $mode === 'live'
            && config('services.zarinpal.live_enabled') !== true
        ) {

            throw new RuntimeException(
                'Live payments are disabled.'
            );
        }

        $merchantId = (string) config(
            'services.zarinpal.' . $mode . '_merchant_id'
        );

        if (!Str::isUuid($merchantId)) {

            throw new RuntimeException(
                'Invalid Zarinpal merchant configuration.'
            );
        }

        return $merchantId;
    }

    public function merchantFingerprint(string $mode): string
    {
        return hash(
            'sha256',
            'zarinpal|' . $mode . '|' . $this->merchantId($mode)
        );
    }

    private function assertMerchant(
        string $mode,
        string $fingerprint
    ): string {

        if (!hash_equals(
            $this->merchantFingerprint($mode),
            $fingerprint
        )) {

            throw new RuntimeException(
                'Payment merchant configuration has changed.'
            );
        }

        return $this->merchantId($mode);
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Request
    |--------------------------------------------------------------------------
    */

    public function requestPayment(
        string $mode,
        int $amountRial,
        string $description,
        string $publicOrderId,
        string $merchantFingerprint
    ): array {

        $this->validateAmount($amountRial);

        $description = trim($description);

        if (
            $description === ''
            || mb_strlen($description) > 500
            || !Str::isUuid($publicOrderId)
        ) {

            throw new RuntimeException(
                'Invalid payment request information.'
            );
        }

        $merchantId = $this->assertMerchant(
            $mode,
            $merchantFingerprint
        );

        $callbackUrl = (string) config(
            'services.zarinpal.callback_url'
        );

        $scheme = parse_url($callbackUrl, PHP_URL_SCHEME);

        if (
            !filter_var($callbackUrl, FILTER_VALIDATE_URL)
            || !in_array($scheme, ['http', 'https'], true)
            || ($mode === 'live' && $scheme !== 'https')
        ) {

            throw new RuntimeException(
                'Invalid payment callback URL.'
            );
        }

        $response = $this->send(
            $mode,
            'request.json',
            [
                'merchant_id' => $merchantId,

                'amount' => $amountRial,

                'currency' => 'IRR',

                'description' => $description,

                'callback_url' => $callbackUrl,

                'metadata' => [
                    'order_id' => $publicOrderId,
                ],
            ]
        );

        $code = $response['code'];

        if ($code !== 100) {

            return [
                'accepted' => false,
                'code' => $code,
                'authority' => null,
                'payment_url' => null,
                'fee_rial' => null,
            ];
        }

        $authority = $response['data']['authority'] ?? '';

        if (!is_string($authority)) {

            throw new RuntimeException(
                'Invalid Zarinpal authority.'
            );
        }

        return [

            'accepted' => true,

            'code' => $code,

            'authority' => $authority,

            'payment_url' => $this->paymentUrl(
                $mode,
                $authority
            ),

            'fee_rial' => $this->normalizeFee(
                $response['data']['fee'] ?? null
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Verification
    |--------------------------------------------------------------------------
    */

    public function verifyPayment(
        string $mode,
        string $authority,
        int $amountRial,
        string $merchantFingerprint
    ): array {

        $this->validateAmount($amountRial);

        $this->validateAuthority($mode, $authority);

        $merchantId = $this->assertMerchant(
            $mode,
            $merchantFingerprint
        );

        $response = $this->send(
            $mode,
            'verify.json',
            [
                'merchant_id' => $merchantId,

                'amount' => $amountRial,

                'authority' => $authority,
            ]
        );

        $code = $response['code'];

        $verified = in_array(
            $code,
            [100, 101],
            true
        );

        $refId = null;

        if ($verified) {

            $reference = $response['data']['ref_id'] ?? null;

            if (
                (!is_int($reference) && !is_string($reference))
                || !preg_match(
                    '/^[1-9][0-9]{0,63}$/',
                    (string) $reference
                )
            ) {

                throw new RuntimeException(
                    'Verified payment is missing a valid reference ID.'
                );
            }

            $refId = (string) $reference;
        }

        return [

            'verified' => $verified,

            'already_verified' => $code === 101,

            'code' => $code,

            'ref_id' => $refId,

            'fee_rial' => $this->normalizeFee(
                $response['data']['fee'] ?? null
            ),
        ];
    }
    /*
    |--------------------------------------------------------------------------
    | Payment Inquiry
    |--------------------------------------------------------------------------
    */

    public function inquirePayment(
        string $mode,
        string $authority,
        string $merchantFingerprint
    ): array {

        $this->validateAuthority(
            $mode,
            $authority
        );

        $merchantId = $this->assertMerchant(
            $mode,
            $merchantFingerprint
        );

        $response = $this->send(
            $mode,
            'inquiry.json',
            [
                'merchant_id' => $merchantId,
                'authority' => $authority,
            ]
        );

        $code = $response['code'];

        if ($code !== 100) {

            return [
                'code' => $code,
                'status' => null,
            ];
        }

        $status = $response['data']['status'] ?? null;

        if (
            !is_string($status)
            || !in_array($status, [
                'VERIFIED',
                'PAID',
                'IN_BANK',
                'FAILED',
                'REVERSED',
            ], true)
        ) {
            throw new RuntimeException(
                'Invalid Zarinpal inquiry status.'
            );
        }

        return [
            'code' => $code,
            'status' => $status,
        ];
    }
    /*
    |--------------------------------------------------------------------------
    | Payment URL
    |--------------------------------------------------------------------------
    */

    public function paymentUrl(
        string $mode,
        string $authority
    ): string {

        $this->validateAuthority($mode, $authority);

        return $this->baseUrl($mode)
            . '/pg/StartPay/'
            . rawurlencode($authority);
    }

    private function validateAuthority(
        string $mode,
        string $authority
    ): void {

        $this->baseUrl($mode);

        $prefix = $mode === 'sandbox' ? 'S' : 'A';

        if (
            !str_starts_with($authority, $prefix)
            || !preg_match('/^[A-Za-z0-9]{36}$/', $authority)
        ) {

            throw new RuntimeException(
                'Invalid Zarinpal authority.'
            );
        }
    }

    private function validateAmount(int $amountRial): void
    {
        if ($amountRial <= 0 || $amountRial % 10 !== 0) {

            throw new RuntimeException(
                'Invalid payment amount.'
            );
        }
    }

    private function normalizeFee(mixed $fee): ?int
    {
        if (!is_int($fee) && !is_string($fee)) {
            return null;
        }

        $value = filter_var($fee, FILTER_VALIDATE_INT);

        return $value !== false && $value >= 0
            ? $value
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | HTTP Client
    |--------------------------------------------------------------------------
    */

    private function send(
        string $mode,
        string $endpoint,
        array $payload
    ): array {

        try {

            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->withoutRedirecting()
                ->post(
                    $this->baseUrl($mode)
                    . '/pg/v4/payment/'
                    . $endpoint,
                    $payload
                );

        } catch (ConnectionException $exception) {

            throw new RuntimeException(
                'Zarinpal connection failed or timed out.'
            );
        }

        if (!$response->successful()) {

            throw new RuntimeException(
                'Zarinpal HTTP error: '
                . $response->status()
            );
        }

        $json = $response->json();

        if (!is_array($json)) {

            throw new RuntimeException(
                'Invalid Zarinpal response.'
            );
        }

        $data = is_array($json['data'] ?? null)
            ? $json['data']
            : [];

        $errors = is_array($json['errors'] ?? null)
            ? $json['errors']
            : [];

        $rawCode = $data['code']
            ?? $errors['code']
            ?? null;

        $code = (is_int($rawCode) || is_string($rawCode))
            ? filter_var($rawCode, FILTER_VALIDATE_INT)
            : false;

        if ($code === false) {

            throw new RuntimeException(
                'Zarinpal response code is missing.'
            );
        }

        return [
            'code' => $code,
            'data' => $data,
        ];
    }
}
