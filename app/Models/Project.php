<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Project extends Model
{
    use HasFactory;

    protected $table = 'projects';

    protected $fillable = [
        'slug',
        'category',
        'cover_image',
        'gallery',
        'year',
        'area',
        'is_active',
        'is_featured',
        'sort_order',
    ];

    protected $casts = [
        'gallery' => 'array',
        'year' => 'integer',
        'area' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $attributes = [
        'is_active' => false,
        'is_featured' => false,
        'sort_order' => 0,
    ];

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */

    public const CATEGORIES = [
        'residential' => [
            'fa' => 'مسکونی',
            'en' => 'Residential',
        ],
        'commercial' => [
            'fa' => 'تجاری',
            'en' => 'Commercial',
        ],
        'office' => [
            'fa' => 'اداری',
            'en' => 'Office',
        ],
        'interior' => [
            'fa' => 'طراحی داخلی',
            'en' => 'Interior Design',
        ],
        'renovation' => [
            'fa' => 'بازسازی',
            'en' => 'Renovation',
        ],
        'landscape' => [
            'fa' => 'طراحی محوطه',
            'en' => 'Landscape',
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
        return $this->hasMany(ProjectTranslation::class);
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
}
