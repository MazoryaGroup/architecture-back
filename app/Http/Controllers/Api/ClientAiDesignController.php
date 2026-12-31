<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiDesignJob;
use App\Models\ClientProject;
use App\Services\AI\AiDesignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\AI\AiDesignMediaService;
use App\Services\AI\AiDesignQuotaService;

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
            'share_project_media' => ['sometimes', 'boolean'],
        ]);

        $job = $this->service->requestAnalysis(
            (int) $request->user('client')->id,
            $project,
            $validated['request_key'],
            true,
            (bool) ($validated['share_project_media'] ?? false)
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
    public function history(
        Request $request
    ): JsonResponse {

        $client = $request->user('client');

        abort_unless($client, 401);

        $validated = $request->validate([

            'project_id' => [
                'nullable', 'integer', 'min:1'
            ],

            'type' => [
                'nullable', 'in:analysis,image,panorama'
            ],

            'status' => [
                'nullable',
                'in:queued,processing,completed,failed,cancelled'
            ],

            'per_page' => [
                'nullable', 'integer', 'min:1', 'max:50'
            ],

            'page' => [
                'nullable', 'integer', 'min:1'
            ],

        ]);

        $projects = ClientProject::query()
            ->forClient((int) $client->id);

        $query = AiDesignJob::query()
            ->whereIn(
                'client_project_id',
                (clone $projects)->select('id')
            )
            ->with('results');

        if (!empty($validated['project_id'])) {

            $query->where(
                'client_project_id',
                $validated['project_id']
            );
        }

        if (!empty($validated['type'])) {

            $query->where(
                'type',
                $validated['type']
            );
        }

        if (!empty($validated['status'])) {

            $query->where(
                'status',
                $validated['status']
            );
        }

        $jobs = $query
            ->latest('id')
            ->paginate(
                (int) ($validated['per_page'] ?? 20)
            );

        $titles = (clone $projects)
            ->whereIn(
                'id',
                $jobs->getCollection()
                    ->pluck('client_project_id')
                    ->unique()
            )
            ->pluck('title', 'id');

        $data = $jobs->getCollection()
            ->map(function (AiDesignJob $job) use ($titles) {

                $item = $this->serializeJob($job);

                $item['project_title'] = $titles->get(
                    $job->client_project_id
                );

                $item['results'] = $job->status === 'completed'

                    ? $job->results->map(function ($result) use ($job) {

                        $hasFile = in_array(
                                $result->type,
                                ['image', 'panorama'],
                                true
                            )
                            && $result->type === $job->type
                            && $result->disk === 'ai_designs'
                            && filled($result->file_path);

                        return [

                            'id' => $result->id,

                            'type' => $result->type,

                            'title' => $result->title,

                            'width' => $result->width,

                            'height' => $result->height,

                            'size_bytes' => $result->size_bytes,

                            'mime_type' => $result->mime_type,

                            'file_url' => $hasFile

                                ? route('client.ai.results.file', [

                                    'project' =>
                                        $job->client_project_id,

                                    'job' => $job->id,

                                    'result' => $result->id,

                                ], false)

                                : null,

                            'data' => $result->type === 'analysis'

                                ? Arr::only(
                                    $result->result_data ?? [],
                                    [
                                        'concept_name',
                                        'summary',
                                        'design_style',
                                    ]
                                )

                                : null,

                        ];

                    })->values()

                    : [];

                return $item;

            })->values();

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => $data,

            'meta' => [

                'current_page' => $jobs->currentPage(),

                'last_page' => $jobs->lastPage(),

                'per_page' => $jobs->perPage(),

                'total' => $jobs->total(),

            ],

        ]);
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
            ->where('client_project_id', $clientProject->id)
            ->with('results')
            ->findOrFail($job);

        $data = $this->serializeJob($designJob);

        $data['results'] = $designJob->status === 'completed'

            ? $designJob->results->map(function ($result) use (
                $clientProject,
                $designJob
            ) {

                $hasFile = in_array(
                        $result->type,
                        ['image', 'panorama'],
                        true
                    )
                    && $result->disk === 'ai_designs'
                    && filled($result->file_path);

                return [

                    'id' => $result->id,

                    'type' => $result->type,

                    'title' => $result->title,

                    'width' => $result->width,

                    'height' => $result->height,

                    'size_bytes' => $result->size_bytes,

                    'mime_type' => $result->mime_type,

                    'file_url' => $hasFile
                        ? route('client.ai.results.file', [
                            'project' => $clientProject->id,
                            'job' => $designJob->id,
                            'result' => $result->id,
                        ], false)
                        : null,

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
            'share_project_media' => ['sometimes', 'boolean'],
        ]);

        $designJob = $this->service->requestImage(
            (int) $request->user('client')->id,
            $project,
            $job,
            $validated['request_key'],
            true,
            (bool) ($validated['share_project_media'] ?? false)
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
    public function generatePanorama(
        Request $request,
        int $project,
        int $job
    ): JsonResponse {

        $validated = $request->validate([

            'request_key' => ['required', 'uuid'],

            'consent' => ['required', 'accepted'],



            'mode' => [
                'required',
                'in:text,image_to_pano',
            ],

            'reference_image_result_id' => [
                'nullable',
                'required_if:mode,image_to_pano',
                'prohibited_unless:mode,image_to_pano',
                'integer',
                'min:1',
            ],

            'share_reference_image' => [
                'nullable',
                'required_if:mode,image_to_pano',
                'boolean',
            ],
        ]);

        $designJob = $this->service->requestPanorama(
            (int) $request->user('client')->id,
            $project,
            $job,
            $validated['request_key'],
            true,
            $validated['mode'],
            isset($validated['reference_image_result_id'])
                ? (int) $validated['reference_image_result_id']
                : null,
            (bool) ($validated['share_reference_image'] ?? false)
        );

        $statusCode = in_array(
            $designJob->status,
            ['queued', 'processing'],
            true
        ) ? 202 : 200;

        return response()->json([
            'is_status' => true,
            'statusCode' => $statusCode,
            'message' => 'Panorama generation request received.',
            'data' => $this->serializeJob($designJob),
        ], $statusCode);
    }
    public function downloadResult(
        Request $request,
        int $project,
        int $job,
        int $result
    ): StreamedResponse {

        // بررسی مالکیت پروژه
        $clientProject = $this->findProject(
            $request,
            $project
        );

        // بررسی تعلق Job به پروژه
        $designJob = AiDesignJob::query()
            ->where(
                'client_project_id',
                $clientProject->id
            )
            ->where('status', 'completed')
            ->whereIn('type', ['image', 'panorama'])
            ->findOrFail($job);

        // بررسی تعلق فایل به همان Job
        $designResult = $designJob->results()
            ->where('type', $designJob->type)
            ->findOrFail($result);

        return app(AiDesignMediaService::class)
            ->response($designResult);
    }
    public function quota(
        Request $request,
        AiDesignQuotaService $quota
    ): JsonResponse {

        $client = $request->user('client');

        abort_unless($client, 401);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => $quota->summary(
                (int) $client->id
            ),

        ]);
    }
}
