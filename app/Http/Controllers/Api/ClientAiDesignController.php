<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiDesignJob;
use App\Models\ClientProject;
use App\Services\AI\AiDesignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ClientAiDesignController extends Controller
{
    public function __construct(
        private AiDesignService $service
    ) {}

    public function analyze(
        Request $request,
        int $project
    ): JsonResponse {

        $validated = $request->validate([
            'request_key' => ['required', 'uuid'],
            'consent' => ['required', 'accepted'],
        ]);

        $job = $this->service->requestAnalysis(
            (int) $request->user('client')->id,
            $project,
            $validated['request_key'],
            true
        );

        $statusCode = in_array(
            $job->status,
            ['queued', 'processing'],
            true
        ) ? 202 : 200;

        return response()->json([
            'is_status' => true,
            'statusCode' => $statusCode,
            'message' => 'Analysis request received.',
            'data' => $this->serializeJob($job),
        ], $statusCode);
    }

    public function index(
        Request $request,
        int $project
    ): JsonResponse {

        $clientProject = $this->findProject(
            $request,
            $project
        );

        $jobs = AiDesignJob::query()
            ->where(
                'client_project_id',
                $clientProject->id
            )
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'data' => $jobs->getCollection()
                ->map(fn ($job) => $this->serializeJob($job))
                ->values(),

            'meta' => [
                'current_page' => $jobs->currentPage(),
                'last_page' => $jobs->lastPage(),
                'total' => $jobs->total(),
            ],
        ]);
    }

    public function show(
        Request $request,
        int $project,
        int $job
    ): JsonResponse {

        $clientProject = $this->findProject(
            $request,
            $project
        );

        $designJob = AiDesignJob::query()
            ->where(
                'client_project_id',
                $clientProject->id
            )
            ->with('results')
            ->findOrFail($job);

        $data = $this->serializeJob($designJob);

        $data['results'] = $designJob->status === 'completed'
            ? $designJob->results->map(function ($result) {

                return [
                    'id' => $result->id,
                    'type' => $result->type,
                    'title' => $result->title,

                    'data' => $result->type === 'analysis'
                        ? Arr::only($result->result_data ?? [], [
                            'concept_name',
                            'summary',
                            'design_style',
                            'lifestyle_analysis',
                            'functional_needs',
                            'layout_priorities',
                            'color_palette',
                            'materials',
                            'lighting',
                            'furniture',
                            'budget_strategy',
                            'constraints',
                            'assumptions',
                            'missing_information',
                        ])
                        : null,
                ];

            })->values()
            : [];

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'data' => $data,
        ]);
    }

    private function findProject(
        Request $request,
        int $project
    ): ClientProject {

        return ClientProject::query()
            ->forClient((int) $request->user('client')->id)
            ->whereKey($project)
            ->firstOrFail();
    }

    private function serializeJob(
        AiDesignJob $job
    ): array {

        return [
            'id' => $job->id,
            'client_project_id' => $job->client_project_id,
            'parent_job_id' => $job->parent_job_id,
            'type' => $job->type,
            'status' => $job->status,

            'started_at' => $job->started_at?->toIso8601String(),
            'completed_at' => $job->completed_at?->toIso8601String(),
            'created_at' => $job->created_at?->toIso8601String(),
            'updated_at' => $job->updated_at?->toIso8601String(),

            'error' => $job->status === 'failed'
                ? 'Design processing failed.'
                : null,
        ];
    }
    public function generateImage(
        Request $request,
        int $project,
        int $job
    ): JsonResponse {

        $validated = $request->validate([
            'request_key' => ['required', 'uuid'],
            'consent' => ['required', 'accepted'],
        ]);

        $designJob = $this->service->requestImage(
            (int) $request->user('client')->id,
            $project,
            $job,
            $validated['request_key'],
            true
        );

        $statusCode = in_array(
            $designJob->status,
            ['queued', 'processing'],
            true
        ) ? 202 : 200;

        return response()->json([
            'is_status' => true,
            'statusCode' => $statusCode,
            'message' => 'Image generation request received.',
            'data' => $this->serializeJob($designJob),
        ], $statusCode);
    }
}
