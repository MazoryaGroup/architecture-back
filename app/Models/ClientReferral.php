<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientReferral extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'qualified' => 'Qualified',
        'rewarded' => 'Rewarded',
        'skipped' => 'Skipped',
    ];

    protected $fillable = [
        'referral_code_id',
        'referrer_client_id',
        'referred_client_id',
        'qualifying_order_id',
        'reward_subscription_id',
        'status',
        'analysis_reward',
        'image_reward',
        'panorama_reward',
        'qualified_at',
        'rewarded_at',
        'skip_reason',
    ];

    protected $casts = [
        'analysis_reward' => 'integer',
        'image_reward' => 'integer',
        'panorama_reward' => 'integer',
        'qualified_at' => 'immutable_datetime',
        'rewarded_at' => 'immutable_datetime',
    ];

    protected $attributes = [
        'status' => 'pending',
        'analysis_reward' => 0,
        'image_reward' => 0,
        'panorama_reward' => 0,
    ];

    public function referralCode(): BelongsTo
    {
        return $this->belongsTo(
            ClientReferralCode::class,
            'referral_code_id'
        );
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(
            Client::class,
            'referrer_client_id'
        );
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(
            Client::class,
            'referred_client_id'
        );
    }

    public function qualifyingOrder(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionOrder::class,
            'qualifying_order_id'
        );
    }

    public function rewardSubscription(): BelongsTo
    {
        return $this->belongsTo(
            ClientSubscription::class,
            'reward_subscription_id'
        );
    }
}
