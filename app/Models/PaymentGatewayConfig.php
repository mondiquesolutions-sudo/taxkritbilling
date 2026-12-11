<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentGatewayConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'gateway_name', 'display_label', 'environment',
        'key_id_or_merchant_id', 'key_secret_or_salt', 'webhook_secret',
        'bank_account_name', 'bank_account_number', 'bank_ifsc_code', 'bank_branch',
        'additional_config', 'is_enabled', 'is_default',
    ];

    protected $casts = [
        'additional_config' => 'array',
        'is_enabled'        => 'boolean',
        'is_default'        => 'boolean',
    ];

    protected $hidden = [
        'key_secret_or_salt',
        'webhook_secret',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
