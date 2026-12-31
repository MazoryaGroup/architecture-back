<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function categories(
        Request $request
    ): JsonResponse {

        $validated = $request->validate([

            'lang' => ['nullable', 'in:fa,en'],

        ]);

        $lang = $validated['lang'] ?? 'fa';

        $categories = GalleryCategory::query()

            ->active()

            ->whereHas(
                'items',
                fn ($query) => $query->active()
            )

            ->withCount([
                'items as images_count' =>
                    fn ($query) => $query->active(),
            ])

            ->ordered()

            ->get()

            ->map(fn ($category) => [

                'id' => $category->id,

                'slug' => $category->slug,

                'title' => $lang === 'fa'
                    ? $category->title_fa
                    : $category->title_en,

                'images_count' => $category->images_count,

            ]);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => $categories,

        ]);
    }

    public function index(
        Request $request
    ): JsonResponse {

        $validated = $request->validate([

            'lang' => [
                'nullable', 'in:fa,en'
            ],

            'category' => [
                'nullable', 'string', 'max:160'
            ],

            'per_page' => [
                'nullable', 'integer', 'min:1', 'max:60'
            ],

            'page' => [
                'nullable', 'integer', 'min:1'
            ],

        ]);

        $lang = $validated['lang'] ?? 'fa';

        $query = GalleryItem::query()

            ->published()

            ->with('category')

            ->ordered();

        if (!empty($validated['category'])) {

            $query->whereHas(
                'category',
                fn ($category) => $category->where(
                    'slug',
                    $validated['category']
                )
            );
        }

        $items = $query->paginate(
            (int) ($validated['per_page'] ?? 24)
        );

        $data = $items->getCollection()
            ->map(function ($item) use ($lang) {

                $categoryTitle = $lang === 'fa'
                    ? $item->category->title_fa
                    : $item->category->title_en;

                return [

                    'id' => $item->id,

                    'image_url' => Storage::disk('api_public')
                        ->url($item->image_path),

                    'alt' => $categoryTitle,

                    'category' => [

                        'id' => $item->category->id,

                        'slug' => $item->category->slug,

                        'title' => $categoryTitle,

                    ],

                ];

            })->values();

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => $data,

            'meta' => [

                'current_page' => $items->currentPage(),

                'last_page' => $items->lastPage(),

                'per_page' => $items->perPage(),

                'total' => $items->total(),

            ],

        ]);
    }
}
