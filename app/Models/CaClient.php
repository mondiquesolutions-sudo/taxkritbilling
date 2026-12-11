<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaClient extends Model
{
    use HasFactory;

    protected $table = 'ca_clients';

    protected $fillable = [
        'ca_user_id',
        'linked_business_id',
        'client_name',
        'trade_name',
        'contact_person',
        'email',
        'phone',
        'gstin',
        'pan_number',
        'business_type',
        'annual_turnover',
        'state_code',
        'state_name',
        'city',
        'address',
        'filing_frequency',
        'gstr1_status',
        'gstr3b_status',
        'tax_audit_required',
        'status',
        'notes',
    ];

    protected $casts = [
        'annual_turnover'    => 'decimal:2',
        'tax_audit_required' => 'boolean',
    ];

    public function caUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ca_user_id');
    }

    public function linkedBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'linked_business_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CaDocument::class, 'ca_client_id')->latest();
    }

    public function getFormattedTurnoverAttribute(): string
    {
        return '₹ ' . number_format((float)$this->annual_turnover, 2);
    }

    public function getPanFromGstinAttribute(): ?string
    {
        if ($this->gstin && strlen($this->gstin) === 15) {
            return substr($this->gstin, 2, 10);
        }
        return $this->pan_number;
    }

    public function getIsGstValidAttribute(): bool
    {
        if (!$this->gstin) return false;
        return (bool)preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i', $this->gstin);
    }
}
