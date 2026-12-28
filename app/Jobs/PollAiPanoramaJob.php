<?php

namespace App\Jobs;

use App\Models\AiDesignJob;
use App\Services\Billing\AiCreditService;
use App\Services\AI\AiDesignStorage;
use App\Services\AI\Providers\SkyboxProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Throwable;


class PollAiPanoramaJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public int $uniqueFor = 300;

    public bool $failOnTimeout = true;

    public function __construct(
        public int $designJobId
    ) {
        $this->onQueue('ai-design-poll');
    }

    public function uniqueId(): string
    {
        return 'skybox-poll:' . $this->designJobId;
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->uniqueId()))
                ->dontRelease()
                ->expireAfter(150),
        ];
    }

    public function handle(
        SkyboxProvider $provider,
        AiDesignStorage $storage
    ): void {

        $job = $this->findProcessingJob();

        if (!$job) {
            return;
        }

        try {

            $generation = $provider->getStatus(
                $job->provider_job_id
            );

            // نگهداری آخرین شناسه معتبر Skybox
            $job->update([
                'provider_job_id' =>
                    $generation['provider_job_id'],

                'model' => $generation['model']
                    ?? $job->model,
            ]);

            $status = $generation['status'];

            // تولید هنوز در حال انجام است
            if (in_array($status, [
                'pending',
                'dispatched',
                'processing',
            ], true)) {

                if ($this->expired($job)) {

                    $this->markFailed(
                        'skybox_poll_timeout',
                        'Panorama processing timed out.'
                    );
                }

                return;
            }

            if ($status === 'error') {

                $this->markFailed(
                    'skybox_generation_failed',
                    'Skybox panorama generation failed.'
                );

                return;
            }

            if ($status === 'abort') {

                $this->findProcessingJob()?->update([
                    'status' => 'cancelled',
                    'error_code' => 'skybox_aborted',
                    'completed_at' => now(),
                ]);

                return;
            }

            if ($status === 'complete') {

                $image = $provider->download(
                    $generation
                );

                $storage->complete(
                    $job->id,
                    $image
                );

                return;
            }

            $this->retryOrFail();

        } catch (Throwable $exception) {

            // در اجرای بعدی دوباره وضعیت بررسی می‌شود
            $this->retryOrFail();
        } finally {

            app(AiCreditService::class)->settleSafely($this->designJobId);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->retryOrFail();

        app(AiCreditService::class)->settleSafely($this->designJobId);
    }

    private function findProcessingJob(): ?AiDesignJob
    {
        return AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'panorama')
            ->where('provider', 'skybox')
            ->where('status', 'processing')
            ->whereNotNull('provider_job_id')
            ->first();
    }

    private function expired(AiDesignJob $job): bool
    {
        $startedAt = $job->started_at ?? $job->created_at;

        return $startedAt !== null
            && $startedAt->lte(now()->subMinutes(15));
    }

    private function retryOrFail(): void
    {
        $job = $this->findProcessingJob();

        if (!$job) {
            return;
        }

        if ($this->expired($job)) {

            $this->markFailed(
                'skybox_poll_timeout',
                'Panorama result could not be retrieved.'
            );

            return;
        }

        AiDesignJob::query()
            ->whereKey($job->id)
            ->where('status', 'processing')
            ->update([
                'error_code' => 'skybox_poll_retry',
                'error_message' =>
                    'Panorama status will be checked again.',
            ]);
    }

    private function markFailed(
        string $code,
        string $message
    ): void {

        AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'panorama')
            ->where('provider', 'skybox')
            ->where('status', 'processing')
            ->update([
                'status' => 'failed',
                'error_code' => $code,
                'error_message' => $message,
                'completed_at' => now(),
            ]);
    }
}
