<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'invoice_id', 'product_id', 'item_name', 'description', 'hsn_sac_code',
        'unit_id', 'unit_short_name', 'conversion_to_primary',
        'quantity', 'primary_unit_quantity', 'unit_price', 'purchase_cost_at_sale',
        'discount_percent', 'discount_amount', 'taxable_value',
        'gst_rate', 'cgst_rate', 'cgst_amount', 'sgst_rate', 'sgst_amount',
        'igst_rate', 'igst_amount', 'cess_rate', 'cess_amount', 'line_total',
    ];

    protected $casts = [
        'conversion_to_primary' => 'decimal:4',
        'quantity' => 'decimal:3',
        'primary_unit_quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'purchase_cost_at_sale' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'taxable_value' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'cgst_rate' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_rate' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_rate' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'cess_rate' => 'decimal:2',
        'cess_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
