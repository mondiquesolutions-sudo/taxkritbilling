<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'product_group_id', 'item_type', 'name', 'sku', 'barcode',
        'hsn_sac_code', 'description',
        'primary_unit_id', 'secondary_unit_id', 'conversion_rate',
        'purchase_price', 'purchase_tax_inclusive', 'sales_price', 'sales_tax_inclusive',
        'mrp', 'wholesale_price', 'secondary_unit_sales_price',
        'tax_preference', 'gst_rate', 'cgst_rate', 'sgst_rate', 'igst_rate', 'cess_rate',
        'opening_stock', 'opening_stock_value', 'current_stock', 'reorder_level',
        'is_active',
    ];

    protected $casts = [
        'conversion_rate' => 'decimal:4',
        'purchase_price' => 'decimal:2',
        'purchase_tax_inclusive' => 'boolean',
        'sales_price' => 'decimal:2',
        'sales_tax_inclusive' => 'boolean',
        'mrp' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'secondary_unit_sales_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'cgst_rate' => 'decimal:2',
        'sgst_rate' => 'decimal:2',
        'igst_rate' => 'decimal:2',
        'cess_rate' => 'decimal:2',
        'opening_stock' => 'decimal:3',
        'opening_stock_value' => 'decimal:2',
        'current_stock' => 'decimal:3',
        'reorder_level' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    /**
     * Converts any given unit quantity into the product's Primary Unit quantity.
     */
    public function toPrimaryQuantity(float $qty, int $unitId): float
    {
        if ($unitId === (int) $this->primary_unit_id) {
            return $qty;
        }
        if ($this->secondary_unit_id && $unitId === (int) $this->secondary_unit_id) {
            return round($qty * (float) $this->conversion_rate, 3);
        }

        $alt = $this->unitConversions()->where('unit_id', $unitId)->first();
        if ($alt) {
            return round($qty * (float) $alt->conversion_factor, 3);
        }

        return $qty;
    }

    /**
     * Returns formatted stock breakdown in both Secondary & Primary units (e.g., "8 BOX + 4 PCS (100 PCS)")
     */
    public function formattedMultiUnitStock(): string
    {
        $primaryCode = $this->primaryUnit?->short_name ?? 'PCS';
        $stock = (float) $this->current_stock;

        if (!$this->secondary_unit_id || (float) $this->conversion_rate <= 1) {
            return number_format($stock, 2) . ' ' . $primaryCode;
        }

        $secondaryCode = $this->secondaryUnit?->short_name ?? 'BOX';
        $conv = (float) $this->conversion_rate;
        $boxes = floor($stock / $conv);
        $remainder = fmod($stock, $conv);

        return sprintf('%d %s + %s %s (Total: %s %s)', $boxes, $secondaryCode, number_format($remainder, 2), $primaryCode, number_format($stock, 2), $primaryCode);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductGroup::class, 'product_group_id');
    }

    public function primaryUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'primary_unit_id');
    }

    public function secondaryUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'secondary_unit_id');
    }

    public function unitConversions(): HasMany
    {
        return $this->hasMany(ProductUnitConversion::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
