<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientReferralCode extends Model
{
    protected $fillable = [
        'client_id',
        'code',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(
            ClientReferral::class,
            'referral_code_id'
        );
    }
}
