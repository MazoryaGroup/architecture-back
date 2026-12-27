<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ClientProjectFile extends Model
{
    protected $fillable = [
        'category',
        'question_key',
        'description',
    ];

    protected $hidden = [
        'path',
    ];

    protected $attributes = [
        'category' => 'other',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
    ];

    public const CATEGORIES = [
        'property_photo' => 'Property Photo',
        'floor_plan' => 'Floor Plan',
        'design_reference' => 'Design Reference',
        'document' => 'Document',
        'other' => 'Other',
    ];

    public function clientProject(): BelongsTo
    {
        return $this->belongsTo(ClientProject::class);
    }
    public function scopeVisibleToDesignTeam(
        Builder $query
    ): Builder {

        return $query->where(function (Builder $query) {

            $query->whereNull('question_key')
                ->orWhereHas(
                    'clientProject.clientQuestionnaire',
                    fn (Builder $questionnaire) =>
                    $questionnaire->where('status', 'submitted')
                );
        });
    }
}
