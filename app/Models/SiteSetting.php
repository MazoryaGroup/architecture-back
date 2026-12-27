<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $table = 'site_settings';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'phone',
        'email',
        'whatsapp',
        'address_fa',
        'address_en',
        'instagram_url',
        'telegram_url',
        'linkedin_url',
        'map_url',
    ];
}
