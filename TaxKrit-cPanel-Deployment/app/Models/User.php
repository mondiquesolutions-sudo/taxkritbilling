<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Allowed Roles: SuperAdmin & Business Staff Roles Only (Client & Vendor Portals Removed)
     */
    public const BUSINESS_ROLES = [
        'business_admin',
        'accountant',
        'sales_executive',
        'inventory_manager',
    ];

    protected $fillable = [
        'business_id', 'default_branch_id', 'name', 'email', 'phone', 'password',
        'role', 'permissions_json', 'android_device_id', 'fcm_token',
        'is_active', 'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password'         => 'hashed',
        'permissions_json' => 'array',
        'is_active'        => 'boolean',
        'last_login_at'    => 'datetime',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isBusinessUser(): bool
    {
        return in_array($this->role, self::BUSINESS_ROLES, true);
    }

    public function getMobileAttribute(): ?string
    {
        return $this->phone;
    }

    public function setMobileAttribute(?string $value): void
    {
        $this->attributes['phone'] = $value;
    }

    public function getStatusAttribute(): string
    {
        return ($this->is_active ?? true) ? 'active' : 'inactive';
    }

    public function setStatusAttribute($value): void
    {
        $this->attributes['is_active'] = ($value === 'active' || $value === '1' || $value === true || $value === 1);
    }

    public function getDisplayRoleAttribute(): string
    {
        return $this->permissions_json['display_role'] ?? $this->role;
    }

    public function getSalaryAttribute(): ?float
    {
        return isset($this->permissions_json['salary']) ? (float)$this->permissions_json['salary'] : null;
    }

    public function getJoiningDateAttribute(): ?string
    {
        return $this->permissions_json['joining_date'] ?? null;
    }

    public function getIcaiRegNoAttribute(): ?string
    {
        return $this->permissions_json['icai_reg_no'] ?? null;
    }

    public function getCaFirmNameAttribute(): ?string
    {
        return $this->permissions_json['ca_firm_name'] ?? null;
    }

    public function getAccessLevelAttribute(): ?string
    {
        return $this->permissions_json['access_level'] ?? null;
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function defaultBranch(): BelongsTo
    {
        return $this->belongsTo(BusinessBranch::class, 'default_branch_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(BusinessBranch::class, 'branch_user', 'user_id', 'business_branch_id')
            ->withPivot('is_default');
    }
}
