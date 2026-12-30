<?php

namespace App\Services\Notifications;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class DunaSmsService
{
    private const ENDPOINT =
        'https://api.sms.ir/v1/send/verify';

    public function sendTemplate(
        string $mobile,
        int $templateId,
        array $parameters = []
    ): array {

        $mode = config('duna_notifications.sms.mode');

        if ($mode === 'disabled') {
            return $this->result(
                'skipped',
                null,
                'sms_disabled'
            );
        }

        if (!in_array(
            $mode,
            ['simulated', 'live'],
            true
        )) {
            return $this->result(
                'failed',
                null,
                'invalid_sms_mode'
            );
        }

        $mobile = $this->normalizeMobile($mobile);

        if (!$mobile) {
            return $this->result(
                'skipped',
                null,
                'invalid_mobile'
            );
        }

        if ($templateId <= 0) {
            return $this->result(
                'skipped',
                null,
                'missing_template'
            );
        }

        $formattedParameters = [];

        foreach ($parameters as $name => $value) {

            if (
                !is_string($name)
                || !preg_match(
                    '/^[A-Za-z][A-Za-z0-9_]{0,49}$/D',
                    $name
                )
                || (!is_string($value) && !is_int($value))
                || trim((string) $value) === ''
            ) {
                return $this->result(
                    'failed',
                    null,
                    'invalid_parameters'
                );
            }

            $formattedParameters[] = [
                'name' => $name,
                'value' => (string) $value,
            ];
        }

        if ($mode === 'simulated') {
            return $this->result('simulated');
        }

        $apiKey = config(
            'duna_notifications.sms.api_key'
        );

        if (!is_string($apiKey) || trim($apiKey) === '') {
            return $this->result(
                'failed',
                null,
                'missing_api_key'
            );
        }

        try {

            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
            ])
                ->asJson()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->withOptions([
                    'allow_redirects' => false,
                ])
                ->post(self::ENDPOINT, [
                    'mobile' => $mobile,
                    'templateId' => $templateId,
                    'parameters' => $formattedParameters,
                ]);

        } catch (ConnectionException $exception) {

            return $this->result(
                'uncertain',
                null,
                'sms_connection_error'
            );
        }

        if (!$response->successful()) {

            $code = $response->status();

            $status = $code >= 400
            && $code < 500
            && !in_array($code, [408, 409], true)
                ? 'failed'
                : 'uncertain';

            return $this->result(
                $status,
                null,
                'sms_http_' . $code
            );
        }

        $body = $response->json();

        if (!is_array($body)) {
            return $this->result(
                'uncertain',
                null,
                'invalid_provider_response'
            );
        }

        $providerStatus = data_get($body, 'status');

        if (!in_array($providerStatus, [1, '1'], true)) {

            return $this->result(
                is_numeric($providerStatus)
                    ? 'failed'
                    : 'uncertain',
                null,
                'provider_rejected'
            );
        }

        $messageId = data_get($body, 'data.messageId');

        if (
            (!is_int($messageId) && !is_string($messageId))
            || !preg_match(
                '/^[1-9][0-9]{0,59}$/D',
                (string) $messageId
            )
        ) {
            return $this->result(
                'uncertain',
                null,
                'missing_message_id'
            );
        }

        return $this->result(
            'accepted',
            (string) $messageId
        );
    }

    private function normalizeMobile(
        string $mobile
    ): ?string {

        $mobile = strtr($mobile, [
            '۰' => '0', '۱' => '1',
            '۲' => '2', '۳' => '3',
            '۴' => '4', '۵' => '5',
            '۶' => '6', '۷' => '7',
            '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1',
            '٢' => '2', '٣' => '3',
            '٤' => '4', '٥' => '5',
            '٦' => '6', '٧' => '7',
            '٨' => '8', '٩' => '9',
        ]);

        $mobile = preg_replace(
            '/[\s()-]+/u',
            '',
            $mobile
        );

        if (!$mobile || !preg_match(
                '/\A(?:\+98|0098|98|0)?(9[0-9]{9})\z/',
                $mobile,
                $matches
            )) {
            return null;
        }

        return '0' . $matches[1];
    }

    private function result(
        string $status,
        ?string $messageId = null,
        ?string $errorCode = null
    ): array {

        return [
            'status' => $status,
            'provider_message_id' => $messageId,
            'error_code' => $errorCode,
        ];
    }
}
