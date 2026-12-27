<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Blog extends Model
{
    use HasFactory;

    protected $table = 'blogs';

    protected $fillable = [
        'user_id',
        'slug',
        'category',
        'cover_image',
        'is_active',
        'is_featured',
        'published_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected $attributes = [
        'is_active' => false,
        'is_featured' => false,
    ];

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */

    public const CATEGORIES = [
        'architecture' => [
            'fa' => 'معماری',
            'en' => 'Architecture',
        ],
        'interior-design' => [
            'fa' => 'طراحی داخلی',
            'en' => 'Interior Design',
        ],
        'materials' => [
            'fa' => 'متریال و مصالح',
            'en' => 'Materials',
        ],
        'renovation' => [
            'fa' => 'بازسازی',
            'en' => 'Renovation',
        ],
        'trends' => [
            'fa' => 'ترندهای طراحی',
            'en' => 'Design Trends',
        ],
        'news' => [
            'fa' => 'اخبار مجموعه',
            'en' => 'News',
        ],
    ];

    public static function categoryOptions(
        string $locale = 'en'
    ): array {
        return array_map(
            fn ($category) =>
                $category[$locale] ?? $category['en'],
            self::CATEGORIES
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function translations(): HasMany
    {
        return $this->hasMany(BlogTranslation::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $query) {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }
}
