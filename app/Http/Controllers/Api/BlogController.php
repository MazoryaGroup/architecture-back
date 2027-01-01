<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BlogController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Blog List
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',

            'category' => [
                'sometimes',
                Rule::in(array_keys(Blog::CATEGORIES)),
            ],

            'featured' => 'sometimes|boolean',
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $query = Blog::published()

            ->whereHas('translations', fn ($query) =>
            $query->where('locale', $locale)
            )

            ->with([
                'author',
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

        $blogs = $query
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->paginate($data['per_page'] ?? 9)
            ->withQueryString();

        return response()->json([

            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Blogs retrieved successfully.',

            'data' => $blogs->getCollection()
                ->map(fn (Blog $blog) =>
                $this->formatBlog($blog, $locale)
                ),

            'pagination' => [
                'current_page' => $blogs->currentPage(),
                'last_page' => $blogs->lastPage(),
                'per_page' => $blogs->perPage(),
                'total' => $blogs->total(),
                'next_page_url' => $blogs->nextPageUrl(),
                'prev_page_url' => $blogs->previousPageUrl(),
            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Blog Details
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, string $slug)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $blog = Blog::published()
            ->where('slug', $slug)

            ->whereHas('translations', fn ($query) =>
            $query->where('locale', $locale)
            )

            ->with([
                'author',
                'translations' => fn ($query) =>
                $query->where('locale', $locale),
            ])

            ->first();

        if (!$blog) {

            return response()->json([
                'is_status' => false,
                'statusCode' => 404,
                'message' => 'Blog not found.',
            ], 404);
        }

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Blog retrieved successfully.',
            'data' => $this->formatBlog(
                $blog,
                $locale,
                true
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Blog Categories
    |--------------------------------------------------------------------------
    */

    public function categories(Request $request)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $categories = collect(
            Blog::categoryOptions($locale)
        )->map(fn ($name, $slug) => [
            'slug' => $slug,
            'name' => $name,
        ])->values();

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

    protected function formatBlog(
        Blog $blog,
        string $locale,
        bool $details = false
    ): array {

        $translation = $blog->translations->first();

        $data = [

            'id' => $blog->id,
            'slug' => $blog->slug,

            'title' => $translation->title,
            'summary' => $translation->summary,

            'category' => $blog->category,

            'category_name' =>
                Blog::categoryOptions($locale)
                [$blog->category] ?? $blog->category,

            'cover_image' => $blog->cover_image
                ? Storage::disk('api_public')->url(
                    $blog->cover_image
                )
                : null,

            'author' => $blog->author?->name,

            'is_featured' => $blog->is_featured,

            'published_at' =>
                ($blog->published_at ?? $blog->created_at)
                    ?->toIso8601String(),

        ];

        if ($details) {

            $data['content'] = $translation->content !== null
                ? (string) str(
                    $translation->content
                )->sanitizeHtml()
                : null;

            $data['meta_title'] =
                $translation->meta_title;

            $data['meta_description'] =
                $translation->meta_description;
        }

        return $data;
    }
}
