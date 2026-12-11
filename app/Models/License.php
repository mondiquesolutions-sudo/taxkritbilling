<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class License extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'subscription_plan_id', 'license_key', 'status',
        'starts_at', 'expires_at', 'max_users', 'max_android_devices',
        'activated_android_devices', 'allowed_modules', 'last_verified_at',
        'notes', 'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_verified_at' => 'datetime',
        'activated_android_devices' => 'array',
        'allowed_modules' => 'array',
    ];

    public static function generateUniqueLicenseKey(): string
    {
        do {
            $segments = [
                'VYPR',
                strtoupper(Str::random(4)),
                strtoupper(Str::random(4)),
                strtoupper(Str::random(4)),
                strtoupper(Str::random(4)),
            ];
            $key = implode('-', $segments);
        } while (self::where('license_key', $key)->exists());

        return $key;
    }

    public function isValid(): bool
    {
        return in_array($this->status, ['active', 'trial'], true)
            && $this->expires_at->isFuture();
    }

    public function daysRemaining(): int
    {
        if ($this->expires_at->isPast()) {
            return 0;
        }
        return (int) now()->diffInDays($this->expires_at);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
}
