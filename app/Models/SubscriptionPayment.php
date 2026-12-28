<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubscriptionPayment extends Model
{
    protected $table = 'subscription_payments';

    protected $fillable = [
        'subscription_order_id',
        'gateway',
        'gateway_mode',
        'amount_rial',
        'currency',
        'merchant_fingerprint',
        'authority',
        'ref_id',
        'status',
        'request_code',
        'verify_code',
        'callback_status',
        'fee_rial',
        'error_code',
        'error_message',
        'initiated_at',
        'callback_received_at',
        'verified_at',
    ];

    protected $hidden = [
        'merchant_fingerprint',
        'authority',
        'error_message',
        'recovery_token',
    ];

    protected $attributes = [
        'gateway' => 'zarinpal',
        'gateway_mode' => 'sandbox',
        'currency' => 'IRR',
        'status' => 'created',
    ];

    protected $casts = [
        'amount_rial' => 'integer',
        'request_code' => 'integer',
        'verify_code' => 'integer',
        'fee_rial' => 'integer',
        'initiated_at' => 'datetime',
        'callback_received_at' => 'datetime',
        'verified_at' => 'datetime',
        'recovery_attempts' => 'integer',
        'recovery_last_at' => 'datetime',
        'recovery_next_at' => 'datetime',
    ];

    public const STATUSES = [
        'created' => 'Created',
        'requesting' => 'Requesting',
        'pending' => 'Pending',
        'verification_pending' => 'Verification Pending',
        'verified' => 'Verified',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
        'review' => 'Under Review',
    ];
    public const RECOVERY_STATUSES = [
        'fulfilled' => 'Fulfilled',
        'waiting' => 'Waiting',
        'busy' => 'Verification in progress',
        'verification_review' => 'Verification review',
        'verified_unfulfilled' => 'Verified / Not activated',
        'inquiry_unavailable' => 'Gateway unavailable',
        'manual_review' => 'Manual review',
        'manual_retry' => 'Manual retry queued',
        'manual_retry_processing' => 'Manual retry processing',
        'skipped' => 'Skipped',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionOrder::class,
            'subscription_order_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function isSandbox(): bool
    {
        return $this->gateway_mode === 'sandbox';
    }

    public function amountInToman(): int
    {
        return intdiv($this->amount_rial, 10);
    }
    public function invoice(): HasOne
    {
        return $this->hasOne(
            SubscriptionInvoice::class,
            'subscription_payment_id'
        );
    }
}
