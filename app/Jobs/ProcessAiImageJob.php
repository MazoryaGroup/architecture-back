<?php

namespace App\Jobs;

use App\Models\AiDesignJob;
use App\Services\Billing\AiCreditService;
use App\Services\AI\AiDesignStorage;
use App\Services\AI\Providers\OpenAIImageProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use App\Services\AI\AiProjectMediaService;
use RuntimeException;
use Throwable;
use App\Services\Notifications\DunaAiNotificationService;

class ProcessAiImageJob implements ShouldQueue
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
        OpenAIImageProvider $provider,
        AiDesignStorage $storage
    ): void {

        if ($this->designJobId < 1) {
            return;
        }

        // جلوگیری از پردازش هم‌زمان یک Job
        $claimed = AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'image')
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

            // بررسی تحلیل اولیه پروژه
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
                    'Completed analysis is required.'
                );
            }

            // بررسی رضایت مشتری برای تولید تصویر
            $consent = $job->input_snapshot['provider_consent'] ?? [];

            if (
                ($consent['provider'] ?? null) !== 'openai'
                || ($consent['scope'] ?? null) !== 'image_generation'
                || empty($consent['accepted_at'])
            ) {
                throw new RuntimeException(
                    'Image generation consent is required.'
                );
            }

            if (blank($job->prompt)) {
                throw new RuntimeException(
                    'Image prompt is missing.'
                );
            }

            $analysisSnapshot = $analysis->input_snapshot;

            $media = [
                'property_photos' => [],
                'design_references' => [],
            ];

            $hasVisualMedia = collect($analysisSnapshot['files'] ?? [])
                ->contains(fn ($file) =>
                    is_array($file)
                    && in_array(
                        $file['category'] ?? null,
                        ['property_photo', 'design_reference'],
                        true
                    )
                );

            if ($hasVisualMedia) {

                if (
                    ($consent['share_project_media'] ?? false) !== true
                ) {
                    throw new RuntimeException(
                        'Project media sharing consent is required.'
                    );
                }

                $project = $job->clientProject()->firstOrFail();

                $media = app(AiProjectMediaService::class)
                    ->load($project, $analysisSnapshot);

                if (
                    empty($media['property_photos'])
                    && empty($media['design_references'])
                ) {
                    throw new RuntimeException(
                        'Project reference images are unavailable.'
                    );
                }
            }

// بررسی تغییر نکردن تصاویر پس از تحلیل
            $manifest = [];

            foreach ($media as $group => $images) {

                $manifest[$group] = array_map(
                    fn ($image) => [
                        'id' => $image['id'],
                        'category' => $image['category'],
                        'mime_type' => $image['mime_type'],
                        'width' => $image['width'],
                        'height' => $image['height'],
                        'sha256' => $image['sha256'],
                    ],
                    $images
                );
            }

            if (
                ($analysisSnapshot['media_analyzed'] ?? false) === true
                && ($analysisSnapshot['analyzed_media'] ?? null) !== $manifest
            ) {
                throw new RuntimeException(
                    'Project images changed after analysis.'
                );
            }

// عکس اصلی محیط
            $primaryPhoto = $media['property_photos'][0] ?? null;

// تصاویر الهام‌بخش
            $styleReferences = array_column(
                $media['design_references'],
                'bytes'
            );

            $snapshot = $job->input_snapshot;

            $snapshot['generation_mode'] = match (true) {
                $primaryPhoto !== null => 'property_redesign',
                $styleReferences !== [] => 'style_reference',
                default => 'text_concept',
            };

            $snapshot['reference_media'] = [
                'property_photo' => $manifest['property_photos'][0] ?? null,

                'design_references' => $manifest['design_references'],
            ];

            $job->update([
                'input_snapshot' => $snapshot,
            ]);

            $image = $provider->generate(
                $job->prompt,
                $job->negative_prompt,
                $primaryPhoto['bytes'] ?? null,
                $styleReferences
            );

            // ذخیره تصویر و تکمیل Job
            $storage->complete(
                $job->id,
                $image
            );
            app(DunaAiNotificationService::class)
                ->queueSafely($job->id);

        } catch (Throwable $exception) {

            $code = 'image_generation_failed';
            $message = 'Image generation or storage failed.';

            if (preg_match(
                '/^OpenAI image error: HTTP ([0-9]{3}) - ([a-zA-Z0-9_.-]{1,100})$/',
                $exception->getMessage(),
                $matches
            )) {
                $code = 'openai_http_' . $matches[1];
                $message = $matches[0];
            }

            $this->markFailed($code, $message);

            throw new RuntimeException($message);
        } finally {

            app(AiCreditService::class)->settleSafely($this->designJobId);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed(
            'image_queue_failed',
            'Image processing job failed or timed out.'
        );

        app(AiCreditService::class)->settleSafely($this->designJobId);
    }

    private function markFailed(
        string $code,
        string $message
    ): void {

        AiDesignJob::query()
            ->whereKey($this->designJobId)
            ->where('type', 'image')
            ->where('provider', 'openai')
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
}
