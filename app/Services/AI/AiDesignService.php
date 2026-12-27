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
}
