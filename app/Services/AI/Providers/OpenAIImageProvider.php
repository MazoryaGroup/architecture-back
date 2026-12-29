<?php

namespace App\Services\AI\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAIImageProvider
{
    public function generate(
        string $prompt,
        ?string $negativePrompt = null,
        ?string $referenceImageBytes = null,
        array $styleReferenceImages = []
    ): array {

        $apiKey = config('services.openai.api_key');
        $model = config('services.openai.image_model');
        $quality = config('services.openai.image_quality', 'medium');
        $size = config('services.openai.image_size', '1536x1024');

        if (blank($apiKey) || blank($model)) {
            throw new RuntimeException(
                'OpenAI image configuration is missing.'
            );
        }

        if (!in_array($quality, ['low', 'medium', 'high'], true)) {
            throw new RuntimeException(
                'Invalid image quality configuration.'
            );
        }

        if (!in_array($size, [
            '1024x1024',
            '1536x1024',
            '1024x1536',
        ], true)) {
            throw new RuntimeException(
                'Invalid image size configuration.'
            );
        }

        $finalPrompt = trim($prompt);

        if ($finalPrompt === '') {
            throw new RuntimeException(
                'Image prompt is required.'
            );
        }

        if (filled($negativePrompt)) {
            $finalPrompt .= "\n\nAvoid: " . trim($negativePrompt);
        }

        $endpoint = 'https://api.openai.com/v1/images/generations';

        $references = [];
        $totalBytes = 0;

        $addReference = static function (
            string $bytes
        ) use (
            &$references,
            &$totalBytes
        ): array {

            if (
                $bytes === ''
                || strlen($bytes) > 10 * 1024 * 1024
            ) {
                throw new RuntimeException(
                    'Invalid reference image size.'
                );
            }

            $info = @getimagesizefromstring($bytes);

            if (
                !$info
                || !in_array($info['mime'] ?? null, [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ], true)
            ) {
                throw new RuntimeException(
                    'Invalid reference image format.'
                );
            }

            $totalBytes += strlen($bytes);

            if ($totalBytes > 25 * 1024 * 1024) {
                throw new RuntimeException(
                    'Reference images exceed size limit.'
                );
            }

            $references[] = [
                'image_url' =>
                    'data:' . $info['mime']
                    . ';base64,'
                    . base64_encode($bytes),
            ];

            return $info;
        };

// تصویر اصلی محیط همیشه در موقعیت اول قرار می‌گیرد.
        if ($referenceImageBytes !== null) {

            $info = $addReference($referenceImageBytes);

            // هماهنگی جهت خروجی با تصویر اصلی
            $size = match (true) {
                $info[0] < $info[1] => '1024x1536',
                $info[0] === $info[1] => '1024x1024',
                default => '1536x1024',
            };
        }

        if (count($styleReferenceImages) > 2) {
            throw new RuntimeException(
                'Too many style reference images.'
            );
        }

        foreach ($styleReferenceImages as $bytes) {

            if (!is_string($bytes)) {
                throw new RuntimeException(
                    'Invalid style reference.'
                );
            }

            $addReference($bytes);
        }

        if ($references !== []) {

            $endpoint = 'https://api.openai.com/v1/images/edits';

            if ($referenceImageBytes !== null) {

                $instructions =
                    "Image 1 is the actual client property.\n"
                    . "Redesign this specific space while preserving "
                    . "visible fixed architecture, window and door "
                    . "locations, wall geometry and camera viewpoint.\n"
                    . "Preserve existing furniture when requested.\n";

                if ($styleReferenceImages !== []) {
                    $instructions .=
                        "Images 2 and onward are style references only. "
                        . "Use their colors, materials and aesthetic "
                        . "without copying their room geometry.\n";
                }

            } else {

                $instructions =
                    "All attached images are aesthetic references only.\n"
                    . "Create an original interior design concept "
                    . "based on the client requirements. "
                    . "Do not assume these images depict the actual property.\n";
            }

            $finalPrompt =
                $instructions
                . "\nClient design requirements:\n"
                . $finalPrompt;
        }

        if (mb_strlen($finalPrompt) > 32000) {
            throw new RuntimeException(
                'Image prompt is too long.'
            );
        }

        $payload = [
            'model' => $model,
            'prompt' => $finalPrompt,
            'size' => $size,
            'quality' => $quality,
            'n' => 1,
            'background' => 'opaque',
            'output_format' => 'jpeg',
            'output_compression' => 85,
        ];

        if ($references !== []) {

            $payload['images'] = $references;

            $payload['store'] = false;
        }

        try {

            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(30)
                ->timeout(120)
                ->withoutRedirecting()
                ->post($endpoint, $payload);

        } catch (ConnectionException $exception) {

            throw new RuntimeException(
                'OpenAI image connection failed or timed out.'
            );
        }

        if (!$response->successful()) {

            $code = $response->json('error.code');

            $code = is_string($code)
            && preg_match('/^[a-zA-Z0-9_.-]{1,100}$/', $code)
                ? $code
                : 'image_generation_failed';

            throw new RuntimeException(
                'OpenAI image error: HTTP '
                . $response->status()
                . ' - '
                . $code
            );
        }

        $encoded = $response->json('data.0.b64_json');

        if (
            !is_string($encoded)
            || $encoded === ''
            || strlen($encoded) > 32 * 1024 * 1024
        ) {
            throw new RuntimeException(
                'Invalid image response.'
            );
        }

        $bytes = base64_decode($encoded, true);

        if ($bytes === false || $bytes === '') {
            throw new RuntimeException(
                'Failed to decode generated image.'
            );
        }

        $image = @getimagesizefromstring($bytes);

        if (
            !$image
            || ($image['mime'] ?? null) !== 'image/jpeg'
        ) {
            throw new RuntimeException(
                'Generated image format is invalid.'
            );
        }

        [$expectedWidth, $expectedHeight] =
            array_map('intval', explode('x', $size));

        if (
            $image[0] !== $expectedWidth
            || $image[1] !== $expectedHeight
        ) {
            throw new RuntimeException(
                'Unexpected generated image dimensions.'
            );
        }

        return [
            'provider' => 'openai',
            'provider_job_id' => null,
            'request_id' => $response->header('x-request-id'),
            'model' => $model,
            'quality' => $quality,

            'bytes' => $bytes,
            'mime_type' => $image['mime'],
            'extension' => 'jpg',

            'width' => $image[0],
            'height' => $image[1],
            'size_bytes' => strlen($bytes),

            'usage' => $response->json('usage'),
        ];
    }
}
