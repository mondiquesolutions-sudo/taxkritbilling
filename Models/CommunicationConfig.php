<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunicationConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'mail_mailer',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
        'mail_from_name',
        'mail_reply_to_address',
        'mail_cc_admin_address',
        'mail_enabled',
        'mail_send_on_license_issue',
        'mail_send_on_invoice',
        'mail_footer_signature',
    ];

    protected $casts = [
        'mail_port'                  => 'integer',
        'mail_enabled'               => 'boolean',
        'mail_send_on_license_issue' => 'boolean',
        'mail_send_on_invoice'       => 'boolean',
    ];
}
