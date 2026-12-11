<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'business_id', 'product_id', 'voucher_type', 'voucher_id',
        'unit_id', 'quantity_entered', 'primary_unit_quantity',
        'unit_cost', 'balance_after', 'movement_date', 'remarks',
    ];

    protected $casts = [
        'quantity_entered' => 'decimal:3',
        'primary_unit_quantity' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'balance_after' => 'decimal:3',
        'movement_date' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
