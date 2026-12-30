<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralSetting extends Model
{
    protected $table = 'referral_settings';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'is_active',
        'analysis_reward',
        'image_reward',
        'panorama_reward',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'analysis_reward' => 'integer',
        'image_reward' => 'integer',
        'panorama_reward' => 'integer',
    ];

    public const SETTINGS_ID = 1;

    public static function current(): self
    {
        return static::query()
            ->findOrFail(self::SETTINGS_ID);
    }
}
