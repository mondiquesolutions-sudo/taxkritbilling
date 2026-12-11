<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'business_id', 'channel', 'recipient', 'template_or_event',
        'message_payload', 'provider_response', 'status',
    ];

    protected $casts = [
        'provider_response' => 'array',
    ];
}
