<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientReferralReward extends Model
{
    protected $fillable = [
        'client_id',
        'referral_milestone_id',
        'required_referrals',
        'qualified_referral_count',
        'analysis_reward',
        'image_reward',
        'panorama_reward',
        'discount_percent',
        'quota_status',
        'reward_subscription_id',
        'quota_granted_at',
        'discount_status',
        'discount_order_id',
        'discount_reserved_at',
        'discount_redeemed_at',
    ];

    protected $casts = [
        'required_referrals' => 'integer',
        'qualified_referral_count' => 'integer',
        'analysis_reward' => 'integer',
        'image_reward' => 'integer',
        'panorama_reward' => 'integer',
        'discount_percent' => 'integer',
        'quota_granted_at' => 'immutable_datetime',
        'discount_reserved_at' => 'immutable_datetime',
        'discount_redeemed_at' => 'immutable_datetime',
    ];

    protected $attributes = [
        'analysis_reward' => 0,
        'image_reward' => 0,
        'panorama_reward' => 0,
        'discount_percent' => 0,
        'quota_status' => 'none',
        'discount_status' => 'none',
    ];

    public const QUOTA_STATUSES = [
        'none' => 'No quota reward',
        'pending' => 'Pending',
        'granted' => 'Granted',
    ];

    public const DISCOUNT_STATUSES = [
        'none' => 'No discount',
        'available' => 'Available',
        'reserved' => 'Reserved',
        'redeemed' => 'Redeemed',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(
            ReferralMilestone::class,
            'referral_milestone_id'
        );
    }

    public function rewardSubscription(): BelongsTo
    {
        return $this->belongsTo(
            ClientSubscription::class,
            'reward_subscription_id'
        );
    }

    public function discountOrder(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionOrder::class,
            'discount_order_id'
        );
    }
}
