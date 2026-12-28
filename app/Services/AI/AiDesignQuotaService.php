<?php

namespace App\Services\AI;

use App\Models\AiDesignJob;
use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AiDesignQuotaService
{
    public function lockClient(int $clientId): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'AI quota requires a database transaction.'
            );
        }

        Client::query()
            ->whereKey($clientId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function used(
        int $clientId,
        string $type
    ): int {

        return AiDesignJob::query()

            ->where('type', $type)

            ->where(
                'created_at',
                '>=',
                now()->subHours(24)
            )

            ->whereHas(
                'clientProject',
                fn (Builder $query) =>
                $query->where('client_id', $clientId)
            )

            ->count();
    }

    public function assertAllowed(
        int $clientId,
        string $type
    ): void {

        if (!array_key_exists($type, AiDesignJob::TYPES)) {
            throw new RuntimeException(
                'Invalid AI processing type.'
            );
        }

        $limit = config(
            "ai_design.limits.per_client_24h.{$type}"
        );

        if (!is_int($limit) || $limit < 0) {
            throw new RuntimeException(
                'Invalid AI quota configuration.'
            );
        }

        abort_if(
            $this->used($clientId, $type) >= $limit,
            429,
            'AI processing limit reached. Please try again later.'
        );
    }

    public function remaining(
        int $clientId,
        string $type
    ): int {

        $limit = (int) config(
            "ai_design.limits.per_client_24h.{$type}",
            0
        );

        return max(
            0,
            $limit - $this->used($clientId, $type)
        );
    }
    public function summary(int $clientId): array
    {
        $limits = [];

        foreach (array_keys(AiDesignJob::TYPES) as $type) {

            $limit = config(
                "ai_design.limits.per_client_24h.{$type}"
            );

            if (!is_int($limit) || $limit < 0) {

                throw new RuntimeException(
                    'Invalid AI quota configuration.'
                );
            }

            $used = $this->used($clientId, $type);

            $limits[$type] = [

                'limit' => $limit,

                'used' => $used,

                'remaining' => max(
                    0,
                    $limit - $used
                ),
            ];
        }

        return [

            'window_hours' => 24,

            'limits' => $limits,
        ];
    }
}
