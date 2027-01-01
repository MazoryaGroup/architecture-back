<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Services List
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
            'featured' => 'sometimes|boolean',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $query = Service::active()

            ->whereHas('translations', fn ($query) =>
            $query->where('locale', $locale)
            )

            ->with([
                'translations' => fn ($query) =>
                $query->where('locale', $locale),
            ]);

        if (isset($data['featured'])) {
            $query->where(
                'is_featured',
                (bool) $data['featured']
            );
        }

        $services = $query
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Services retrieved successfully.',

            'data' => $services->map(
                fn (Service $service) =>
                $this->formatService($service)
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Service Details
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, string $slug)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $service = Service::active()

            ->where('slug', $slug)

            ->whereHas('translations', fn ($query) =>
            $query->where('locale', $locale)
            )

            ->with([
                'translations' => fn ($query) =>
                $query->where('locale', $locale),
            ])

            ->first();

        if (!$service) {

            return response()->json([
                'is_status' => false,
                'statusCode' => 404,
                'message' => 'Service not found.',
            ], 404);
        }

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Service retrieved successfully.',

            'data' => $this->formatService(
                $service,
                true
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Format Response
    |--------------------------------------------------------------------------
    */

    protected function formatService(
        Service $service,
        bool $details = false
    ): array {

        $translation = $service->translations->first();

        $data = [
            'id' => $service->id,
            'slug' => $service->slug,
            'title' => $translation->title,
            'summary' => $translation->summary,
            'icon' => $service->icon,

            'cover_image' => $service->cover_image
                ? Storage::disk('api_public')->url(
                    $service->cover_image
                )
                : null,

            'is_featured' => $service->is_featured,
        ];

        if ($details) {

            $data['description'] =
                $translation->description;

            $data['features'] =
                $translation->features ?? [];

            $data['meta_title'] =
                $translation->meta_title;

            $data['meta_description'] =
                $translation->meta_description;
        }

        return $data;
    }
}
