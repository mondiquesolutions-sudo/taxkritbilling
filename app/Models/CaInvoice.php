<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaInvoice extends Model
{
    use HasFactory;

    protected $table = 'ca_invoices';

    protected $fillable = [
        'ca_user_id',
        'ca_client_id',
        'invoice_number',
        'invoice_date',
        'due_date',
        'service_category',
        'subtotal',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_fee',
        'payment_status',
        'paid_amount',
        'notes',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date'     => 'date',
        'subtotal'     => 'decimal:2',
        'cgst_amount'  => 'decimal:2',
        'sgst_amount'  => 'decimal:2',
        'igst_amount'  => 'decimal:2',
        'total_fee'    => 'decimal:2',
        'paid_amount'  => 'decimal:2',
    ];

    public function caUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ca_user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(CaClient::class, 'ca_client_id');
    }

    public function getBalanceDueAttribute(): float
    {
        return max(0.00, (float)$this->total_fee - (float)$this->paid_amount);
    }
}
