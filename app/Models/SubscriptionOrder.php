<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubscriptionOrder extends Model
{
    protected $table = 'subscription_orders';

    protected $fillable = [
        'public_id',
        'client_id',
        'subscription_plan_id',
        'client_subscription_id',
        'replaces_subscription_id',
        'request_key',
        'plan_title_fa',
        'plan_title_en',
        'original_price_rial',
        'discount_percent',
        'discount_rial',
        'referral_reward_id',
        'price_rial',
        'duration_days',
        'analysis_limit',
        'image_limit',
        'panorama_limit',
        'carried_analysis',
        'carried_image',
        'carried_panorama',
        'status',
        'expires_at',
        'paid_at',
    ];

    protected $hidden = [
        'request_key',
        'open_client_key',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'original_price_rial' => 'integer',
        'discount_percent' => 'integer',
        'discount_rial' => 'integer',
        'referral_reward_id' => 'integer',
        'replaces_subscription_id' => 'integer',
        'carried_analysis' => 'integer',
        'carried_image' => 'integer',
        'carried_panorama' => 'integer',
        'price_rial' => 'integer',
        'duration_days' => 'integer',
        'analysis_limit' => 'integer',
        'image_limit' => 'integer',
        'panorama_limit' => 'integer',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
        'payment_review' => 'Payment Review',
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

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            ClientSubscription::class,
            'client_subscription_id'
        );
    }

    public function payment(): HasOne
    {
        return $this->hasOne(
            SubscriptionPayment::class,
            'subscription_order_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForClient(
        Builder $query,
        int $clientId
    ): Builder {

        return $query->where('client_id', $clientId);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            'pending',
            'payment_review',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [
            'pending',
            'payment_review',
        ], true);
    }

    public function priceInToman(): int
    {
        return intdiv($this->price_rial, 10);
    }
    public function invoice(): HasOne
    {
        return $this->hasOne(
            SubscriptionInvoice::class,
            'subscription_order_id'
        );
    }
}
