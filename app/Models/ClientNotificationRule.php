<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientNotificationRule extends Model
{
    protected $table = 'client_notification_rules';

    protected $fillable = [
        'email_enabled',
        'sms_enabled',
        'sms_template_id_fa',
        'sms_template_id_en',
    ];

    protected $casts = [
        'email_enabled' => 'boolean',
        'sms_enabled' => 'boolean',
        'sms_template_id_fa' => 'integer',
        'sms_template_id_en' => 'integer',
    ];

    public const EVENTS = [
        'welcome' => 'Welcome',
        'subscription_purchased' => 'Subscription Purchased',
        'subscription_changed' => 'Subscription Changed',
        'subscription_expiring' => 'Subscription Expiring',
        'ai_analysis_completed' => 'AI Analysis Completed',
        'ai_image_completed' => 'AI Image Completed',
        'referral_rewarded' => 'Referral Rewarded',
        'consultation_confirmed' => 'Consultation Confirmed',
    ];

    public function deliveries(): HasMany
    {
        return $this->hasMany(
            ClientNotificationDelivery::class,
            'event_code',
            'event_code'
        );
    }

    public function smsTemplate(string $locale): ?int
    {
        return $locale === 'fa'
            ? $this->sms_template_id_fa
            : $this->sms_template_id_en;
    }

    public function isChannelEnabled(string $channel): bool
    {
        return match ($channel) {
            'email' => $this->email_enabled,
            'sms' => $this->sms_enabled,
            default => false,
        };
    }
}
