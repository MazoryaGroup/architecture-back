<?php

namespace App\Services\AI;

use InvalidArgumentException;

class AiDesignUsageService
{
    public function completed(
        string $type,
        string $provider,
        ?array $usage = null
    ): array {

        if (!in_array($type, [
            'analysis',
            'image',
            'panorama',
        ], true)) {
            throw new InvalidArgumentException(
                'Invalid AI design type.'
            );
        }

        return [
            'schema_version' => 1,

            'provider' => $provider,

            'type' => $type,

            'input_tokens' => $usage['input_tokens'] ?? null,

            'output_tokens' => $usage['output_tokens'] ?? null,

            'total_tokens' => $usage['total_tokens'] ?? null,

            'completed_outputs' => 1,

            'provider_credits' => null,

            'provider_usage' => $usage,

            'recorded_at' => now()->toIso8601String(),
        ];
    }
}
