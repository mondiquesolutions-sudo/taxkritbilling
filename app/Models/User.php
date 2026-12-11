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
        'business_id', 'default_branch_id', 'name', 'company_name', 'email', 'phone', 'gstin', 'address', 'password',
        'role', 'permissions_json', 'android_device_id', 'fcm_token',
        'google_id', 'avatar',
        'support_email', 'support_phone', 'support_whatsapp', 'support_hours', 'support_website',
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

    /**
     * Strictly resolve this user's OWN Business account.
     * Prevents cross-tenant overlap — each business user has their own isolated business.
     */
    public function getOrResolveBusiness(): ?Business
    {
        // SuperAdmin manages the platform from /superadmin, not a tenant business
        if ($this->isSuperAdmin()) {
            return $this->business_id ? Business::find($this->business_id) : null;
        }

        // If user already has a linked business (never allow sharing Business #1 or a SuperAdmin-owned business)
        if ($this->business_id) {
            $biz = $this->business ?: Business::find($this->business_id);
            $isSuperAdminOwned = $biz && User::where('business_id', $biz->id)->where('role', 'superadmin')->exists();
            if ($biz && (int) $biz->id !== 1 && (!$isSuperAdminOwned || $biz->email === $this->email)) {
                return $biz;
            }
        }

        // Check if a business was registered under this user's email (excluding Business #1)
        $existing = Business::where('email', $this->email)->where('id', '>', 1)->first();
        if ($existing) {
            $this->update(['business_id' => $existing->id]);
            return $existing;
        }

        // For business users without a dedicated business, create their own dedicated, isolated business
        if ($this->isBusinessUser() || empty($this->role) || $this->role === 'business_admin') {
            $bizName = $this->company_name ?: ($this->name . "'s Business");
            $newBiz = Business::create([
                'business_name'  => $bizName,
                'trade_name'     => $this->name,
                'business_type'  => 'proprietorship',
                'email'          => $this->email,
                'phone'          => $this->phone ?: '9999999999',
                'state_code'     => '27',
                'state_name'     => 'Maharashtra',
                'city'           => 'Mumbai',
                'pincode'        => '400001',
                'address_line1'  => 'Business Office',
                'invoice_prefix' => 'INV/',
                'is_active'      => true,
            ]);

            try {
                $branch = BusinessBranch::create([
                    'business_id'    => $newBiz->id,
                    'branch_code'    => 'HO-01',
                    'branch_name'    => 'Head Office',
                    'state_code'     => $newBiz->state_code,
                    'state_name'     => $newBiz->state_name,
                    'city'           => $newBiz->city,
                    'pincode'        => $newBiz->pincode,
                    'address_line1'  => $newBiz->address_line1,
                    'phone'          => $newBiz->phone,
                    'email'          => $newBiz->email,
                    'invoice_prefix' => 'INV/',
                    'is_head_office' => true,
                    'is_active'      => true,
                ]);

                $this->update([
                    'business_id'       => $newBiz->id,
                    'default_branch_id' => $branch->id,
                ]);

                $this->branches()->sync([$branch->id => ['is_default' => true]]);
            } catch (\Throwable $be) {
                $this->update(['business_id' => $newBiz->id]);
            }

            return $newBiz;
        }

        return null;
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
