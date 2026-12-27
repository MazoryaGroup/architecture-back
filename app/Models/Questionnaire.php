<?php

namespace App\Models;

use App\Filament\Resources\ClientQuestionnaire;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Questionnaire extends Model
{
    protected $fillable = [
        'slug',
        'title_fa',
        'title_en',
        'version',
        'sections',
    ];

    protected $attributes = [
        'version' => 1,
        'status' => 'draft',
        'sections' => '[]',
    ];

    protected $casts = [
        'sections' => 'array',
        'version' => 'integer',
        'published_at' => 'datetime',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
    ];

    public function clientQuestionnaires(): HasMany
    {
        return $this->hasMany(ClientQuestionnaire::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function getLocalizedTitle(string $locale = 'fa'): string
    {
        return $locale === 'en'
            ? $this->title_en
            : $this->title_fa;
    }
}
