<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $table = 'subscription_plans';

    protected $fillable = [
        'slug',
        'title_fa',
        'title_en',
        'description_fa',
        'description_en',
        'type',
        'price_rial',
        'duration_days',
        'analysis_limit',
        'image_limit',
        'panorama_limit',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_rial' => 'integer',
        'duration_days' => 'integer',
        'analysis_limit' => 'integer',
        'image_limit' => 'integer',
        'panorama_limit' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $hidden = [
        'active_trial_key',
    ];

    protected $attributes = [
        'type' => 'paid',
        'price_rial' => 0,
        'duration_days' => 30,
        'analysis_limit' => 0,
        'image_limit' => 0,
        'panorama_limit' => 0,
        'is_active' => false,
        'sort_order' => 0,
    ];

    public const TYPES = [
        'paid' => 'Paid Subscription',
        'trial' => 'Free Trial',
    ];

    public const OPERATIONS = [
        'analysis' => 'AI Analysis',
        'image' => 'AI Image',
        'panorama' => '360° Panorama',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(
            ClientSubscription::class,
            'subscription_plan_id'
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('type', 'paid');
    }

    public function scopeTrial(Builder $query): Builder
    {
        return $query->where('type', 'trial');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function isTrial(): bool
    {
        return $this->type === 'trial';
    }

    public function isPaid(): bool
    {
        return $this->type === 'paid';
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function getLocalizedTitle(
        string $locale = 'fa'
    ): string {

        return $locale === 'en'
            ? $this->title_en
            : $this->title_fa;
    }

    public function getLocalizedDescription(
        string $locale = 'fa'
    ): ?string {

        return $locale === 'en'
            ? $this->description_en
            : $this->description_fa;
    }
}
