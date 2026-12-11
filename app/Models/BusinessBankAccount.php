<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessBankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'bank_name',
        'account_name',
        'account_type',
        'account_number',
        'ifsc_code',
        'swift_code',
        'branch',
        'upi_id',
        'opening_balance',
        'notes',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'is_default'      => 'boolean',
        'is_active'       => 'boolean',
        'opening_balance' => 'decimal:2',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'bank_account_id');
    }

    public function getDisplayNameAttribute(): string
    {
        $shortAc = strlen($this->account_number) > 4
            ? substr($this->account_number, -4)
            : $this->account_number;

        return "{$this->bank_name} (..{$shortAc})" . ($this->is_default ? ' [Default]' : '');
    }
}
