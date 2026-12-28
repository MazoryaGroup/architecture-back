<?php

namespace App\Jobs;

use App\Models\AiDesignJob;
use App\Services\Billing\AiCreditService;
use App\Services\AI\DesignPromptBuilder;
use App\Services\AI\Providers\OpenAIProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;
use App\Services\AI\AiDesignUsageService;

class ProcessAiAnalysisJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 150;

    public bool $failOnTimeout = true;

    public function __construct(
        public int $designJobId
    ) {
        $this->onQueue('ai-design');
    }

    public function handle(
        DesignPromptBuilder $builder,
        OpenAIProvider $provider
    ): void {

        if ($this->designJobId < 1) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Claim Job
        |--------------------------------------------------------------------------
        |
        | Only one worker can change the status from queued to processing.
        |
        */

        $claimed = AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'analysis')
            ->where('provider', 'openai')
            ->where('status', 'queued')
            ->update([
                'status' => 'processing',
                'started_at' => now(),
                'attempts' => DB::raw('attempts + 1'),
                'error_code' => null,
                'error_message' => null,
            ]);

        if (!$claimed) {
            return;
        }

        try {

            $job = AiDesignJob::findOrFail(
                $this->designJobId
            );

            if (!app(AiCreditService::class)->hasValidReservation($job)) {

                $this->markFailed(
                    'subscription_quota_missing',
                    'A valid quota reservation is required.'
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | Build Prompt
            |--------------------------------------------------------------------------
            */

            $prompt = $builder->build(
                $job->input_snapshot
            );

            $job->update([
                'prompt' => json_encode(
                    $prompt,
                    JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_THROW_ON_ERROR
                ),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Generate AI Analysis
            |--------------------------------------------------------------------------
            */

            $response = $provider->analyze($prompt);

            /*
            |--------------------------------------------------------------------------
            | Save Result
            |--------------------------------------------------------------------------
            */

            DB::transaction(function () use ($response) {

                $job = AiDesignJob::query()
                    ->lockForUpdate()
                    ->findOrFail($this->designJobId);

                if ($job->status !== 'processing') {
                    throw new RuntimeException(
                        'AI job state changed during processing.'
                    );
                }

                $job->results()->create([
                    'type' => 'analysis',

                    'title' => 'AI Design Brief',

                    'result_data' => $response['result'],

                    'sort_order' => 0,
                ]);

                $job->update([
                    'status' => 'completed',

                    'provider_job_id' =>
                        $response['provider_job_id'],

                    'model' => $response['model'],

                    'usage_data' => app(AiDesignUsageService::class)
                        ->completed(
                            $job->type,
                            $job->provider,
                            is_array($response['usage'] ?? null)
                                ? $response['usage']
                                : null
                        ),

                    'negative_prompt' =>
                        $response['result']['negative_prompt'],

                    'completed_at' => now(),
                ]);
            });

        } catch (Throwable $exception) {

            $code = 'analysis_failed';

            $message =
                'AI analysis did not complete. Review before retrying.';

            if (
                preg_match(
                    '/^OpenAI error: HTTP (\d{3}) - ([a-zA-Z0-9_.-]{1,100})$/D',
                    $exception->getMessage(),
                    $matches
                )
            ) {
                $code = $matches[2];

                $message = sprintf(
                    'OpenAI request failed (HTTP %s).',
                    $matches[1]
                );
            }

            $this->markFailed($code, $message);

            // Do not persist sensitive provider response details.
            throw new RuntimeException(
                $message . ' Code: ' . $code
            );
        } finally {

            app(AiCreditService::class)->settleSafely($this->designJobId);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Failed Job Handler
    |--------------------------------------------------------------------------
    */

    public function failed(Throwable $exception): void
    {
        $this->markFailed(
            'queue_failed',
            'The AI queue job did not complete.'
        );

        app(AiCreditService::class)->settleSafely($this->designJobId);
    }

    private function markFailed(
        string $code,
        string $message
    ): void {

        if ($this->designJobId < 1) {
            return;
        }

        AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'analysis')
            ->where('provider', 'openai')
            ->whereIn('status', ['queued', 'processing'])
            ->update([
                'status' => 'failed',
                'error_code' => $code,
                'error_message' => $message,
                'completed_at' => now(),
            ]);
    }
}
