<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Party extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'party_code', 'party_type', 'name', 'company_name',
        'contact_person', 'email', 'phone', 'whatsapp_number',
        'gst_registration_type', 'gstin', 'pan_number', 'fssai_license',
        'duns_number', 'iec_code', 'cin_number',
        'billing_address', 'billing_city', 'billing_state_name', 'billing_state_code',
        'billing_pincode', 'billing_country',
        'shipping_address', 'shipping_city', 'shipping_state_name', 'shipping_state_code', 'shipping_pincode',
        'credit_limit', 'credit_period_days', 'opening_balance', 'opening_balance_type',
        'current_receivable', 'current_payable',
        'bank_account_number', 'bank_ifsc_code', 'bank_name', 'upi_id',
        'portal_access', 'is_active',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'current_receivable' => 'decimal:2',
        'current_payable' => 'decimal:2',
        'portal_access' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function (Party $party) {
            if (empty($party->party_code)) {
                $prefix = match ($party->party_type) {
                    'vendor' => 'VND-',
                    'client' => 'CLT-',
                    default  => 'PRT-',
                };
                $count = static::where('business_id', $party->business_id)->count() + 1;
                $party->party_code = $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            }
            if (empty($party->phone)) {
                $party->phone = '-';
            }
            if (empty($party->billing_state_name)) {
                $party->billing_state_name = 'Maharashtra';
            }
        });
    }

    public function getFullBillingAddressAttribute(): string
    {
        return collect([
            $this->billing_address,
            $this->billing_city,
            $this->billing_state_name ? "{$this->billing_state_code} - {$this->billing_state_name}" : null,
            $this->billing_pincode,
        ])->filter()->implode(', ');
    }

    public function getFullShippingAddressAttribute(): string
    {
        if (empty($this->shipping_address) && empty($this->shipping_city)) {
            return $this->full_billing_address;
        }

        return collect([
            $this->shipping_address,
            $this->shipping_city,
            $this->shipping_state_name ? "{$this->shipping_state_code} - {$this->shipping_state_name}" : null,
            $this->shipping_pincode,
        ])->filter()->implode(', ');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
