<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAIProvider
{
    public function analyze(
        array $prompt,
        array $media = []
    ): array {
        $apiKey = config('services.openai.api_key');

        $model = config(
            'services.openai.analysis_model',
            'gpt-6.2-sol'
        );

        if (!$apiKey) {
            throw new RuntimeException(
                'OpenAI API key is not configured.'
            );
        }
        $input = $prompt['input'];

        $content = [
            [
                'type' => 'input_text',
                'text' => $prompt['input'],
            ],
        ];

        $roles = [
            'property_photos' =>
                'Actual client property photo. Use visible features '
                . 'as evidence of the existing architecture.',

            'design_references' =>
                'Design inspiration only. Use for style, materials '
                . 'and colors, not for actual property geometry.',
        ];

        $imageCount = 0;
        $totalBytes = 0;

        foreach ($roles as $group => $description) {

            foreach ($media[$group] ?? [] as $image) {

                $bytes = $image['bytes'] ?? null;

                if (
                    !is_string($bytes)
                    || $bytes === ''
                    || strlen($bytes) > 10 * 1024 * 1024
                ) {
                    throw new RuntimeException(
                        'Invalid analysis image.'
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
                    || $info['mime'] !== ($image['mime_type'] ?? null)
                ) {
                    throw new RuntimeException(
                        'Unsupported analysis image.'
                    );
                }

                $imageCount++;
                $totalBytes += strlen($bytes);

                if (
                    $imageCount > 5
                    || $totalBytes > 25 * 1024 * 1024
                ) {
                    throw new RuntimeException(
                        'Analysis media limit exceeded.'
                    );
                }

                $content[] = [
                    'type' => 'input_text',

                    'text' =>
                        'Image ' . $imageCount . ': ' . $description,
                ];

                $content[] = [
                    'type' => 'input_image',

                    'image_url' =>
                        'data:' . $info['mime']
                        . ';base64,'
                        . base64_encode($bytes),

                    'detail' => 'high',
                ];
            }
        }

        if ($imageCount > 0) {

            $input = [
                [
                    'role' => 'user',
                    'content' => $content,
                ],
            ];
        }
        /*
        |--------------------------------------------------------------------------
        | Send Request
        |--------------------------------------------------------------------------
        */

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(30)
            ->timeout(120)
            ->withoutRedirecting()
            ->post('https://api.openai.com/v1/responses', [

                'model' => $model,

                'instructions' => $prompt['instructions'],

                'input' => $input,

                'store' => false,

                'max_output_tokens' => min(
                    16000,
                    max(
                        1000,
                        (int) config(
                            'services.openai.max_output_tokens',
                            8000
                        )
                    )
                ),

                'text' => [
                    'format' => [
                        'type' => 'json_schema',

                        'name' => $prompt['schema_name'],

                        'schema' => $prompt['schema'],

                        'strict' => true,
                    ],
                ],

            ]);

        /*
        |--------------------------------------------------------------------------
        | Handle API Errors
        |--------------------------------------------------------------------------
        */

        if (!$response->successful()) {

            $code = $response->json('error.code');

            $safeCode = is_string($code)
            && preg_match('/^[a-zA-Z0-9_.-]{1,100}$/D', $code)
                ? $code
                : 'request_failed';

            throw new RuntimeException(
                'OpenAI error: HTTP '
                . $response->status()
                . ' - '
                . $safeCode
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Invalid OpenAI response.'
            );
        }

        if (($data['status'] ?? null) !== 'completed') {
            throw new RuntimeException(
                'OpenAI response did not complete.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Extract Structured Output
        |--------------------------------------------------------------------------
        */

        $output = '';

        foreach ($data['output'] ?? [] as $item) {

            if (($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ($item['content'] ?? [] as $content) {

                if (($content['type'] ?? null) === 'refusal') {
                    throw new RuntimeException(
                        'OpenAI declined the request.'
                    );
                }

                if (
                    ($content['type'] ?? null) === 'output_text'
                    && is_string($content['text'] ?? null)
                ) {
                    $output .= $content['text'];
                }
            }
        }

        if (trim($output) === '') {
            throw new RuntimeException(
                'OpenAI returned an empty result.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Decode And Validate Result
        |--------------------------------------------------------------------------
        */

        $result = json_decode(
            $output,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->validateSchema(
            $result,
            $prompt['schema']
        );

        if (empty($result['color_palette'])) {
            throw new RuntimeException(
                'The generated color palette is empty.'
            );
        }

        foreach ($result['color_palette'] as $color) {

            if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $color['hex'])) {
                throw new RuntimeException(
                    'Invalid HEX color received.'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Final Result
        |--------------------------------------------------------------------------
        */

        return [
            'provider' => 'openai',

            'provider_job_id' => $data['id'] ?? null,

            'model' => $data['model'] ?? $model,

            'usage' => $data['usage'] ?? [],

            'result' => $result,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Structured Response
    |--------------------------------------------------------------------------
    */

    private function validateSchema(
        mixed $value,
        array $schema,
        string $path = 'result'
    ): void {

        switch ($schema['type'] ?? null) {

            case 'object':

                if (!is_array($value) || array_is_list($value)) {
                    throw new RuntimeException(
                        "Invalid object: {$path}"
                    );
                }

                $properties = $schema['properties'] ?? [];

                foreach ($schema['required'] ?? [] as $key) {

                    if (!array_key_exists($key, $value)) {
                        throw new RuntimeException(
                            "Missing field: {$path}.{$key}"
                        );
                    }
                }

                foreach ($value as $key => $item) {

                    if (!array_key_exists($key, $properties)) {
                        throw new RuntimeException(
                            "Unexpected field: {$path}.{$key}"
                        );
                    }

                    $this->validateSchema(
                        $item,
                        $properties[$key],
                        "{$path}.{$key}"
                    );
                }

                break;

            case 'array':

                if (!is_array($value) || !array_is_list($value)) {
                    throw new RuntimeException(
                        "Invalid array: {$path}"
                    );
                }

                foreach ($value as $index => $item) {

                    $this->validateSchema(
                        $item,
                        $schema['items'],
                        "{$path}.{$index}"
                    );
                }

                break;

            case 'string':

                if (!is_string($value) || trim($value) === '') {
                    throw new RuntimeException(
                        "Invalid string: {$path}"
                    );
                }

                break;

            default:

                throw new RuntimeException(
                    "Unsupported schema type: {$path}"
                );
        }
    }
}
