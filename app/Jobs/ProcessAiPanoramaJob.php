<?php

namespace App\Jobs;

use App\Models\AiDesignJob;
use App\Services\Billing\AiCreditService;
use App\Services\AI\Providers\SkyboxProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use App\Models\AiDesignResult;
use Illuminate\Support\Facades\Storage;

class ProcessAiPanoramaJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 90;

    public bool $failOnTimeout = true;

    public function __construct(
        public int $designJobId
    ) {
        $this->onQueue('ai-design');
    }

    public function handle(SkyboxProvider $provider): void
    {
        if ($this->designJobId < 1) {
            return;
        }

        // جلوگیری از ارسال چندباره درخواست پولی
        $claimed = AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'panorama')
            ->where('provider', 'skybox')
            ->where('status', 'queued')
            ->whereNull('provider_job_id')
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

        $providerJobId = null;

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

            $analysis = AiDesignJob::query()
                ->whereKey($job->parent_job_id)
                ->where('client_project_id', $job->client_project_id)
                ->where(
                    'client_questionnaire_id',
                    $job->client_questionnaire_id
                )
                ->where('type', 'analysis')
                ->where('status', 'completed')
                ->first();

            if (!$analysis) {
                throw new RuntimeException(
                    'Completed design analysis is required.'
                );
            }

            $consent = $job->input_snapshot['provider_consent'] ?? [];

            if (
                ($consent['provider'] ?? null) !== 'skybox'
                || ($consent['scope'] ?? null) !== 'panorama_generation'
                || empty($consent['accepted_at'])
            ) {
                throw new RuntimeException(
                    'Panorama generation consent is required.'
                );
            }

            if (blank($job->prompt)) {
                throw new RuntimeException(
                    'Panorama prompt is missing.'
                );
            }
            $settings = $job->input_snapshot['skybox_settings'] ?? [];

            $mode = $job->input_snapshot['mode'] ?? 'text';

            $currentVersion = (int) config(
                'services.skybox.model_version', 4
            );

            $currentStyleId = (int) config(
                'services.skybox.style_id'
            );

            $currentVariantId =
                $mode === 'text' && $currentVersion === 4
                    ? (int) config('services.skybox.variant_id', 1)
                    : null;

            if (
                (int) ($settings['model_version'] ?? 0) !== $currentVersion
                || (int) ($settings['style_id'] ?? 0) !== $currentStyleId
                || ($settings['variant_id'] ?? null) !== $currentVariantId
            ) {
                throw new RuntimeException(
                    'Skybox configuration has changed since job creation.'
                );
            }

            // ارسال درخواست به Skybox
            $referenceBytes = $this->loadReferenceImage($job);

            $generation = $provider->submit(
                $job->prompt,
                $job->negative_prompt,
                $referenceBytes
            );

            $providerJobId = $generation['provider_job_id'];

            // ذخیره شناسه خارجی برای بررسی وضعیت
            $updated = AiDesignJob::query()
                ->whereKey($job->id)
                ->whereNull('provider_job_id')
                ->update([
                    'provider_job_id' => $providerJobId,
                    'model' => $generation['model'] ?? $job->model,
                ]);

            if (!$updated) {
                throw new RuntimeException(
                    'Unable to save Skybox job identifier.'
                );
            }

        } catch (Throwable $exception) {

            // ثبت شناسه در لاگ داخلی برای بازیابی احتمالی
            if ($providerJobId !== null) {
                Log::error(
                    'Skybox submission requires reconciliation.',
                    [
                        'job_id' => $this->designJobId,
                        'provider_job_id' => $providerJobId,
                    ]
                );
            }

            $this->markFailed(
                'skybox_submission_failed',
                'Skybox submission failed or could not be confirmed.'
            );

            throw new RuntimeException(
                'Skybox panorama submission failed.'
            );
        } finally {

            app(AiCreditService::class)->settleSafely($this->designJobId);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed(
            'skybox_queue_failed',
            'Skybox submission job failed or timed out.'
        );

        app(AiCreditService::class)->settleSafely($this->designJobId);
    }

    private function markFailed(
        string $code,
        string $message
    ): void {

        AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'panorama')
            ->where('provider', 'skybox')
            ->whereNull('provider_job_id')
            ->whereIn('status', [
                'queued',
                'processing',
            ])
            ->update([
                'status' => 'failed',
                'error_code' => $code,
                'error_message' => $message,
                'completed_at' => now(),
            ]);
    }
    private function loadReferenceImage(
        AiDesignJob $job
    ): ?string {

        $snapshot = $job->input_snapshot ?? [];

        $mode = $snapshot['mode'] ?? 'text';

        // تولید مستقیم از پرامپت
        if ($mode === 'text') {
            return null;
        }

        if ($mode !== 'image_to_pano') {
            throw new RuntimeException(
                'Invalid panorama generation mode.'
            );
        }

        // رضایت مشتری برای ارسال تصویر به Skybox
        $consent = $snapshot['provider_consent'] ?? [];

        if (($consent['share_reference_image'] ?? false) !== true) {
            throw new RuntimeException(
                'Reference image sharing consent is required.'
            );
        }

        $resultId = filter_var(
            $snapshot['reference_image_result_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($resultId === false) {
            throw new RuntimeException(
                'Reference image is required.'
            );
        }

        $result = AiDesignResult::query()

            ->whereKey($resultId)

            ->where('type', 'image')

            ->whereHas('job', function ($query) use ($job) {

                $query->where(
                    'client_project_id',
                    $job->client_project_id
                )
                    ->where(
                        'client_questionnaire_id',
                        $job->client_questionnaire_id
                    )
                    ->where(
                        'parent_job_id',
                        $job->parent_job_id
                    )
                    ->where('type', 'image')
                    ->where('provider', 'openai')
                    ->where('status', 'completed');
            })

            ->firstOrFail();

        // فقط فایل‌های خصوصی متعلق به همین پروژه
        $path = $result->file_path;

        $prefix = 'projects/'
            . $job->client_project_id
            . '/images/';

        if (
            $result->disk !== 'ai_designs'
            || !is_string($path)
            || !str_starts_with($path, $prefix)
            || str_contains($path, '..')
        ) {
            throw new RuntimeException(
                'Invalid reference image storage.'
            );
        }

        $storage = Storage::disk('ai_designs');

        if (!$storage->exists($path)) {
            throw new RuntimeException(
                'Reference image file not found.'
            );
        }

        $size = $storage->size($path);

        if ($size < 1 || $size > 10 * 1024 * 1024) {
            throw new RuntimeException(
                'Invalid reference image file size.'
            );
        }

        $bytes = $storage->get($path);

        if (
            !is_string($bytes)
            || $bytes === ''
            || strlen($bytes) > 10 * 1024 * 1024
        ) {
            throw new RuntimeException(
                'Unable to read reference image.'
            );
        }

        return $bytes;
    }
}
