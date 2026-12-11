<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const SUPPORTED_CURRENCIES = [
        'INR' => ['symbol' => '₹',    'name' => 'Indian Rupee (INR)',       'default_rate' => 1.0000],
        'USD' => ['symbol' => '$',    'name' => 'US Dollar (USD)',          'default_rate' => 84.5000],
        'EUR' => ['symbol' => '€',    'name' => 'Euro (EUR)',               'default_rate' => 91.0000],
        'GBP' => ['symbol' => '£',    'name' => 'British Pound (GBP)',      'default_rate' => 107.0000],
        'AED' => ['symbol' => 'AED ', 'name' => 'UAE Dirham (AED)',         'default_rate' => 23.0000],
        'SGD' => ['symbol' => 'S$',   'name' => 'Singapore Dollar (SGD)',   'default_rate' => 63.0000],
        'AUD' => ['symbol' => 'A$',   'name' => 'Australian Dollar (AUD)',  'default_rate' => 55.0000],
        'CAD' => ['symbol' => 'C$',   'name' => 'Canadian Dollar (CAD)',    'default_rate' => 60.0000],
        'JPY' => ['symbol' => '¥',    'name' => 'Japanese Yen (JPY)',       'default_rate' => 0.5600],
        'SAR' => ['symbol' => 'SAR ', 'name' => 'Saudi Riyal (SAR)',        'default_rate' => 22.5000],
    ];

    protected $fillable = [
        'business_id', 'branch_id', 'bank_account_id', 'party_id', 'document_type', 'document_number',
        'currency_code', 'exchange_rate',
        'reference_number', 'parent_invoice_id', 'document_date', 'due_date',
        'billing_state_code', 'place_of_supply_state_code', 'place_of_supply_name',
        'is_inter_state', 'reverse_charge', 'gst_supply_type',
        'irn_number', 'eway_bill_number', 'po_number', 'po_date', 'transport_details',
        'billing_address', 'shipping_address',
        'subtotal_amount', 'discount_amount', 'taxable_amount',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'cess_amount', 'total_tax_amount',
        'shipping_charges', 'round_off', 'grand_total', 'paid_amount', 'balance_due',
        'payment_status', 'document_status', 'notes', 'terms_and_conditions',
        'vendor_bill_path', 'ai_scan_metadata', 'source_file_path', 'created_by',
    ];

    protected $casts = [
        'document_date' => 'date',
        'due_date' => 'date',
        'po_date' => 'date',
        'is_inter_state' => 'boolean',
        'reverse_charge' => 'boolean',
        'exchange_rate' => 'decimal:4',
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

    public function getCurrencySymbolAttribute(): string
    {
        $code = strtoupper((string) ($this->currency_code ?: 'INR'));
        return self::SUPPORTED_CURRENCIES[$code]['symbol'] ?? ($code . ' ');
    }

    public function getInrEquivalentTotalAttribute(): float
    {
        $rate = (float) ($this->exchange_rate ?: 1.0);
        return round((float) $this->grand_total * ($rate > 0 ? $rate : 1.0), 2);
    }

    public function getDocumentTypeLabelAttribute(): string
    {
        return match ($this->document_type) {
            'sales_invoice'    => 'Tax Invoice (Sales)',
            'proforma_invoice' => 'Proforma Invoice',
            'purchase_bill'    => 'Purchase Invoice',
            'sales_return'     => 'Sales Return / Credit Note',
            'purchase_return'  => 'Purchase Return / Debit Note',
            'purchase_order'   => 'Purchase Order (PO)',
            'quotation'        => 'Quotation / Estimate',
            default            => strtoupper($this->document_type),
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

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessBankAccount::class, 'bank_account_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function parentInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'parent_invoice_id');
    }

    public function childInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'parent_invoice_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getPublicPaymentToken(): string
    {
        return hash_hmac('sha256', $this->id . '|' . $this->business_id . '|' . $this->document_number, (string) config('app.key'));
    }

    public function getPublicPaymentUrl(): string
    {
        return route('invoices.public-pay', [
            'invoice' => $this->id,
            'token'   => $this->getPublicPaymentToken(),
        ]);
    }

    public function getPublicPdfUrl(): string
    {
        return route('invoices.public-pdf', [
            'invoice' => $this->id,
            'token'   => $this->getPublicPaymentToken(),
        ]);
    }
}
