<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SubscriptionInvoice extends Model
{
    protected $table = 'subscription_invoices';

    public const UPDATED_AT = null;

    protected $fillable = [
        'public_id',
        'invoice_number',
        'subscription_order_id',
        'subscription_payment_id',
        'client_name',
        'plan_title_fa',
        'plan_title_en',
        'amount_rial',
        'currency',
        'duration_days',
        'analysis_limit',
        'image_limit',
        'panorama_limit',
        'payment_gateway',
        'payment_mode',
        'payment_ref_id',
        'subscription_starts_at',
        'subscription_expires_at',
        'paid_at',
        'issued_at',
    ];

    protected $casts = [
        'amount_rial' => 'integer',
        'duration_days' => 'integer',
        'analysis_limit' => 'integer',
        'image_limit' => 'integer',
        'panorama_limit' => 'integer',
        'subscription_starts_at' => 'immutable_datetime',
        'subscription_expires_at' => 'immutable_datetime',
        'paid_at' => 'immutable_datetime',
        'issued_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    protected $attributes = [
        'currency' => 'IRR',
    ];

    /*
    |--------------------------------------------------------------------------
    | Prevent Invoice Changes
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::updating(function () {

            throw new LogicException(
                'Invoices cannot be updated.'
            );

        });

        static::deleting(function () {

            throw new LogicException(
                'Invoices cannot be deleted.'
            );

        });
    }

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

    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            SubscriptionPayment::class,
            'subscription_payment_id'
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

        return $query->whereHas(
            'order',
            fn (Builder $order) =>
            $order->where('client_id', $clientId)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function amountInToman(): int
    {
        return intdiv($this->amount_rial, 10);
    }

    public function isSandbox(): bool
    {
        return $this->payment_mode === 'sandbox';
    }

    public function getLocalizedTitle(
        string $locale = 'fa'
    ): string {

        return $locale === 'en'
            ? $this->plan_title_en
            : $this->plan_title_fa;
    }
}
