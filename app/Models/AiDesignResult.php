<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDesignResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_design_job_id',
        'type',
        'title',
        'disk',
        'file_path',
        'mime_type',
        'width',
        'height',
        'size_bytes',
        'result_data',
        'metadata',
        'sort_order',
    ];

    protected $casts = [
        'result_data' => 'array',
        'metadata' => 'array',
        'width' => 'integer',
        'height' => 'integer',
        'size_bytes' => 'integer',
        'sort_order' => 'integer',
    ];

    protected $hidden = [
        'disk',
        'file_path',
        'metadata',
        'result_data',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(
            AiDesignJob::class,
            'ai_design_job_id'
        );
    }
}
