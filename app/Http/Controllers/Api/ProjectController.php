<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Projects List
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',

            'category' => [
                'sometimes',
                Rule::in(array_keys(Project::CATEGORIES)),
            ],

            'featured' => 'sometimes|boolean',
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $query = Project::active()
            ->whereHas('translations', fn ($query) =>
            $query->where('locale', $locale)
            )
            ->with([
                'translations' => fn ($query) =>
                $query->where('locale', $locale),
            ]);

        if (isset($data['category'])) {
            $query->where('category', $data['category']);
        }

        if (isset($data['featured'])) {
            $query->where(
                'is_featured',
                (bool) $data['featured']
            );
        }

        $projects = $query
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate($data['per_page'] ?? 12)
            ->withQueryString();

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Projects retrieved successfully.',

            'data' => $projects->getCollection()
                ->map(fn (Project $project) =>
                $this->formatProject(
                    $project,
                    $locale
                )
                ),

            'pagination' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'per_page' => $projects->perPage(),
                'total' => $projects->total(),
                'next_page_url' => $projects->nextPageUrl(),
                'prev_page_url' => $projects->previousPageUrl(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Project Details
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, string $slug)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $project = Project::active()
            ->where('slug', $slug)

            ->whereHas('translations', fn ($query) =>
            $query->where('locale', $locale)
            )

            ->with([
                'translations' => fn ($query) =>
                $query->where('locale', $locale),
            ])

            ->first();

        if (!$project) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 404,
                'message' => 'Project not found.',
            ], 404);
        }

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Project retrieved successfully.',
            'data' => $this->formatProject(
                $project,
                $locale,
                true
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */

    public function categories(Request $request)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $categories = collect(
            Project::categoryOptions($locale)
        )->map(function ($name, $slug) {

            return [
                'slug' => $slug,
                'name' => $name,
            ];

        })->values();

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Categories retrieved successfully.',
            'data' => $categories,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Format Response
    |--------------------------------------------------------------------------
    */

    protected function formatProject(
        Project $project,
        string $locale,
        bool $details = false
    ): array {

        $translation = $project->translations->first();

        $data = [
            'id' => $project->id,
            'slug' => $project->slug,

            'category' => $project->category,

            'category_name' =>
                Project::categoryOptions($locale)
                [$project->category] ?? $project->category,

            'title' => $translation->title,
            'summary' => $translation->summary,
            'location' => $translation->location,

            'cover_image' => $project->cover_image
                ? Storage::disk('api_public')->url(
                    $project->cover_image
                )
                : null,

            'year' => $project->year,

            'area' => $project->area !== null
                ? (float) $project->area
                : null,

            'is_featured' => $project->is_featured,
        ];

        if ($details) {

            $data['description'] = $translation->description;

            $data['gallery'] = array_map(
                fn ($image) =>
                Storage::disk('api_public')->url($image),
                $project->gallery ?? []
            );

            $data['meta_title'] = $translation->meta_title;

            $data['meta_description'] =
                $translation->meta_description;
        }

        return $data;
    }
}
