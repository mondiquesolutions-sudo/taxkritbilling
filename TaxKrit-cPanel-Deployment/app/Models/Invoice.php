<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'party_id', 'document_type', 'document_number',
        'reference_number', 'parent_invoice_id', 'document_date', 'due_date',
        'billing_state_code', 'place_of_supply_state_code', 'place_of_supply_name',
        'is_inter_state', 'reverse_charge', 'gst_supply_type',
        'irn_number', 'eway_bill_number', 'po_number', 'po_date', 'transport_details',
        'billing_address', 'shipping_address',
        'subtotal_amount', 'discount_amount', 'taxable_amount',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'cess_amount', 'total_tax_amount',
        'shipping_charges', 'round_off', 'grand_total', 'paid_amount', 'balance_due',
        'payment_status', 'document_status', 'notes', 'terms_and_conditions', 'created_by',
    ];

    protected $casts = [
        'document_date' => 'date',
        'due_date' => 'date',
        'po_date' => 'date',
        'is_inter_state' => 'boolean',
        'reverse_charge' => 'boolean',
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'cess_amount' => 'decimal:2',
        'total_tax_amount' => 'decimal:2',
        'shipping_charges' => 'decimal:2',
        'round_off' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
    ];

    public function getDocumentTypeLabelAttribute(): string
    {
        return match ($this->document_type) {
            'sales_invoice'  => 'Tax Invoice (Sales)',
            'purchase_bill'  => 'Purchase Invoice',
            'sales_return'   => 'Sales Return / Credit Note',
            'purchase_order' => 'Purchase Order (PO)',
            'quotation'      => 'Quotation / Estimate',
            default          => strtoupper($this->document_type),
        };
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(BusinessBranch::class, 'branch_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function parentInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'parent_invoice_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
