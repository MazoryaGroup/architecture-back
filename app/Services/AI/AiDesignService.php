<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Jobs\ProcessAiAnalysisJob;
use App\Models\AiDesignJob;
use App\Models\ClientProject;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use App\Jobs\ProcessAiImageJob;

class AiDesignService
{
    public function __construct(
        private QuestionnaireAnalyzer $analyzer
    ) {}

    public function requestAnalysis(
        int $clientId,
        int $projectId,
        string $requestKey,
        bool $consent
    ): AiDesignJob {

        /*
        |--------------------------------------------------------------------------
        | Validate Request
        |--------------------------------------------------------------------------
        */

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

        /*
        |--------------------------------------------------------------------------
        | Queue Database Validation
        |--------------------------------------------------------------------------
        */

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
            $requestKey
        ) {

            /*
            |--------------------------------------------------------------------------
            | Project Ownership
            |--------------------------------------------------------------------------
            */

            $project = ClientProject::query()
                ->forClient($clientId)
                ->whereKey($projectId)
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Duplicate Request Protection
            |--------------------------------------------------------------------------
            */

            $existing = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing) {

                if ($existing->type !== 'analysis') {
                    throw ValidationException::withMessages([
                        'request_key' => [
                            'Request key is already in use.',
                        ],
                    ]);
                }

                return $existing;
            }

            /*
            |--------------------------------------------------------------------------
            | Prevent Concurrent Analysis
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | Questionnaire Snapshot
            |--------------------------------------------------------------------------
            */

            $snapshot = $this->analyzer->buildSnapshot(
                $project
            );

            $snapshot['provider_consent'] = [
                'provider' => 'openai',
                'scope' => 'questionnaire_analysis',
                'accepted_at' => now()->toIso8601String(),
            ];

            /*
            |--------------------------------------------------------------------------
            | Create AI Job
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | Dispatch Queue Job
            |--------------------------------------------------------------------------
            */

            Bus::dispatch(
                (new ProcessAiAnalysisJob($job->id))
                    ->onConnection('database')
                    ->onQueue('ai-design')
                    ->beforeCommit()
            );

            return $job;
        });
    }
    public function requestImage(
        int $clientId,
        int $projectId,
        int $analysisId,
        string $requestKey,
        bool $consent
    ): AiDesignJob {

        if (!Str::isUuid($requestKey)) {
            throw ValidationException::withMessages([
                'request_key' => 'Invalid request key.',
            ]);
        }

        if (!$consent) {
            throw ValidationException::withMessages([
                'consent' => 'Image generation consent is required.',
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
            $requestKey
        ) {

            $project = ClientProject::query()
                ->forClient($clientId)
                ->whereKey($projectId)
                ->lockForUpdate()
                ->firstOrFail();

            // جلوگیری از ایجاد درخواست تکراری
            $existing = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing) {

                if (
                    $existing->type !== 'image'
                    || (int) $existing->parent_job_id !== $analysisId
                ) {
                    throw ValidationException::withMessages([
                        'request_key' =>
                            'Request key is already in use.',
                    ]);
                }

                return $existing;
            }

            // دریافت تحلیل تکمیل‌شده
            $analysis = AiDesignJob::query()
                ->where('client_project_id', $project->id)
                ->where('type', 'analysis')
                ->where('status', 'completed')
                ->findOrFail($analysisId);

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

            // جلوگیری از تولید هم‌زمان چند تصویر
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
                    'image' => 'An image request is already processing.',
                ]);
            }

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
                        'accepted_at' => now()->toIso8601String(),
                    ],
                ],

                'attempts' => 0,
            ]);

            Bus::dispatch(
                (new ProcessAiImageJob($job->id))
                    ->onConnection('database')
                    ->onQueue('ai-design')
                    ->beforeCommit()
            );

            return $job;
        });
    }
}
