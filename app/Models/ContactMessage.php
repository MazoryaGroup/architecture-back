<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ContactMessage extends Model
{
    use HasFactory;

    protected $table = 'contact_messages';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'locale',
    ];

    protected $attributes = [
        'status' => 'new',
        'locale' => 'fa',
    ];

    public const STATUSES = [
        'new' => 'New',
        'read' => 'Read',
        'resolved' => 'Resolved',
    ];
}
