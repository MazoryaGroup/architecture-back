<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ClientProject extends Model
{
    use HasFactory;

    protected $table = 'client_projects';

    protected $fillable = [
        'service_id',
        'title',
        'description',
    ];

    protected $casts = [
        'progress' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'draft',
        'progress' => 0,
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'in_progress' => 'In Progress',
        'review' => 'Under Review',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForClient(
        Builder $query,
        int $clientId
    ): Builder {

        return $query->where('client_id', $clientId);
    }
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }
    public function clientQuestionnaire(): HasOne
    {
        return $this->hasOne(ClientQuestionnaire::class);
    }
    public function projectFiles(): HasMany
    {
        return $this->hasMany(ClientProjectFile::class);
    }
    public function aiDesignJobs(): HasMany
    {
        return $this->hasMany(AiDesignJob::class);
    }
}
