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
        // Gupshup WhatsApp Integration
        'gupshup_api_key',
        'gupshup_app_name',
        'gupshup_source_number',
        'gupshup_enabled',
        // GstZEN & Multi-Provider GST APIs
        'gst_primary_provider',
        'gstzen_api_key',
        'gstzen_token',
        'gstzen_enabled',
        'sandbox_api_key',
        'sandbox_api_secret',
        'sandbox_enabled',
        'mastergst_client_id',
        'mastergst_client_secret',
        'mastergst_enabled',
        'gst_failover_enabled',
        // gstinapi.in Integration
        'gstinapi_key',
        'gstinapi_enabled',
        // AI Reminders
        'ai_reminder_enabled',
        'ai_reminder_whatsapp',
        'ai_reminder_email',
        // Google OAuth Sign-in & Sign-up
        'google_client_id',
        'google_client_secret',
        'google_auth_enabled',
    ];

    protected $casts = [
        'mail_port'                  => 'integer',
        'mail_enabled'               => 'boolean',
        'mail_send_on_license_issue' => 'boolean',
        'mail_send_on_invoice'       => 'boolean',
        'gupshup_enabled'            => 'boolean',
        'gstinapi_enabled'           => 'boolean',
        'gstzen_enabled'             => 'boolean',
        'sandbox_enabled'            => 'boolean',
        'mastergst_enabled'          => 'boolean',
        'gst_failover_enabled'       => 'boolean',
        'ai_reminder_enabled'        => 'boolean',
        'ai_reminder_whatsapp'       => 'boolean',
        'ai_reminder_email'          => 'boolean',
        'google_auth_enabled'        => 'boolean',
    ];
}
