<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AiCreditTransaction extends Model
{
    protected $table = 'ai_credit_transactions';

    public const UPDATED_AT = null;

    protected $fillable = [
        'client_subscription_id',
        'ai_design_job_id',
        'type',
        'operation',
        'credits_delta',
        'balance_after',
        'event_key',
        'reason',
    ];

    protected $casts = [
        'credits_delta' => 'integer',
        'balance_after' => 'integer',
        'created_at' => 'immutable_datetime',
    ];

    protected $hidden = [
        'event_key',
        'reservation_job_key',
        'settlement_job_key',
    ];

    public const TYPES = [
        'grant' => 'Quota Granted',
        'reserve' => 'Quota Reserved',
        'capture' => 'Quota Consumed',
        'refund' => 'Quota Refunded',
        'refund_expired' => 'Refund Expired',
        'expire' => 'Quota Expired',
    ];

    public const OPERATIONS =
        SubscriptionPlan::OPERATIONS;

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException(
                'Credit transactions cannot be updated.'
            );
        });

        static::deleting(function () {
            throw new LogicException(
                'Credit transactions cannot be deleted.'
            );
        });
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            ClientSubscription::class,
            'client_subscription_id'
        );
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(
            AiDesignJob::class,
            'ai_design_job_id'
        );
    }
}
