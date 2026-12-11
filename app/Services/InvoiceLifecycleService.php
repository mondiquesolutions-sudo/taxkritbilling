<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessBranch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;

class InvoiceLifecycleService
{
    public function __construct(
        protected GstCalculationAndReportService $gstService,
        protected AccountingAndReportService $accountingService
    ) {}

    /**
     * Create any of the 5 Document Types:
     * sales_invoice, purchase_bill, sales_return, purchase_order, quotation
     * Supports Multi-Branch GSTIN origin state calculation!
     */
    public static function ensureMultiCurrencySchema(): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('invoices')) {
                \Illuminate\Support\Facades\Schema::table('invoices', function ($table) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'currency_code')) {
                        $table->string('currency_code', 10)->default('INR')->after('document_number');
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'exchange_rate')) {
                        $table->decimal('exchange_rate', 12, 4)->default(1.0000)->after('currency_code');
                    }
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public function createDocument(Business $business, array $data): Invoice
    {
        self::ensureMultiCurrencySchema();
        return DB::transaction(function () use ($business, $data) {
            /** @var Party $party */
            $party = Party::where('business_id', $business->id)->findOrFail($data['party_id']);
            $docType = $data['document_type'];

            $branch = null;
            if (!empty($data['branch_id'])) {
                $branch = BusinessBranch::where('business_id', $business->id)->find($data['branch_id']);
            }
            $originStateCode = $branch?->state_code ?: $business->state_code;

            $placeOfSupplyCode = $data['place_of_supply_state_code'] ?? $party->billing_state_code ?? $originStateCode;
            $placeOfSupplyName = GstCalculationAndReportService::GST_STATES[$placeOfSupplyCode] ?? $party->billing_state_name ?? $business->state_name;
            $isInterState = trim((string) $originStateCode) !== trim((string) $placeOfSupplyCode);

            $subtotal = 0.00;
            $totalDiscount = 0.00;
            $totalTaxable = 0.00;
            $totalCgst = 0.00;
            $totalSgst = 0.00;
            $totalIgst = 0.00;
            $totalCess = 0.00;
            $preparedLines = [];

            foreach ($data['items'] as $line) {
                /** @var Product $product */
                $product = Product::where('business_id', $business->id)->findOrFail($line['product_id']);
                $unitId = (int) ($line['unit_id'] ?? $product->primary_unit_id);
                $unit = Unit::find($unitId);

                $quantity = (float) $line['quantity'];
                $primaryQty = $product->toPrimaryQuantity($quantity, $unitId);
                $convFactor = $quantity > 0 ? round($primaryQty / $quantity, 4) : 1.0000;

                $unitPrice = isset($line['unit_price'])
                    ? (float) $line['unit_price']
                    : (in_array($docType, ['purchase_bill', 'purchase_order'], true)
                        ? (float) $product->purchase_price * $convFactor
                        : (float) $product->sales_price * $convFactor);

                $discountPct = (float) ($line['discount_percent'] ?? 0);
                $gstRate = isset($line['gst_rate']) ? (float) $line['gst_rate'] : (float) $product->gst_rate;
                $cessRate = isset($line['cess_rate']) ? (float) $line['cess_rate'] : (float) $product->cess_rate;

                $calc = $this->gstService->calculateLineTax(
                    $quantity,
                    $unitPrice,
                    $discountPct,
                    $gstRate,
                    $cessRate,
                    $isInterState
                );

                $subtotal += $calc['gross_amount'];
                $totalDiscount += $calc['discount_amount'];
                $totalTaxable += $calc['taxable_value'];
                $totalCgst += $calc['cgst_amount'];
                $totalSgst += $calc['sgst_amount'];
                $totalIgst += $calc['igst_amount'];
                $totalCess += $calc['cess_amount'];

                $preparedLines[] = [
                    'product'               => $product,
                    'product_id'            => $product->id,
                    'item_name'             => $product->name,
                    'description'           => $line['description'] ?? $product->description,
                    'hsn_sac_code'          => $line['hsn_sac_code'] ?? $product->hsn_sac_code,
                    'unit_id'               => $unitId,
                    'unit_short_name'       => $unit?->short_name ?? 'PCS',
                    'conversion_to_primary' => $convFactor,
                    'quantity'              => $quantity,
                    'primary_unit_quantity' => $primaryQty,
                    'unit_price'            => $unitPrice,
                    'purchase_cost_at_sale' => (float) $product->purchase_price,
                    'discount_percent'      => $discountPct,
                    'discount_amount'       => $calc['discount_amount'],
                    'taxable_value'         => $calc['taxable_value'],
                    'gst_rate'              => $calc['gst_rate'],
                    'cgst_rate'             => $calc['cgst_rate'],
                    'cgst_amount'           => $calc['cgst_amount'],
                    'sgst_rate'             => $calc['sgst_rate'],
                    'sgst_amount'           => $calc['sgst_amount'],
                    'igst_rate'             => $calc['igst_rate'],
                    'igst_amount'           => $calc['igst_amount'],
                    'cess_rate'             => $calc['cess_rate'],
                    'cess_amount'           => $calc['cess_amount'],
                    'line_total'            => $calc['line_total'],
                ];
            }

            $totalTax = round($totalCgst + $totalSgst + $totalIgst + $totalCess, 2);
            $shipping = round((float) ($data['shipping_charges'] ?? 0), 2);
            $exactGrandTotal = $totalTaxable + $totalTax + $shipping;
            $roundedGrandTotal = round($exactGrandTotal);
            $roundOff = round($roundedGrandTotal - $exactGrandTotal, 2);

            $supplyType = $this->gstService->classifySupplyType($party, $isInterState, $roundedGrandTotal);
            $docNumber = !empty($data['document_number']) ? (string) $data['document_number'] : $this->generateNextDocumentNumber($business, $docType);
            if (Invoice::where('business_id', $business->id)->where('document_type', $docType)->where('document_number', $docNumber)->exists()) {
                $docNumber = $this->generateNextDocumentNumber($business, $docType);
            }

            $isNonFinancial = in_array($docType, ['quotation', 'purchase_order', 'proforma_invoice'], true);
            $invSettings = $business->resolved_invoice_settings;

            $currCode = strtoupper(trim((string) ($data['currency_code'] ?? $business->currency_code ?? 'INR'))) ?: 'INR';
            $exchRate = (float) ($data['exchange_rate'] ?? (\App\Models\Invoice::SUPPORTED_CURRENCIES[$currCode]['default_rate'] ?? 1.0000));
            if ($currCode === 'INR' || $exchRate <= 0) {
                $exchRate = 1.0000;
            }

            $invoice = Invoice::create([
                'business_id'                => $business->id,
                'branch_id'                  => $branch?->id,
                'bank_account_id'            => $data['bank_account_id'] ?? ($business->bankAccounts()->where('is_default', true)->value('id') ?: null),
                'party_id'                   => $party->id,
                'document_type'              => $docType,
                'document_number'            => $docNumber,
                'currency_code'              => $currCode,
                'exchange_rate'              => round($exchRate, 4),
                'reference_number'           => $data['reference_number'] ?? null,
                'parent_invoice_id'          => $data['parent_invoice_id'] ?? null,
                'document_date'              => $data['document_date'] ?? now()->toDateString(),
                'due_date'                   => $data['due_date'] ?? now()->addDays($party->credit_period_days ?: 30)->toDateString(),
                'billing_state_code'         => $originStateCode,
                'place_of_supply_state_code' => $placeOfSupplyCode,
                'place_of_supply_name'       => $placeOfSupplyName,
                'is_inter_state'             => $isInterState,
                'reverse_charge'             => (bool) ($data['reverse_charge'] ?? false),
                'gst_supply_type'            => $supplyType,
                'eway_bill_number'           => $data['eway_bill_number'] ?? ($invSettings['default_eway_number'] ?: null),
                'po_number'                  => $data['po_number'] ?? ($invSettings['default_po_number'] ?: null),
                'po_date'                    => $data['po_date'] ?? null,
                'transport_details'          => $data['transport_details'] ?? ($invSettings['default_transport'] ?: null),
                'billing_address'            => $data['billing_address'] ?? $party->full_billing_address,
                'shipping_address'           => $data['shipping_address'] ?? $party->full_shipping_address,
                'subtotal_amount'            => round($subtotal, 2),
                'discount_amount'            => round($totalDiscount, 2),
                'taxable_amount'             => round($totalTaxable, 2),
                'cgst_amount'                => round($totalCgst, 2),
                'sgst_amount'                => round($totalSgst, 2),
                'igst_amount'                => round($totalIgst, 2),
                'cess_amount'                => round($totalCess, 2),
                'total_tax_amount'           => $totalTax,
                'shipping_charges'           => $shipping,
                'round_off'                  => $roundOff,
                'grand_total'                => $roundedGrandTotal,
                'paid_amount'                => 0.00,
                'balance_due'                => $isNonFinancial ? 0.00 : $roundedGrandTotal,
                'payment_status'             => $isNonFinancial ? 'not_applicable' : 'unpaid',
                'document_status'            => $data['document_status'] ?? 'confirmed',
                'notes'                      => $data['notes'] ?? null,
                'terms_and_conditions'       => $data['terms_and_conditions'] ?? $business->terms_and_conditions,
                'created_by'                 => $data['created_by'] ?? null,
            ]);

            foreach ($preparedLines as $lineData) {
                /** @var Product $product */
                $product = $lineData['product'];
                unset($lineData['product']);
                $lineData['invoice_id'] = $invoice->id;
                InvoiceItem::create($lineData);

                // Stock Impact for Goods
                if ($product->item_type === 'product' && !$isNonFinancial) {
                    $this->applyStockMovement($business->id, $product, $invoice, $lineData);
                }
            }

            // Update Party Ledger Balances & Post Double-Entry Accounting Journals
            if (!$isNonFinancial) {
                $this->updatePartyBalanceOnInvoice($party, $docType, $roundedGrandTotal);
                $this->accountingService->postInvoiceJournalEntry($invoice);
            }

            // Optional Instant Payment Received at Invoice Creation
            if (!empty($data['initial_payment_amount']) && (float) $data['initial_payment_amount'] > 0 && !$isNonFinancial) {
                $this->recordPayment($business, [
                    'party_id'        => $party->id,
                    'invoice_id'      => $invoice->id,
                    'payment_type'    => $docType === 'purchase_bill' ? 'payment_made' : 'payment_received',
                    'amount'          => (float) $data['initial_payment_amount'],
                    'payment_mode'    => $data['payment_mode'] ?? 'upi_qr',
                    'reference_notes' => 'Recorded against ' . $invoice->document_number,
                ]);
                $invoice->refresh();
            }

            return $invoice->load(['party', 'items', 'branch']);
        });
    }

    /**
     * Record Payment Received (from Client) or Payment Made (to Vendor)
     */
    public function recordPayment(Business $business, array $data): Payment
    {
        return DB::transaction(function () use ($business, $data) {
            /** @var Party $party */
            $party = Party::where('business_id', $business->id)->findOrFail($data['party_id']);
            $amount = round((float) $data['amount'], 2);
            $paymentType = $data['payment_type'] ?? 'payment_received';

            $existingPending = !empty($data['gateway_order_id'])
                ? Payment::where('business_id', $business->id)
                    ->where('gateway_order_id', $data['gateway_order_id'])
                    ->where('status', 'Pending')
                    ->first()
                : null;

            if ($existingPending) {
                $existingPending->update([
                    'payment_date'           => $data['payment_date'] ?? now(),
                    'amount'                 => $amount,
                    'payment_mode'           => $data['payment_mode'] ?? $existingPending->payment_mode,
                    'gateway_transaction_id' => $data['gateway_transaction_id'] ?? $existingPending->gateway_transaction_id,
                    'gateway_signature'      => $data['gateway_signature'] ?? $existingPending->gateway_signature,
                    'gateway_response_json'  => $data['gateway_response_json'] ?? $existingPending->gateway_response_json,
                    'status'                 => $data['status'] ?? 'Success',
                    'reference_notes'        => $data['reference_notes'] ?? $existingPending->reference_notes,
                    'created_by'             => $data['created_by'] ?? $existingPending->created_by,
                ]);
                $payment = $existingPending->fresh();
            } else {
                $paymentNumber = $data['payment_number']
                    ?? ($business->receipt_prefix . str_pad((string) (Payment::where('business_id', $business->id)->count() + 1), 5, '0', STR_PAD_LEFT));

                $payment = Payment::create([
                    'business_id'            => $business->id,
                    'party_id'               => $party->id,
                    'invoice_id'             => $data['invoice_id'] ?? null,
                    'payment_number'         => $paymentNumber,
                    'payment_type'           => $paymentType,
                    'payment_date'           => $data['payment_date'] ?? now(),
                    'amount'                 => $amount,
                    'payment_mode'           => $data['payment_mode'] ?? 'upi_qr',
                    'gateway_order_id'       => $data['gateway_order_id'] ?? null,
                    'gateway_transaction_id' => $data['gateway_transaction_id'] ?? null,
                    'gateway_signature'      => $data['gateway_signature'] ?? null,
                    'gateway_response_json'  => $data['gateway_response_json'] ?? null,
                    'status'                 => $data['status'] ?? 'Success',
                    'reference_notes'        => $data['reference_notes'] ?? null,
                    'created_by'             => $data['created_by'] ?? null,
                ]);
            }

            if ($payment->status === 'Success') {
                if (!empty($data['invoice_id'])) {
                    $invoice = Invoice::where('business_id', $business->id)->find($data['invoice_id']);
                    if ($invoice) {
                        $newPaid = round((float) $invoice->paid_amount + $amount, 2);
                        $newBalance = max(0.00, round((float) $invoice->grand_total - $newPaid, 2));
                        $status = $newBalance <= 0.00 ? 'paid' : 'partial';

                        $invoice->update([
                            'paid_amount'    => $newPaid,
                            'balance_due'    => $newBalance,
                            'payment_status' => $status,
                        ]);
                    }
                }

                if ($paymentType === 'payment_received') {
                    $party->decrement('current_receivable', min((float) $party->current_receivable, $amount));
                } else {
                    $party->decrement('current_payable', min((float) $party->current_payable, $amount));
                }

                $this->accountingService->postPaymentJournalEntry($payment);
            }

            return $payment;
        });
    }

    protected function applyStockMovement(int $businessId, Product $product, Invoice $invoice, array $lineData): void
    {
        $primaryQty = (float) $lineData['primary_unit_quantity'];

        // Sales Invoice reduces stock; Purchase Bill and Sales Return increase stock
        $signedQty = match ($invoice->document_type) {
            'sales_invoice' => -$primaryQty,
            'purchase_bill', 'sales_return' => +$primaryQty,
            default => 0.0,
        };

        if ($signedQty == 0.0) {
            return;
        }

        $newBalance = round((float) $product->current_stock + $signedQty, 3);
        $product->update(['current_stock' => $newBalance]);

        $voucherType = match ($invoice->document_type) {
            'sales_invoice' => 'sales',
            'purchase_bill' => 'purchase',
            'sales_return'  => 'sales_return',
            default         => 'adjustment',
        };

        StockMovement::create([
            'business_id'           => $businessId,
            'product_id'            => $product->id,
            'voucher_type'          => $voucherType,
            'voucher_id'            => $invoice->id,
            'unit_id'               => $lineData['unit_id'],
            'quantity_entered'      => $lineData['quantity'],
            'primary_unit_quantity' => $signedQty,
            'unit_cost'             => $lineData['unit_price'],
            'balance_after'         => $newBalance,
            'movement_date'         => $invoice->document_date,
            'remarks'               => $invoice->document_number,
        ]);
    }

    protected function updatePartyBalanceOnInvoice(Party $party, string $docType, float $amount): void
    {
        if ($docType === 'sales_invoice') {
            $party->increment('current_receivable', $amount);
        } elseif ($docType === 'purchase_bill') {
            $party->increment('current_payable', $amount);
        } elseif ($docType === 'sales_return') {
            $party->decrement('current_receivable', min((float) $party->current_receivable, $amount));
        }
    }

    public function generateNextDocumentNumber(Business $business, string $docType): string
    {
        $prefix = match ($docType) {
            'sales_invoice'    => $business->invoice_prefix ?? 'INV-',
            'proforma_invoice' => $business->proforma_prefix ?? 'PI-',
            'purchase_bill'    => $business->purchase_prefix ?? 'PUR-',
            'sales_return'     => $business->sales_return_prefix ?? 'SRN-',
            'purchase_order'   => $business->po_prefix ?? 'PO-',
            'quotation'        => $business->quotation_prefix ?? 'QTN-',
            default            => 'DOC-',
        };

        $yearPrefix = $prefix . date('Y') . '-';
        $existingNumbers = Invoice::where('business_id', $business->id)
            ->where('document_type', $docType)
            ->pluck('document_number');

        $maxSeq = 0;
        foreach ($existingNumbers as $num) {
            if (str_starts_with((string) $num, $yearPrefix)) {
                $tail = (int) substr((string) $num, strlen($yearPrefix));
                if ($tail > $maxSeq) {
                    $maxSeq = $tail;
                }
            }
        }

        $seq = max($existingNumbers->count() + 1, $maxSeq + 1);
        $candidate = $yearPrefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        while (
            Invoice::where('business_id', $business->id)
                ->where('document_type', $docType)
                ->where('document_number', $candidate)
                ->exists()
        ) {
            $seq++;
            $candidate = $yearPrefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Delete any Document (Sales Invoice, Purchase Bill, Sales Return, PO, Quotation)
     * Reverses Stock Movements, Party Balances, Journal Entries, and associated Payments.
     */
    public function deleteDocument(Business $business, Invoice $invoice): bool
    {
        return DB::transaction(function () use ($business, $invoice) {
            abort_if($invoice->business_id !== $business->id, 403);

            // 1. Revert financial impacts (stock, party balances, journal entries, payments)
            $this->revertDocumentFinancials($invoice);

            // 2. Delete invoice items
            $invoice->items()->delete();

            // 3. Delete invoice
            return (bool) $invoice->delete();
        });
    }

    /**
     * Update an existing Document (Sales Invoice, Purchase Bill, Sales Return, PO, Quotation)
     * Reverts previous financial impacts, applies new lines/totals, updates stock and journal entries.
     */
    public function updateDocument(Business $business, Invoice $invoice, array $data): Invoice
    {
        self::ensureMultiCurrencySchema();
        return DB::transaction(function () use ($business, $invoice, $data) {
            abort_if($invoice->business_id !== $business->id, 403);

            // 1. Revert previous state financials
            $this->revertDocumentFinancials($invoice);

            // 2. Clear old items
            $invoice->items()->delete();

            // 3. Recalculate with new data
            $party = Party::where('business_id', $business->id)->findOrFail($data['party_id'] ?? $invoice->party_id);
            $docType = $invoice->document_type;

            $branch = null;
            if (array_key_exists('branch_id', $data)) {
                $branch = !empty($data['branch_id']) ? BusinessBranch::where('business_id', $business->id)->find($data['branch_id']) : null;
            } elseif ($invoice->branch_id) {
                $branch = BusinessBranch::where('business_id', $business->id)->find($invoice->branch_id);
            }
            $originStateCode = $branch?->state_code ?: $business->state_code;

            $placeOfSupplyCode = $data['place_of_supply_state_code'] ?? $invoice->place_of_supply_state_code ?? $party->billing_state_code ?? $originStateCode;
            $placeOfSupplyName = GstCalculationAndReportService::GST_STATES[$placeOfSupplyCode] ?? $party->billing_state_name ?? $business->state_name;
            $isInterState = trim((string) $originStateCode) !== trim((string) $placeOfSupplyCode);

            $subtotal = 0.00;
            $totalDiscount = 0.00;
            $totalTaxable = 0.00;
            $totalCgst = 0.00;
            $totalSgst = 0.00;
            $totalIgst = 0.00;
            $totalCess = 0.00;
            $preparedLines = [];

            foreach ($data['items'] as $line) {
                $product = Product::where('business_id', $business->id)->findOrFail($line['product_id']);
                $unitId = (int) ($line['unit_id'] ?? $product->primary_unit_id);
                $unit = Unit::find($unitId);

                $quantity = (float) $line['quantity'];
                $primaryQty = $product->toPrimaryQuantity($quantity, $unitId);
                $convFactor = $quantity > 0 ? round($primaryQty / $quantity, 4) : 1.0000;

                $unitPrice = isset($line['unit_price'])
                    ? (float) $line['unit_price']
                    : (in_array($docType, ['purchase_bill', 'purchase_order'], true)
                        ? (float) $product->purchase_price * $convFactor
                        : (float) $product->sales_price * $convFactor);

                $discountPct = (float) ($line['discount_percent'] ?? 0);
                $gstRate = isset($line['gst_rate']) ? (float) $line['gst_rate'] : (float) $product->gst_rate;
                $cessRate = isset($line['cess_rate']) ? (float) $line['cess_rate'] : (float) $product->cess_rate;

                $calc = $this->gstService->calculateLineTax(
                    $quantity,
                    $unitPrice,
                    $discountPct,
                    $gstRate,
                    $cessRate,
                    $isInterState
                );

                $subtotal += $calc['gross_amount'];
                $totalDiscount += $calc['discount_amount'];
                $totalTaxable += $calc['taxable_value'];
                $totalCgst += $calc['cgst_amount'];
                $totalSgst += $calc['sgst_amount'];
                $totalIgst += $calc['igst_amount'];
                $totalCess += $calc['cess_amount'];

                $preparedLines[] = [
                    'product'               => $product,
                    'product_id'            => $product->id,
                    'item_name'             => $product->name,
                    'description'           => $line['description'] ?? $product->description,
                    'hsn_sac_code'          => $line['hsn_sac_code'] ?? $product->hsn_sac_code,
                    'unit_id'               => $unitId,
                    'unit_short_name'       => $unit?->short_name ?? 'PCS',
                    'conversion_to_primary' => $convFactor,
                    'quantity'              => $quantity,
                    'primary_unit_quantity' => $primaryQty,
                    'unit_price'            => $unitPrice,
                    'purchase_cost_at_sale' => (float) $product->purchase_price,
                    'discount_percent'      => $discountPct,
                    'discount_amount'       => $calc['discount_amount'],
                    'taxable_value'         => $calc['taxable_value'],
                    'gst_rate'              => $calc['gst_rate'],
                    'cgst_rate'             => $calc['cgst_rate'],
                    'cgst_amount'           => $calc['cgst_amount'],
                    'sgst_rate'             => $calc['sgst_rate'],
                    'sgst_amount'           => $calc['sgst_amount'],
                    'igst_rate'             => $calc['igst_rate'],
                    'igst_amount'           => $calc['igst_amount'],
                    'cess_rate'             => $calc['cess_rate'],
                    'cess_amount'           => $calc['cess_amount'],
                    'line_total'            => $calc['line_total'],
                ];
            }

            $totalTax = round($totalCgst + $totalSgst + $totalIgst + $totalCess, 2);
            $shipping = round((float) ($data['shipping_charges'] ?? $invoice->shipping_charges ?? 0), 2);
            $exactGrandTotal = $totalTaxable + $totalTax + $shipping;
            $roundedGrandTotal = round($exactGrandTotal);
            $roundOff = round($roundedGrandTotal - $exactGrandTotal, 2);

            $supplyType = $this->gstService->classifySupplyType($party, $isInterState, $roundedGrandTotal);
            $isNonFinancial = in_array($docType, ['quotation', 'purchase_order', 'proforma_invoice'], true);

            $overrideStatus = $data['payment_status_override'] ?? null;
            if ($isNonFinancial) {
                $newPaidAmount = 0.00;
                $newBalanceDue = 0.00;
                $newPaymentStatus = 'not_applicable';
            } elseif ($overrideStatus === 'paid') {
                $newPaidAmount = $roundedGrandTotal;
                $newBalanceDue = 0.00;
                $newPaymentStatus = 'paid';
            } elseif ($overrideStatus === 'unpaid') {
                $newPaidAmount = 0.00;
                $newBalanceDue = $roundedGrandTotal;
                $newPaymentStatus = 'unpaid';
            } else {
                $newPaidAmount = (float) $invoice->paid_amount;
                $newBalanceDue = max(0.00, round($roundedGrandTotal - $newPaidAmount, 2));
                $newPaymentStatus = $newPaidAmount >= $roundedGrandTotal ? 'paid' : ($newPaidAmount > 0 ? 'partial' : 'unpaid');
            }

            $currCode = strtoupper(trim((string) ($data['currency_code'] ?? $invoice->currency_code ?? 'INR'))) ?: 'INR';
            $exchRate = (float) ($data['exchange_rate'] ?? $invoice->exchange_rate ?? 1.0000);
            if ($currCode === 'INR' || $exchRate <= 0) {
                $exchRate = 1.0000;
            }

            $invoice->update([
                'party_id'                   => $party->id,
                'branch_id'                  => array_key_exists('branch_id', $data) ? $branch?->id : $invoice->branch_id,
                'bank_account_id'            => array_key_exists('bank_account_id', $data) ? $data['bank_account_id'] : $invoice->bank_account_id,
                'currency_code'              => $currCode,
                'exchange_rate'              => round($exchRate, 4),
                'document_date'              => $data['document_date'] ?? $invoice->document_date,
                'due_date'                   => $data['due_date'] ?? $invoice->due_date,
                'place_of_supply_state_code' => $placeOfSupplyCode,
                'place_of_supply_name'       => $placeOfSupplyName,
                'is_inter_state'             => $isInterState,
                'reverse_charge'             => (bool) ($data['reverse_charge'] ?? $invoice->reverse_charge),
                'gst_supply_type'            => $supplyType,
                'reference_number'           => $data['reference_number'] ?? $invoice->reference_number,
                'po_number'                  => $data['po_number'] ?? $invoice->po_number,
                'po_date'                    => $data['po_date'] ?? $invoice->po_date,
                'transport_details'          => $data['transport_details'] ?? $invoice->transport_details,
                'eway_bill_number'           => $data['eway_bill_number'] ?? $invoice->eway_bill_number,
                'billing_address'            => $data['billing_address'] ?? $invoice->billing_address,
                'shipping_address'           => $data['shipping_address'] ?? $invoice->shipping_address,
                'subtotal_amount'            => round($subtotal, 2),
                'discount_amount'            => round($totalDiscount, 2),
                'taxable_amount'             => round($totalTaxable, 2),
                'cgst_amount'                => round($totalCgst, 2),
                'sgst_amount'                => round($totalSgst, 2),
                'igst_amount'                => round($totalIgst, 2),
                'cess_amount'                => round($totalCess, 2),
                'total_tax_amount'           => $totalTax,
                'shipping_charges'           => $shipping,
                'round_off'                  => $roundOff,
                'grand_total'                => $roundedGrandTotal,
                'paid_amount'                => $newPaidAmount,
                'balance_due'                => $newBalanceDue,
                'payment_status'             => $newPaymentStatus,
                'notes'                      => $data['notes'] ?? $invoice->notes,
                'terms_and_conditions'       => $data['terms_and_conditions'] ?? $invoice->terms_and_conditions,
            ]);

            // Re-create items and apply stock movements
            foreach ($preparedLines as $lineData) {
                $product = $lineData['product'];
                unset($lineData['product']);
                $lineData['invoice_id'] = $invoice->id;
                InvoiceItem::create($lineData);

                if ($product->item_type === 'product' && !$isNonFinancial) {
                    $this->applyStockMovement($business->id, $product, $invoice, $lineData);
                }
            }

            // Update party balance & post accounting journal
            if (!$isNonFinancial) {
                $this->updatePartyBalanceOnInvoice($party, $docType, $roundedGrandTotal);
                $this->accountingService->postInvoiceJournalEntry($invoice);
            }

            return $invoice->fresh(['party', 'items', 'branch']);
        });
    }

    /**
     * Internal helper to roll back all financial & inventory side-effects of an invoice.
     */
    protected function revertDocumentFinancials(Invoice $invoice): void
    {
        $businessId = $invoice->business_id;
        $docType = $invoice->document_type;
        $isNonFinancial = in_array($docType, ['quotation', 'purchase_order', 'proforma_invoice'], true);

        // 1. Revert Inventory / Stock Movements
        if (!$isNonFinancial) {
            $stockMovements = StockMovement::where('business_id', $businessId)
                ->where('voucher_id', $invoice->id)
                ->get();

            foreach ($stockMovements as $movement) {
                $product = Product::find($movement->product_id);
                if ($product) {
                    $restoredStock = round((float) $product->current_stock - (float) $movement->primary_unit_quantity, 3);
                    $product->update(['current_stock' => $restoredStock]);
                }
                $movement->delete();
            }
        }

        // 2. Revert Party Ledger Balances
        if (!$isNonFinancial && $invoice->party) {
            $amount = (float) $invoice->grand_total;
            if ($docType === 'sales_invoice') {
                $invoice->party->decrement('current_receivable', min((float) $invoice->party->current_receivable, $amount));
            } elseif ($docType === 'purchase_bill') {
                $invoice->party->decrement('current_payable', min((float) $invoice->party->current_payable, $amount));
            } elseif ($docType === 'sales_return') {
                $invoice->party->increment('current_receivable', $amount);
            }
        }

        // 3. Revert Double-Entry Journal Entries
        $this->accountingService->reverseInvoiceJournalEntry($invoice);

        // 4. Revert any recorded payments attached to this invoice
        $payments = Payment::where('business_id', $businessId)->where('invoice_id', $invoice->id)->get();
        foreach ($payments as $payment) {
            if ($payment->status === 'Success' && $invoice->party) {
                if ($payment->payment_type === 'payment_received') {
                    $invoice->party->increment('current_receivable', (float) $payment->amount);
                } else {
                    $invoice->party->increment('current_payable', (float) $payment->amount);
                }
            }
            $this->accountingService->reversePaymentJournalEntry($payment);
            $payment->delete();
        }
    }
}
