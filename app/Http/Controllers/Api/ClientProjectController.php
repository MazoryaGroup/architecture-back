<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientProjectController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | My Projects
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => [
                'sometimes',
                Rule::in(array_keys(ClientProject::STATUSES)),
            ],
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
        ]);

        $client = $request->user('client');

        $query = $client->clientProjects()
            ->with('service.translations');

        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }

        $projects = $query
            ->latest('id')
            ->paginate($data['per_page'] ?? 10);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Projects retrieved successfully.',

            'data' => $projects->getCollection()
                ->map(fn (ClientProject $project) =>
                $this->formatProject(
                    $project,
                    $client->locale
                )
                ),

            'pagination' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'per_page' => $projects->perPage(),
                'total' => $projects->total(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Project
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',

            'service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $client = $request->user('client');

        $project = $client->clientProjects()->create($data);

        return $this->projectResponse(
            $project,
            $client->locale,
            'Project created successfully.',
            201
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Project Details
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, int $id)
    {
        $client = $request->user('client');

        $project = $client->clientProjects()
            ->with('service.translations')
            ->find($id);

        if (!$project) {
            return $this->notFound();
        }

        return $this->projectResponse(
            $project,
            $client->locale,
            'Project retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Project
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:10000',

            'service_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('services', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $client = $request->user('client');

        return DB::transaction(function () use (
            $client, $id, $data
        ) {

            $project = $client->clientProjects()
                ->lockForUpdate()
                ->find($id);

            if (!$project) {
                return $this->notFound();
            }

            if ($project->status !== 'draft') {
                return $this->invalidStatus(
                    'Only draft projects can be edited.'
                );
            }

            $project->update($data);

            return $this->projectResponse(
                $project,
                $client->locale,
                'Project updated successfully.'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Submit Project
    |--------------------------------------------------------------------------
    */

    public function submit(Request $request, int $id)
    {
        $client = $request->user('client');

        return DB::transaction(function () use ($client, $id) {

            $project = $client->clientProjects()
                ->lockForUpdate()
                ->find($id);

            if (!$project) {
                return $this->notFound();
            }

            if ($project->status !== 'draft') {
                return $this->invalidStatus(
                    'Only draft projects can be submitted.'
                );
            }

            $project->status = 'submitted';

            $project->save();

            return $this->projectResponse(
                $project,
                $client->locale,
                'Project submitted successfully.'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Project
    |--------------------------------------------------------------------------
    */

    public function cancel(Request $request, int $id)
    {
        $client = $request->user('client');

        return DB::transaction(function () use ($client, $id) {

            $project = $client->clientProjects()
                ->lockForUpdate()
                ->find($id);

            if (!$project) {
                return $this->notFound();
            }

            if (!in_array($project->status, [
                'draft',
                'submitted',
            ], true)) {
                return $this->invalidStatus(
                    'This project cannot be cancelled.'
                );
            }

            $project->status = 'cancelled';

            $project->save();

            return $this->projectResponse(
                $project,
                $client->locale,
                'Project cancelled successfully.'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Format Response
    |--------------------------------------------------------------------------
    */

    protected function formatProject(
        ClientProject $project,
        string $locale
    ): array {

        $project->loadMissing('service.translations');

        $serviceTitle = $project->service
            ?->translations
            ->firstWhere('locale', $locale)
            ?->title;

        return [

            'id' => $project->id,
            'title' => $project->title,
            'description' => $project->description,

            'service_id' => $project->service_id,

            'service' => $project->service
                ? [
                    'slug' => $project->service->slug,
                    'title' => $serviceTitle
                        ?? $project->service->slug,
                ]
                : null,

            'status' => $project->status,
            'progress' => $project->progress,

            'started_at' =>
                $project->started_at?->toIso8601String(),

            'completed_at' =>
                $project->completed_at?->toIso8601String(),

            'created_at' =>
                $project->created_at?->toIso8601String(),

            'updated_at' =>
                $project->updated_at?->toIso8601String(),

        ];
    }

    protected function projectResponse(
        ClientProject $project,
        string $locale,
        string $message,
        int $status = 200
    ) {

        return response()->json([
            'is_status' => true,
            'statusCode' => $status,
            'message' => $message,
            'data' => $this->formatProject($project, $locale),
        ], $status);
    }

    protected function notFound()
    {
        return response()->json([
            'is_status' => false,
            'statusCode' => 404,
            'message' => 'Project not found.',
        ], 404);
    }

    protected function invalidStatus(string $message)
    {
        return response()->json([
            'is_status' => false,
            'statusCode' => 409,
            'message' => $message,
        ], 409);
    }
}
