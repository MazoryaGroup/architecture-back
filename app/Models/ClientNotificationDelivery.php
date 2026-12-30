<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientNotificationDelivery extends Model
{
    protected $table = 'client_notification_deliveries';

    protected $fillable = [
        'client_id',
        'event_code',
        'event_key',
        'channel',
        'locale',
        'status',
        'context',
        'attempts',
        'provider_message_id',
        'error_code',
        'available_at',
        'claimed_at',
        'completed_at',
    ];

    protected $casts = [
        'context' => 'array',
        'attempts' => 'integer',
        'available_at' => 'datetime',
        'claimed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $hidden = [
        'context',
        'provider_message_id',
    ];

    protected $attributes = [
        'status' => 'pending',
        'attempts' => 0,
    ];

    public const CHANNELS = [
        'email' => 'Email',
        'sms' => 'SMS',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'accepted' => 'Accepted by Provider',
        'failed' => 'Failed',
        'skipped' => 'Skipped',
        'uncertain' => 'Delivery Uncertain',
        'simulated' => 'Simulated',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(
            ClientNotificationRule::class,
            'event_code',
            'event_code'
        );
    }
}
