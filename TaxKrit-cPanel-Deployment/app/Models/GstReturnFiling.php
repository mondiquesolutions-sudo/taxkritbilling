<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GstReturnFiling extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'return_type', 'return_period', 'financial_year',
        'status', 'arn_number', 'total_taxable_value',
        'total_igst', 'total_cgst', 'total_sgst', 'total_cess',
        'itc_eligible', 'net_tax_payable', 'payload_json', 'filed_at',
    ];

    protected $casts = [
        'total_taxable_value' => 'decimal:2',
        'total_igst' => 'decimal:2',
        'total_cgst' => 'decimal:2',
        'total_sgst' => 'decimal:2',
        'total_cess' => 'decimal:2',
        'itc_eligible' => 'decimal:2',
        'net_tax_payable' => 'decimal:2',
        'payload_json' => 'array',
        'filed_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
