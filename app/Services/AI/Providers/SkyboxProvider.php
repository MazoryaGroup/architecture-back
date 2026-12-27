<?php

namespace App\Services\AI\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SkyboxProvider
{
    private const BASE_URL = 'https://backend.blockadelabs.com/api/v1';

    private const MAX_IMAGE_BYTES = 50 * 1024 * 1024;

    private const ALLOWED_HOSTS = [
        'blockade-platform-production.s3.amazonaws.com',
        'images.blockadelabs.com',
    ];

    /*
    |--------------------------------------------------------------------------
    | List Styles
    |--------------------------------------------------------------------------
    */

    public function listStyles(): array
    {
        $version = (int) config(
            'services.skybox.model_version', 4
        );

        if (!in_array($version, [3, 4], true)) {
            throw new RuntimeException(
                'Invalid Skybox model version.'
            );
        }

        $styles = $this->request(
            'GET',
            '/skybox/styles',
            ['model_version' => $version]
        );

        if (!array_is_list($styles)) {
            throw new RuntimeException(
                'Invalid Skybox styles response.'
            );
        }

        return $styles;
    }

    /*
    |--------------------------------------------------------------------------
    | Submit Panorama
    |--------------------------------------------------------------------------
    */

    public function submit(
        string $prompt,
        ?string $negativePrompt = null,
        ?string $referenceBytes = null
    ): array {

        $styleId = (int) config('services.skybox.style_id');
        $version = (int) config('services.skybox.model_version', 4);
        $variantId = (int) config('services.skybox.variant_id', 1);

        if ($styleId < 1) {
            throw new RuntimeException(
                'Skybox style is not configured.'
            );
        }

        $style = collect($this->listStyles())
            ->first(
                fn ($item) =>
                    (int) ($item['id'] ?? 0) === $styleId
            );

        if (
            !$style
            || (int) ($style['model_version'] ?? 0) !== $version
        ) {
            throw new RuntimeException(
                'Selected Skybox style is unavailable.'
            );
        }

        $prompt = trim($prompt);
        $negativePrompt = trim($negativePrompt ?? '');

        $promptLimit = (int) ($style['max-char'] ?? 0);
        $negativeLimit = (int) ($style['negative-text-max-char'] ?? 0);

        if (
            $prompt === ''
            || $promptLimit < 1
            || mb_strlen($prompt) > min($promptLimit, 2000)
        ) {
            throw new RuntimeException(
                'Invalid Skybox panorama prompt length.'
            );
        }

        if (
            mb_strlen($negativePrompt) > min($negativeLimit, 600)
        ) {
            throw new RuntimeException(
                'Invalid Skybox negative prompt length.'
            );
        }
        if ($referenceBytes !== null) {

            if ($version !== 4) {
                throw new RuntimeException(
                    'Image2Pano requires Skybox Model 4.'
                );
            }

            // محدودیت داخلی DUNA: 10 MB
            if (
                $referenceBytes === ''
                || strlen($referenceBytes) > 10 * 1024 * 1024
            ) {
                throw new RuntimeException(
                    'Invalid reference image size.'
                );
            }

            $referenceInfo = @getimagesizefromstring(
                $referenceBytes
            );

            if (
                !$referenceInfo
                || !in_array(
                    $referenceInfo['mime'] ?? null,
                    [
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                    ],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Invalid panorama reference image.'
                );
            }

            $payload = [

                'skybox_style_id' => $styleId,

                'prompt' => $prompt,

                'negative_text' => $negativePrompt,

                'image_to_pano_init_image' =>
                    base64_encode($referenceBytes),
            ];

            $data = $this->request(
                'POST',
                '/skybox',
                $payload
            );

            return $this->normalize(
                $data['request'] ?? $data['response'] ?? $data
            );
        }

        $payload = [
            'skybox_style_id' => $styleId,
            'prompt' => $prompt,
            'negative_text' => $negativePrompt,
            'enhance_prompt' => false,
            'max_wait' => 180,
        ];

        if ($version === 4) {

            $variant = collect($style['variants'] ?? [])
                ->first(
                    fn ($item) =>
                        (int) ($item['id'] ?? 0) === $variantId
                );

            if (!$variant) {
                throw new RuntimeException(
                    'Invalid Skybox quality variant.'
                );
            }

            $payload['variant_id'] = $variantId;
            $payload['max_wait'] = $variantId === 2 ? 240 : 120;
        }

        $data = $this->request(
            'POST',
            '/skybox',
            $payload
        );

        return $this->normalize(
            $data['request'] ?? $data['response'] ?? $data
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Get Generation Status
    |--------------------------------------------------------------------------
    */

    public function getStatus(
        string $providerJobId
    ): array {

        if (!preg_match(
            '/^[a-zA-Z0-9_-]{1,191}$/',
            $providerJobId
        )) {
            throw new RuntimeException(
                'Invalid Skybox job ID.'
            );
        }

        $data = $this->request(
            'GET',
            '/imagine/requests/obfuscated-id/'
            . rawurlencode($providerJobId)
        );

        return $this->normalize(
            $data['request'] ?? $data
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Download Panorama
    |--------------------------------------------------------------------------
    */

    public function download(array $generation): array
    {
        if (($generation['status'] ?? null) !== 'complete') {
            throw new RuntimeException(
                'Skybox generation is not complete.'
            );
        }

        $url = $generation['file_url'] ?? null;

        if (
            !is_string($url)
            || !filter_var($url, FILTER_VALIDATE_URL)
        ) {
            throw new RuntimeException(
                'Invalid Skybox image URL.'
            );
        }

        $parts = parse_url($url);

        if (
            ($parts['scheme'] ?? null) !== 'https'
            || !in_array(
                strtolower($parts['host'] ?? ''),
                self::ALLOWED_HOSTS,
                true
            )
            || isset($parts['user'])
            || isset($parts['pass'])
            || (
                isset($parts['port'])
                && $parts['port'] !== 443
            )
        ) {
            throw new RuntimeException(
                'Skybox image host is not allowed.'
            );
        }

        try {

            $response = Http::withHeaders([
                'Accept' => 'image/jpeg,image/png,image/webp',
                'Accept-Encoding' => 'identity',
            ])
                ->connectTimeout(10)
                ->timeout(60)
                ->withoutRedirecting()
                ->withOptions([
                    'stream' => true,
                    'read_timeout' => 15,
                ])
                ->get($url);

        } catch (ConnectionException $exception) {

            throw new RuntimeException(
                'Skybox image download connection failed.'
            );
        }

        $stream = $response->toPsrResponse()->getBody();

        try {

            if (!$response->successful()) {
                throw new RuntimeException(
                    'Skybox image download failed.'
                );
            }

            $length = $response->header('Content-Length');

            if (
                $length
                && ctype_digit((string) $length)
                && (int) $length > self::MAX_IMAGE_BYTES
            ) {
                throw new RuntimeException(
                    'Skybox image exceeds maximum allowed size.'
                );
            }

            $bytes = '';
            $deadline = microtime(true) + 60;

            while (!$stream->eof()) {

                if (microtime(true) > $deadline) {
                    throw new RuntimeException(
                        'Skybox image download timed out.'
                    );
                }

                $chunk = $stream->read(65536);

                if ($chunk === '' && !$stream->eof()) {
                    throw new RuntimeException(
                        'Skybox image stream interrupted.'
                    );
                }

                if (
                    strlen($bytes) + strlen($chunk)
                    > self::MAX_IMAGE_BYTES
                ) {
                    throw new RuntimeException(
                        'Skybox image exceeds maximum allowed size.'
                    );
                }

                $bytes .= $chunk;
            }

        } finally {

            $stream->close();
        }

        $image = @getimagesizefromstring($bytes);

        if (!$image) {
            throw new RuntimeException(
                'Invalid Skybox image.'
            );
        }

        $extension = match ($image['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new RuntimeException(
                'Unsupported Skybox image format.'
            ),
        };

        $width = $image[0];
        $height = $image[1];

        if (
            $width !== $height * 2
            || $width < 1024
            || $width > 8192
        ) {
            throw new RuntimeException(
                'Invalid equirectangular panorama dimensions.'
            );
        }

        return [
            'provider' => 'skybox',
            'provider_job_id' => $generation['provider_job_id'] ?? null,
            'model' => $generation['model'] ?? null,
            'bytes' => $bytes,
            'mime_type' => $image['mime'],
            'extension' => $extension,
            'width' => $width,
            'height' => $height,
            'size_bytes' => strlen($bytes),
            'usage' => null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Response
    |--------------------------------------------------------------------------
    */

    private function normalize(array $data): array
    {
        $id = $data['obfuscated_id'] ?? null;

        if (
            !is_string($id)
            || !preg_match('/^[a-zA-Z0-9_-]{1,191}$/', $id)
        ) {
            throw new RuntimeException(
                'Skybox response is missing job ID.'
            );
        }

        return [
            'provider' => 'skybox',
            'provider_job_id' => $id,
            'provider_request_id' => $data['id'] ?? null,
            'status' => $data['status'] ?? 'unknown',
            'model' => $data['model'] ?? null,
            'style_id' => $data['skybox_style_id'] ?? null,
            'style_name' => $data['skybox_style_name'] ?? null,
            'variant_id' => $data['variant_id'] ?? null,
            'queue_position' => $data['queue_position'] ?? null,
            'file_url' => $data['file_url'] ?? null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | API Request
    |--------------------------------------------------------------------------
    */

    private function request(
        string $method,
        string $path,
        array $payload = []
    ): array {

        $apiKey = config('services.skybox.api_key');

        if (blank($apiKey)) {
            throw new RuntimeException(
                'Skybox API key is missing.'
            );
        }

        try {

            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
            ])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->withoutRedirecting()
                ->send(
                    $method,
                    self::BASE_URL . $path,
                    $method === 'GET'
                        ? ['query' => $payload]
                        : ['json' => $payload]
                );

        } catch (ConnectionException $exception) {

            throw new RuntimeException(
                'Skybox connection failed or timed out.'
            );
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Skybox API error: HTTP '
                . $response->status()
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Invalid Skybox API response.'
            );
        }

        return $data;
    }
}
