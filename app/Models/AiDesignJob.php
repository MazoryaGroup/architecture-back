<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiDesignJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_project_id',
        'client_questionnaire_id',
        'parent_job_id',
        'type',
        'provider',
        'model',
        'provider_job_id',
        'request_key',
        'status',
        'input_snapshot',
        'prompt',
        'negative_prompt',
        'attempts',
        'usage_data',
        'cost_amount',
        'cost_currency',
        'error_code',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'input_snapshot' => 'array',
        'usage_data' => 'array',
        'attempts' => 'integer',
        'cost_amount' => 'decimal:6',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $hidden = [
        'input_snapshot',
        'prompt',
        'negative_prompt',
        'provider_job_id',
        'request_key',
        'usage_data',
        'error_message',
        'cost_amount',
        'cost_currency',
    ];

    protected $attributes = [
        'status' => 'queued',
        'attempts' => 0,
    ];

    public const TYPES = [
        'analysis' => 'Analysis',
        'image' => 'Image',
        'panorama' => '360° Panorama',
    ];

    public const STATUSES = [
        'queued' => 'Queued',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
    ];

    public function clientProject(): BelongsTo
    {
        return $this->belongsTo(ClientProject::class);
    }

    public function clientQuestionnaire(): BelongsTo
    {
        return $this->belongsTo(ClientQuestionnaire::class);
    }

    public function parentJob(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_job_id');
    }

    public function childJobs(): HasMany
    {
        return $this->hasMany(self::class, 'parent_job_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(AiDesignResult::class)
            ->orderBy('sort_order');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(
            AiCreditTransaction::class,
            'ai_design_job_id'
        );
    }
}
