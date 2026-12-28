<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class ClientSubscription extends Model
{
    protected $table = 'client_subscriptions';

    protected $fillable = [
        'client_id',
        'subscription_plan_id',
        'type',
        'plan_title_fa',
        'plan_title_en',
        'price_rial',

        'analysis_limit',
        'analysis_remaining',

        'image_limit',
        'image_remaining',

        'panorama_limit',
        'panorama_remaining',

        'status',
        'starts_at',
        'expires_at',
        'cancelled_at',
    ];

    protected $casts = [
        'price_rial' => 'integer',

        'analysis_limit' => 'integer',
        'analysis_remaining' => 'integer',

        'image_limit' => 'integer',
        'image_remaining' => 'integer',

        'panorama_limit' => 'integer',
        'panorama_remaining' => 'integer',

        'starts_at' => 'immutable_datetime',
        'expires_at' => 'immutable_datetime',
        'cancelled_at' => 'immutable_datetime',
    ];

    protected $hidden = [
        'active_client_key',
        'trial_client_key',
    ];

    protected $attributes = [
        'status' => 'active',
        'price_rial' => 0,

        'analysis_limit' => 0,
        'analysis_remaining' => 0,

        'image_limit' => 0,
        'image_remaining' => 0,

        'panorama_limit' => 0,
        'panorama_remaining' => 0,
    ];

    public const STATUSES = [
        'active' => 'Active',
        'expired' => 'Expired',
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

    public function plan(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionPlan::class,
            'subscription_plan_id'
        );
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(
            AiCreditTransaction::class,
            'client_subscription_id'
        );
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

        return $query->where(
            'client_id',
            $clientId
        );
    }

    public function scopeActive(
        Builder $query
    ): Builder {

        $now = now();

        return $query
            ->where('status', 'active')
            ->where('starts_at', '<=', $now)
            ->where('expires_at', '>', $now);
    }

    public function scopeTrial(
        Builder $query
    ): Builder {
        return $query->where('type', 'trial');
    }

    public function scopePaid(
        Builder $query
    ): Builder {
        return $query->where('type', 'paid');
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        $now = now();

        return $this->status === 'active'
            && $this->starts_at !== null
            && $this->starts_at->lte($now)
            && $this->expires_at !== null
            && $this->expires_at->gt($now);
    }

    public function isTrial(): bool
    {
        return $this->type === 'trial';
    }

    public function isPaid(): bool
    {
        return $this->type === 'paid';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || (
                $this->expires_at !== null
                && $this->expires_at->lte(now())
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Quota Helpers
    |--------------------------------------------------------------------------
    */

    public function remainingFor(
        string $operation
    ): int {

        $this->validateOperation($operation);

        return (int) $this->getAttribute(
            $operation . '_remaining'
        );
    }

    public function limitFor(
        string $operation
    ): int {

        $this->validateOperation($operation);

        return (int) $this->getAttribute(
            $operation . '_limit'
        );
    }

    public function hasQuota(
        string $operation
    ): bool {

        return $this->isActive()
            && $this->remainingFor($operation) > 0;
    }

    private function validateOperation(
        string $operation
    ): void {

        if (!array_key_exists(
            $operation,
            SubscriptionPlan::OPERATIONS
        )) {

            throw new InvalidArgumentException(
                'Invalid subscription operation.'
            );
        }
    }

    public function getLocalizedTitle(
        string $locale = 'fa'
    ): string {

        return $locale === 'en'
            ? $this->plan_title_en
            : $this->plan_title_fa;
    }
}
