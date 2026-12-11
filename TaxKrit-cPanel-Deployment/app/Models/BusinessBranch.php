<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessBranch extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_name', 'branch_code', 'gstin',
        'state_name', 'state_code', 'address_line1', 'city', 'pincode',
        'phone', 'email', 'invoice_prefix', 'fssai_license',
        'is_head_office', 'is_active',
    ];

    protected $casts = [
        'is_head_office' => 'boolean',
        'is_active'      => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'branch_user', 'business_branch_id', 'user_id')
            ->withPivot('is_default');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'branch_id');
    }
}
