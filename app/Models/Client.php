<?php

namespace App\Models;

use App\Notifications\ClientResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $table = 'clients';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'token_version',
    ];

    protected $attributes = [
        'locale' => 'fa',
        'is_active' => true,
        'token_version' => 1,
    ];

    protected $casts = [
        'password' => 'hashed',
        'is_active' => 'boolean',
        'token_version' => 'integer',
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | JWT Authentication
    |--------------------------------------------------------------------------
    */

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'token_version' => (int) $this->token_version,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Password Reset Notification
    |--------------------------------------------------------------------------
    */

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(
            new ClientResetPassword($token)
        );
    }
    public function clientProjects(): HasMany
    {
        return $this->hasMany(ClientProject::class);
    }
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }
    public function clientNotifications(): HasMany
    {
        return $this->hasMany(ClientNotification::class);
    }
    public function subscriptions():
    \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClientSubscription::class);
    }
    public function subscriptionOrders(): HasMany
    {
        return $this->hasMany(SubscriptionOrder::class);
    }
    public function referralCode(): HasOne
    {
        return $this->hasOne(ClientReferralCode::class);
    }

    public function sentReferrals(): HasMany
    {
        return $this->hasMany(
            ClientReferral::class,
            'referrer_client_id'
        );
    }

    public function receivedReferral(): HasOne
    {
        return $this->hasOne(
            ClientReferral::class,
            'referred_client_id'
        );
    }
    public function referralRewards(): HasMany
    {
        return $this->hasMany(ClientReferralReward::class);
    }
}
