<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientQuestionnaire extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_project_id',
        'questionnaire_id',
        'answers',
        'reference_url',
        'current_step',
        'status',
        'submitted_at',
    ];

    protected $casts = [
        'answers' => 'array',
        'current_step' => 'integer',
        'submitted_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'draft',
        'current_step' => 1,
    ];

    public function clientProject(): BelongsTo
    {
        return $this->belongsTo(ClientProject::class);
    }

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }
    public function aiDesignJobs(): HasMany
    {
        return $this->hasMany(AiDesignJob::class);
    }
}
