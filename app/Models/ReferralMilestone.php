<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralMilestone extends Model
{
    protected $fillable = [
        'title_fa',
        'title_en',
        'required_referrals',
        'analysis_reward',
        'image_reward',
        'panorama_reward',
        'discount_percent',
        'is_active',
    ];

    protected $attributes = [
        'analysis_reward' => 0,
        'image_reward' => 0,
        'panorama_reward' => 0,
        'discount_percent' => 0,
        'is_active' => false,
    ];

    protected $casts = [
        'required_referrals' => 'integer',
        'analysis_reward' => 'integer',
        'image_reward' => 'integer',
        'panorama_reward' => 'integer',
        'discount_percent' => 'integer',
        'is_active' => 'boolean',
    ];

    public function rewards(): HasMany
    {
        return $this->hasMany(
            ClientReferralReward::class,
            'referral_milestone_id'
        );
    }

    public function getLocalizedTitle(
        string $locale = 'fa'
    ): string {

        return $locale === 'en'
            ? $this->title_en
            : $this->title_fa;
    }
}
