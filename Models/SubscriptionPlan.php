<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'code', 'description', 'price_monthly', 'price_yearly',
        'duration_days', 'max_users', 'max_invoices_per_month', 'max_products',
        'web_access', 'android_app_access', 'multi_payment_gateway',
        'gst_reports_enabled', 'features_json', 'is_active',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'web_access' => 'boolean',
        'android_app_access' => 'boolean',
        'multi_payment_gateway' => 'boolean',
        'gst_reports_enabled' => 'boolean',
        'features_json' => 'array',
        'is_active' => 'boolean',
    ];
}
