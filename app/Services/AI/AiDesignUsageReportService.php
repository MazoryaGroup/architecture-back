<?php

namespace App\Services\AI;

use App\Models\AiDesignJob;

class AiDesignUsageReportService
{
    public function last24Hours(): array
    {
        $from = now()->subHours(24);

        $query = AiDesignJob::query()
            ->where('created_at', '>=', $from);

        $report = [
            'total' => 0,
            'completed' => 0,
            'active' => 0,
            'failed' => 0,
            'cancelled' => 0,

            'analysis' => 0,
            'image' => 0,
            'panorama' => 0,

            'openai_tokens' => null,
            'token_reported_jobs' => 0,
            'openai_completed' => 0,

            'skybox_credits' => null,
            'credit_reported_jobs' => 0,

            'costs' => [],
            'jobs_without_cost' => 0,
        ];

        foreach (
            (clone $query)
                ->select([
                    'id',
                    'type',
                    'status',
                    'provider',
                    'usage_data',
                ])
                ->lazyById(500) as $job
        ) {

            $report['total']++;

            if (in_array($job->status, [
                'queued',
                'processing',
            ], true)) {
                $report['active']++;
            }

            if ($job->status === 'failed') {
                $report['failed']++;
            }

            if ($job->status === 'cancelled') {
                $report['cancelled']++;
            }

            if ($job->status !== 'completed') {
                continue;
            }

            $report['completed']++;

            if (array_key_exists(
                $job->type,
                AiDesignJob::TYPES
            )) {
                $report[$job->type]++;
            }

            $usage = $job->usage_data ?? [];

            if ($job->provider === 'openai') {

                $report['openai_completed']++;

                $tokens = $usage['total_tokens'] ?? null;

                if (is_int($tokens) && $tokens >= 0) {

                    $report['openai_tokens'] =
                        ($report['openai_tokens'] ?? 0)
                        + $tokens;

                    $report['token_reported_jobs']++;
                }
            }

            if ($job->provider === 'skybox') {

                $credits = $usage['provider_credits'] ?? null;

                if (
                    is_numeric($credits)
                    && is_finite((float) $credits)
                    && $credits >= 0
                ) {

                    $report['skybox_credits'] =
                        ($report['skybox_credits'] ?? 0)
                        + (float) $credits;

                    $report['credit_reported_jobs']++;
                }
            }
        }

        // Calculate recorded costs separately by currency
        $costs = (clone $query)
            ->whereNotNull('cost_amount')
            ->whereNotNull('cost_currency')
            ->where('cost_currency', '<>', '')
            ->select('cost_currency')
            ->selectRaw('SUM(cost_amount) AS amount')
            ->selectRaw('COUNT(*) AS jobs_count')
            ->groupBy('cost_currency')
            ->toBase()
            ->get();

        $reportedJobs = 0;

        foreach ($costs as $cost) {

            $report['costs'][$cost->cost_currency] =
                (string) $cost->amount;

            $reportedJobs += (int) $cost->jobs_count;
        }

        $report['jobs_without_cost'] = max(
            0,
            $report['total'] - $reportedJobs
        );

        return $report;
    }
}
