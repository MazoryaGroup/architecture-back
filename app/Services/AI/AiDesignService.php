<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Jobs\ProcessAiAnalysisJob;
use App\Jobs\ProcessAiImageJob;
use App\Jobs\ProcessAiPanoramaJob;
use App\Models\AiDesignJob;
use App\Models\AiDesignResult;
use App\Models\ClientProject;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use App\Services\Billing\AiCreditService;

class AiDesignService
{
    public function __construct(
        private QuestionnaireAnalyzer $analyzer,
        private AiDesignQuotaService $quota,
        private AiCreditService $credits
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Request Analysis
    |--------------------------------------------------------------------------
    */

    public function requestAnalysis(
        int $clientId,
        int $projectId,
        string $requestKey,
        bool $consent,
        bool $shareProjectMedia = false
    ): AiDesignJob {

        if (!Str::isUuid($requestKey)) {
            throw ValidationException::withMessages([
                'request_key' => [
                    'A valid request UUID is required.',
                ],
            ]);
        }

        if (!$consent) {
            throw ValidationException::withMessages([
                'consent' => [
                    'Consent for AI processing is required.',
                ],
            ]);
        }

        $requestKey = strtolower($requestKey);

        $queueConnection = config(
            'queue.connections.database.connection'
        ) ?: config('database.default');

        if (
            config('queue.connections.database.driver') !== 'database'
            || $queueConnection !== DB::connection()->getName()
        ) {
            throw new RuntimeException(
                'AI queue must use the same database connection.'
            );
        }

        return DB::transaction(function () use (
            $clientId,
            $projectId,
            $requestKey,
            $shareProjectMedia
        ) {

            // Lock client before quota validation
            $this->quota->lockClient($clientId);

            $project = ClientProject::query()
                ->forClient($clientId)
                ->whereKey($projectId)
                ->lockForUpdate()
                ->firstOrFail();

            // Duplicate request protection
            $existing = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing) {

                if (
                    $existing->type !== 'analysis'
                    || (bool) (
                        $existing->input_snapshot['provider_consent']
                        ['share_project_media'] ?? false
                    ) !== $shareProjectMedia
                ) {
                    throw ValidationException::withMessages([
                        'request_key' => [
                            'Request key is already in use.',
                        ],
                    ]);
                }

                return $existing;
            }

            // Check analysis quota
            $this->quota->assertAllowed(
                $clientId,
                'analysis'
            );

            // Prevent concurrent analysis
            $hasActiveJob = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('type', 'analysis')
                ->whereIn('status', [
                    'queued',
                    'processing',
                ])
                ->exists();

            if ($hasActiveJob) {
                throw ValidationException::withMessages([
                    'project' => [
                        'An analysis is already in progress.',
                    ],
                ]);
            }

            // Questionnaire snapshot
            $snapshot = $this->analyzer->buildSnapshot(
                $project
            );
            if (
                $this->hasProjectVisualMedia($snapshot)
                && !$shareProjectMedia
            ) {
                throw ValidationException::withMessages([
                    'share_project_media' => [
                        'Consent to analyze project images is required.',
                    ],
                ]);
            }

            $snapshot['provider_consent'] = [
                'provider' => 'openai',

                'scope' => 'questionnaire_analysis',

                'share_project_media' => $shareProjectMedia,

                'accepted_at' => now()->toIso8601String(),
            ];

            // Create AI job
            $job = AiDesignJob::create([

                'client_project_id' => $project->id,

                'client_questionnaire_id' =>
                    $snapshot['questionnaire']['response_id'],

                'request_key' => $requestKey,

                'type' => 'analysis',

                'provider' => 'openai',

                'model' => config(
                    'services.openai.analysis_model'
                ),

                'status' => 'queued',

                'input_snapshot' => $snapshot,

                'attempts' => 0,
            ]);

            $this->credits->reserve($clientId, $job->id);
            Bus::dispatch(
                (new ProcessAiAnalysisJob($job->id))
                    ->onConnection('database')
                    ->onQueue('ai-design')
                    ->beforeCommit()
            );

            return $job;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Request Image
    |--------------------------------------------------------------------------
    */

    public function requestImage(
        int $clientId,
        int $projectId,
        int $analysisId,
        string $requestKey,
        bool $consent,
        bool $shareProjectMedia = false
    ): AiDesignJob {

        if (!Str::isUuid($requestKey)) {
            throw ValidationException::withMessages([
                'request_key' => 'Invalid request key.',
            ]);
        }

        if (!$consent) {
            throw ValidationException::withMessages([
                'consent' =>
                    'Image generation consent is required.',
            ]);
        }

        $requestKey = strtolower($requestKey);

        $queueConnection =
            config('queue.connections.database.connection')
                ?: config('database.default');

        if (
            config('queue.connections.database.driver') !== 'database'
            || $queueConnection !== DB::connection()->getName()
        ) {
            throw new RuntimeException(
                'Invalid AI queue database configuration.'
            );
        }

        return DB::transaction(function () use (
            $clientId,
            $projectId,
            $analysisId,
            $requestKey,
            $shareProjectMedia
        ) {

            // Lock client before quota validation
            $this->quota->lockClient($clientId);

            $project = ClientProject::query()
                ->forClient($clientId)
                ->whereKey($projectId)
                ->lockForUpdate()
                ->firstOrFail();

            // Duplicate request protection
            $existing = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing) {

                if (
                    $existing->type !== 'image'
                    || (int) $existing->parent_job_id !== $analysisId
                    || (bool) (
                        $existing->input_snapshot['provider_consent']
                        ['share_project_media'] ?? false
                    ) !== $shareProjectMedia
                ) {
                    throw ValidationException::withMessages([
                        'request_key' =>
                            'Request key is already in use.',
                    ]);
                }

                return $existing;
            }

            // Check image quota
            $this->quota->assertAllowed(
                $clientId,
                'image'
            );

            // Find completed analysis
            $analysis = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('type', 'analysis')
                ->where('status', 'completed')
                ->findOrFail($analysisId);

            if (
                $this->hasProjectVisualMedia(
                    $analysis->input_snapshot ?? []
                )
                && !$shareProjectMedia
            ) {
                throw ValidationException::withMessages([
                    'share_project_media' => [
                        'Consent to use project images for redesign is required.',
                    ],
                ]);
            }

            $result = $analysis->results()
                ->where('type', 'analysis')
                ->firstOrFail();

            $brief = $result->result_data ?? [];

            $prompt = $brief['image_prompt'] ?? null;

            $negativePrompt = $brief['negative_prompt'] ?? null;

            if (!is_string($prompt) || blank($prompt)) {
                throw ValidationException::withMessages([
                    'analysis' => 'Image prompt is missing.',
                ]);
            }

            if (
                $negativePrompt !== null
                && !is_string($negativePrompt)
            ) {
                throw ValidationException::withMessages([
                    'analysis' => 'Invalid negative prompt.',
                ]);
            }

            // Prevent concurrent image generation
            $hasActiveJob = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('type', 'image')
                ->whereIn('status', [
                    'queued',
                    'processing',
                ])
                ->exists();

            if ($hasActiveJob) {
                throw ValidationException::withMessages([
                    'image' =>
                        'An image request is already processing.',
                ]);
            }

            // Create image job
            $job = AiDesignJob::create([

                'client_project_id' => $project->id,

                'client_questionnaire_id' =>
                    $analysis->client_questionnaire_id,

                'parent_job_id' => $analysis->id,

                'request_key' => $requestKey,

                'type' => 'image',

                'provider' => 'openai',

                'model' => config(
                    'services.openai.image_model'
                ),

                'status' => 'queued',

                'prompt' => $prompt,

                'negative_prompt' => $negativePrompt,

                'input_snapshot' => [

                    'schema_version' => 1,

                    'parent_analysis_job_id' => $analysis->id,

                    'parent_analysis_result_id' => $result->id,

                    'provider_consent' => [
                        'provider' => 'openai',

                        'scope' => 'image_generation',

                        'share_project_media' => $shareProjectMedia,

                        'accepted_at' => now()->toIso8601String(),
                    ],
                ],

                'attempts' => 0,
            ]);

            $this->credits->reserve($clientId, $job->id);
            Bus::dispatch(
                (new ProcessAiImageJob($job->id))
                    ->onConnection('database')
                    ->onQueue('ai-design')
                    ->beforeCommit()
            );

            return $job;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Request Panorama
    |--------------------------------------------------------------------------
    */

    public function requestPanorama(
        int $clientId,
        int $projectId,
        int $analysisId,
        string $requestKey,
        bool $consent,
        string $mode = 'text',
        ?int $referenceImageResultId = null,
        bool $shareReferenceImage = false
    ): AiDesignJob {

        if (!Str::isUuid($requestKey)) {
            throw ValidationException::withMessages([
                'request_key' => 'Invalid request key.',
            ]);
        }

        if (!$consent) {
            throw ValidationException::withMessages([
                'consent' =>
                    'Panorama generation consent is required.',
            ]);
        }

        if (!in_array($mode, ['text', 'image_to_pano'], true)) {
            throw ValidationException::withMessages([
                'mode' => 'Invalid panorama generation mode.',
            ]);
        }

        if (
            $mode === 'image_to_pano'
            && (
                $referenceImageResultId === null
                || $referenceImageResultId < 1
                || !$shareReferenceImage
            )
        ) {
            throw ValidationException::withMessages([
                'reference_image_result_id' =>
                    'Reference image and sharing consent are required.',
            ]);
        }

        if (
            $mode === 'text'
            && (
                $referenceImageResultId !== null
                || $shareReferenceImage
            )
        ) {
            throw ValidationException::withMessages([
                'mode' =>
                    'Text mode does not accept a reference image.',
            ]);
        }

        $requestKey = strtolower($requestKey);

        $queueConnection =
            config('queue.connections.database.connection')
                ?: config('database.default');

        if (
            config('queue.connections.database.driver') !== 'database'
            || $queueConnection !== DB::connection()->getName()
        ) {
            throw new RuntimeException(
                'Invalid AI queue database configuration.'
            );
        }

        return DB::transaction(function () use (
            $clientId,
            $projectId,
            $analysisId,
            $requestKey,
            $mode,
            $referenceImageResultId,
            $shareReferenceImage
        ) {

            // Lock client before quota validation
            $this->quota->lockClient($clientId);

            // Validate project ownership
            $project = ClientProject::query()
                ->forClient($clientId)
                ->whereKey($projectId)
                ->lockForUpdate()
                ->firstOrFail();

            // Duplicate request protection
            $existing = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing) {

                if (
                    $existing->type !== 'panorama'
                    || (int) $existing->parent_job_id !== $analysisId
                    || ($existing->input_snapshot['mode'] ?? 'text') !== $mode
                    || (int) (
                        $existing->input_snapshot['reference_image_result_id']
                        ?? 0
                    ) !== (int) $referenceImageResultId
                ) {
                    throw ValidationException::withMessages([
                        'request_key' =>
                            'Request key is already in use.',
                    ]);
                }

                return $existing;
            }

            // Check panorama quota
            $this->quota->assertAllowed(
                $clientId,
                'panorama'
            );

            // Skybox configuration
            $version = (int) config(
                'services.skybox.model_version',
                4
            );

            $styleId = (int) config(
                'services.skybox.style_id'
            );

            if (
                blank(config('services.skybox.api_key'))
                || $styleId < 1
                || !in_array($version, [3, 4], true)
            ) {
                abort(503, 'Skybox is not configured.');
            }

            if ($mode === 'image_to_pano' && $version !== 4) {
                throw ValidationException::withMessages([
                    'mode' => 'Image2Pano requires Model 4.',
                ]);
            }

            // Find completed analysis
            $analysis = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('type', 'analysis')
                ->where('status', 'completed')
                ->findOrFail($analysisId);

            $result = $analysis->results()
                ->where('type', 'analysis')
                ->firstOrFail();

            $brief = $result->result_data ?? [];

            $prompt = $brief['panorama_prompt'] ?? null;

            $negativePrompt = $brief['negative_prompt'] ?? null;

            // Validate prompts
            if (!is_string($prompt) || blank($prompt)) {
                throw ValidationException::withMessages([
                    'analysis' => 'Panorama prompt is missing.',
                ]);
            }

            if (
                $negativePrompt !== null
                && !is_string($negativePrompt)
            ) {
                throw ValidationException::withMessages([
                    'analysis' => 'Invalid negative prompt.',
                ]);
            }

            $prompt = trim($prompt);

            $negativePrompt = $negativePrompt !== null
                ? trim($negativePrompt)
                : null;

            $promptLimit = min(
                (int) config(
                    'services.skybox.prompt_max_chars',
                    600
                ),
                2000
            );

            $negativeLimit = min(
                (int) config(
                    'services.skybox.negative_max_chars',
                    250
                ),
                600
            );

            if ($promptLimit < 1 || $negativeLimit < 0) {
                throw new RuntimeException(
                    'Invalid Skybox prompt length configuration.'
                );
            }

            if (mb_strlen($prompt) > $promptLimit) {
                throw ValidationException::withMessages([
                    'analysis' =>
                        "Panorama prompt must not exceed {$promptLimit} characters.",
                ]);
            }

            if (mb_strlen($negativePrompt ?? '') > $negativeLimit) {
                throw ValidationException::withMessages([
                    'analysis' =>
                        "Negative prompt must not exceed {$negativeLimit} characters.",
                ]);
            }

            // Reference image validation
            if ($mode === 'image_to_pano') {

                $reference = AiDesignResult::query()
                    ->whereKey($referenceImageResultId)
                    ->where('type', 'image')
                    ->whereHas(
                        'job',
                        function ($query) use (
                            $project,
                            $analysis
                        ) {

                            $query
                                ->where(
                                    'client_project_id',
                                    $project->id
                                )
                                ->where(
                                    'client_questionnaire_id',
                                    $analysis->client_questionnaire_id
                                )
                                ->where(
                                    'parent_job_id',
                                    $analysis->id
                                )
                                ->where('type', 'image')
                                ->where('provider', 'openai')
                                ->where('status', 'completed');
                        }
                    )
                    ->firstOrFail();

                if (
                    $reference->disk !== 'ai_designs'
                    || $reference->size_bytes < 1
                    || $reference->size_bytes > 10 * 1024 * 1024
                ) {
                    throw ValidationException::withMessages([
                        'reference_image_result_id' =>
                            'Invalid reference image.',
                    ]);
                }
            }

            // Prevent concurrent panorama generation
            $hasActiveJob = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('type', 'panorama')
                ->whereIn('status', [
                    'queued',
                    'processing',
                ])
                ->exists();

            if ($hasActiveJob) {
                throw ValidationException::withMessages([
                    'panorama' =>
                        'A panorama request is already processing.',
                ]);
            }

            // Create panorama job
            $job = AiDesignJob::create([

                'client_project_id' => $project->id,

                'client_questionnaire_id' =>
                    $analysis->client_questionnaire_id,

                'parent_job_id' => $analysis->id,

                'request_key' => $requestKey,

                'type' => 'panorama',

                'provider' => 'skybox',

                'model' => 'Model ' . $version,

                'status' => 'queued',

                'prompt' => $prompt,

                'negative_prompt' => $negativePrompt,

                'input_snapshot' => [

                    'schema_version' => 1,

                    'mode' => $mode,

                    'parent_analysis_job_id' => $analysis->id,

                    'parent_analysis_result_id' => $result->id,

                    'reference_image_result_id' =>
                        $referenceImageResultId,

                    'skybox_settings' => [

                        'model_version' => $version,

                        'style_id' => $styleId,

                        'variant_id' =>
                            $mode === 'text' && $version === 4
                                ? (int) config(
                                'services.skybox.variant_id',
                                1
                            )
                                : null,
                    ],

                    'provider_consent' => [

                        'provider' => 'skybox',

                        'scope' => 'panorama_generation',

                        'share_reference_image' =>
                            $shareReferenceImage,

                        'accepted_at' =>
                            now()->toIso8601String(),
                    ],
                ],

                'attempts' => 0,
            ]);

            $this->credits->reserve($clientId, $job->id);
            Bus::dispatch(
                (new ProcessAiPanoramaJob($job->id))
                    ->onConnection('database')
                    ->onQueue('ai-design')
                    ->beforeCommit()
            );

            return $job;
        });
    }
    private function hasProjectVisualMedia(
        array $snapshot
    ): bool {

        foreach ($snapshot['files'] ?? [] as $file) {

            if (
                is_array($file)
                && in_array(
                    $file['category'] ?? null,
                    ['property_photo', 'design_reference'],
                    true
                )
            ) {
                return true;
            }
        }

        return false;
    }
}
