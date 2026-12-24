<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\Product;
use App\Models\Unit;
use App\Services\AiBillScannerService;
use App\Services\GstCalculationAndReportService;
use App\Services\InvoiceCommunicationService;
use App\Services\InvoiceLifecycleService;
use App\Services\MultiPaymentGatewayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class InvoiceAndPaymentController extends Controller
{
    public function __construct(
        protected InvoiceLifecycleService $invoiceService,
        protected MultiPaymentGatewayService $gatewayService,
        protected AiBillScannerService $billScanner,
        protected InvoiceCommunicationService $communicationService
    ) {}

    // =========================================================================
    // LIST — Sales Invoice, Purchase Bill, Sales Return, PO, Quotation
    // =========================================================================

    public function index(Request $request)
    {
        try {
        $user = $request->user();
        if ($user && $user->isSuperAdmin() && !$request->expectsJson()) {
            return redirect()->route('superadmin.dashboard');
        }

        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => 'No authorized business account linked.'], 403)
                : redirect()->route('login')->with('error', 'Please log in with an authorized Business account.');
        }

        $docType = $request->query('type', 'sales_invoice');
        $requestedBranch = $request->query('branch_id');
        $sessionBranchId = session('active_branch_id', $user->default_branch_id);

        $query = Invoice::with(['party', 'items', 'branch', 'bankAccount'])
            ->where('business_id', $business->id)
            ->where('document_type', $docType)
            ->latest('document_date')
            ->latest('id');

        if ($requestedBranch !== null && $requestedBranch !== '') {
            if ($requestedBranch === 'all') {
                $activeBranchId = 'all';
                // Show all branches without branch filter
            } elseif ($requestedBranch === 'head_office') {
                $query->whereNull('branch_id');
                $activeBranchId = 'head_office';
            } else {
                $query->where('branch_id', $requestedBranch);
                $activeBranchId = (int) $requestedBranch;
            }
        } elseif ($sessionBranchId) {
            $query->where('branch_id', $sessionBranchId);
            $activeBranchId = (int) $sessionBranchId;
        } else {
            $activeBranchId = 'all';
        }

        $invoices = $query->get();
        $parties = Party::where('business_id', $business->id)->orderBy('name')->get();
        try {
            Unit::firstOrCreate(
                ['business_id' => $business->id, 'short_name' => 'DAY'],
                ['name' => 'Days (Per Day)', 'uqc_code' => 'DAY', 'allow_decimal' => true]
            );
            Unit::firstOrCreate(
                ['business_id' => $business->id, 'short_name' => 'HRS'],
                ['name' => 'Hours', 'uqc_code' => 'HRS', 'allow_decimal' => true]
            );
            Unit::firstOrCreate(
                ['business_id' => $business->id, 'short_name' => 'MON'],
                ['name' => 'Months', 'uqc_code' => 'MON', 'allow_decimal' => true]
            );
            $pageUnit = Unit::firstOrCreate(
                ['business_id' => $business->id, 'short_name' => 'PAGE'],
                ['name' => 'Per Page (Printing)', 'uqc_code' => 'PAG', 'allow_decimal' => false]
            );
            $bookUnit = Unit::firstOrCreate(
                ['business_id' => $business->id, 'short_name' => 'BOOK'],
                ['name' => 'Per Book (Printing)', 'uqc_code' => 'BK', 'allow_decimal' => false]
            );
            $svcGroup = \App\Models\ProductGroup::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'Printing & Services'],
                ['default_gst_rate' => 18, 'default_hsn_code' => '998912']
            );
            Product::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'Printing Service (Per Page)'],
                [
                    'product_group_id' => $svcGroup->id,
                    'primary_unit_id'  => $pageUnit->id,
                    'item_type'        => 'service',
                    'sku'              => 'SVC-PRT-PAGE',
                    'hsn_sac_code'     => '998912',
                    'gst_rate'         => 18,
                    'sales_price'      => 2.00,
                    'purchase_price'   => 1.00,
                    'current_stock'    => 0,
                    'is_active'        => true,
                ]
            );
            Product::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'Book Printing Service (Per Book)'],
                [
                    'product_group_id' => $svcGroup->id,
                    'primary_unit_id'  => $bookUnit->id,
                    'item_type'        => 'service',
                    'sku'              => 'SVC-PRT-BOOK',
                    'hsn_sac_code'     => '998912',
                    'gst_rate'         => 18,
                    'sales_price'      => 50.00,
                    'purchase_price'   => 30.00,
                    'current_stock'    => 0,
                    'is_active'        => true,
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Default service/unit seed skipped on invoices.index: ' . $e->getMessage());
        }
        $products = Product::with(['primaryUnit', 'secondaryUnit'])->where('business_id', $business->id)->orderBy('name')->get();
        $units = Unit::where('business_id', $business->id)->get();
        $bankAccounts = \App\Models\BusinessBankAccount::where('business_id', $business->id)->get();
        $states = GstCalculationAndReportService::GST_STATES;
        $nextNumber = $this->invoiceService->generateNextDocumentNumber($business, $docType);
        $invoiceThemes = Business::INVOICE_THEMES;
        $branches = $business->branches()->where('is_active', true)->get();

        $receiptVouchers = collect();
        $pendingInvoices = collect();
        if ($docType === 'payment_received') {
            $receiptVouchers = Payment::with(['party', 'invoice'])
                ->where('business_id', $business->id)
                ->where('payment_type', 'payment_received')
                ->latest('payment_date')
                ->latest('id')
                ->get();

            $pendingInvoices = Invoice::with('party')
                ->where('business_id', $business->id)
                ->whereIn('document_type', ['sales_invoice', 'proforma_invoice'])
                ->where('balance_due', '>', 0)
                ->latest('document_date')
                ->get();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status'        => 'success',
                'document_type' => $docType,
                'next_number'   => $nextNumber,
                'bank_accounts' => $bankAccounts,
                'branches'      => $branches,
                'invoices'      => $invoices,
            ]);
        }

        return response(view('invoices.index', compact('invoices', 'docType', 'parties', 'products', 'units', 'bankAccounts', 'states', 'nextNumber', 'business', 'invoiceThemes', 'branches', 'activeBranchId', 'receiptVouchers', 'pendingInvoices'))->render());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('invoices.index error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }
            return response(
                '<div style="font-family:sans-serif;max-width:720px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">'
                . '<h2 style="margin:0 0 8px;">Invoices Page Error</h2>'
                . '<p style="margin:0 0 8px;"><strong>' . e($e->getMessage()) . '</strong></p>'
                . '<p style="margin:0;font-size:12px;color:#7f1d1d;">' . e(basename($e->getFile())) . ':' . (int) $e->getLine() . '</p>'
                . '</div>',
                500
            );
        }
    }

    // =========================================================================
    // STORE — Create new document
    // =========================================================================

    public function store(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $docType = $request->input('document_type', 'sales_invoice');

        // Auto-heal / Ensure Default Party if missing or invalid
        $partyId = $request->input('party_id');
        $party = null;
        if ($partyId) {
            $party = \App\Models\Party::where('id', $partyId)->where('business_id', $business->id)->first();
        }

        if (!$party) {
            $partyName = trim($request->input('party_name') ?? $request->input('vendor_name') ?? $request->input('customer_name') ?? '');
            $gstin = strtoupper(trim($request->input('vendor_gstin') ?? $request->input('customer_gstin') ?? $request->input('gstin') ?? ''));
            $isPurchase = in_array($docType, ['purchase_bill', 'purchase_return', 'purchase_order']);
            $partyType = $isPurchase ? 'vendor' : 'client';

            if ($partyName !== '') {
                $party = \App\Models\Party::where('business_id', $business->id)
                    ->where('party_type', $partyType)
                    ->where('name', $partyName)
                    ->first();
            }

            if (!$party) {
                $count = \App\Models\Party::where('business_id', $business->id)->count() + 1;
                $defaultName = $partyName !== '' ? $partyName : ($isPurchase ? 'General Supplier / Cash' : 'Walk-in Customer / Cash');
                $codePrefix = $isPurchase ? 'VND-' : 'CLI-';
                $stateCode = !empty($gstin) ? substr($gstin, 0, 2) : ($business->state_code ?? '27');
                $stateName = \App\Services\GstCalculationAndReportService::GST_STATES[$stateCode] ?? ($business->state_name ?? 'Maharashtra');

                $party = \App\Models\Party::create([
                    'business_id'           => $business->id,
                    'party_code'            => $codePrefix . str_pad((string)$count, 4, '0', STR_PAD_LEFT),
                    'party_type'            => $partyType,
                    'name'                  => $defaultName,
                    'company_name'          => $defaultName,
                    'gst_registration_type' => !empty($gstin) ? 'registered_regular' : 'unregistered',
                    'gstin'                 => !empty($gstin) ? $gstin : null,
                    'phone'                 => $request->input('phone') ?? '9999999999',
                    'billing_state_code'    => $stateCode,
                    'billing_state_name'    => $stateName,
                    'shipping_state_code'   => $stateCode,
                    'shipping_state_name'   => $stateName,
                    'current_payable'       => 0,
                    'current_receivable'    => 0,
                    'is_active'             => true,
                ]);
            }

            $request->merge(['party_id' => $party->id]);
        }

        // Auto-heal document_date
        if (!$request->has('document_date') || empty($request->input('document_date'))) {
            $docDate = $request->input('invoice_date') ?? now()->toDateString();
            $request->merge(['document_date' => $docDate]);
        }

        // Auto-heal place_of_supply_state_code
        if (!$request->has('place_of_supply_state_code') || empty($request->input('place_of_supply_state_code'))) {
            $posState = $party?->billing_state_code ?? $business->state_code ?? '27';
            $request->merge(['place_of_supply_state_code' => $posState]);
        }

        // Auto-heal document_number / reference_number
        if (!$request->has('document_number') || empty($request->input('document_number'))) {
            $customNum = $request->input('vendor_invoice_number') ?? $request->input('bill_number') ?? null;
            if ($customNum) {
                $request->merge(['document_number' => $customNum]);
            }
        }

        // Auto-heal Items
        $defaultGroup = \App\Models\ProductGroup::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'General Goods'],
            ['default_gst_rate' => 18, 'default_hsn_code' => '9999']
        );
        $defaultUnit = \App\Models\Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'PCS'],
            ['name' => 'Pieces', 'uqc_code' => 'PCS', 'allow_decimal' => false]
        );

        $rawItems = $request->input('items', []);
        if (empty($rawItems) && !empty($request->input('line_items'))) {
            $rawItems = $request->input('line_items');
        }

        if (empty($rawItems)) {
            $grand = (float)($request->input('grand_total') ?? 100);
            $taxable = round($grand / 1.18, 2);
            $rawItems = [
                [
                    'name'        => 'Standard Item / Supplies',
                    'quantity'    => 1,
                    'unit_price'  => $taxable,
                    'gst_rate'    => 18,
                ]
            ];
        }

        $preparedItems = [];
        foreach ($rawItems as $item) {
            $pId = $item['product_id'] ?? null;
            $product = null;
            if ($pId) {
                $product = \App\Models\Product::where('id', $pId)->where('business_id', $business->id)->first();
            }

            if (!$product) {
                $itemName = trim($item['name'] ?? $item['description'] ?? 'Product Item');
                $product = \App\Models\Product::where('business_id', $business->id)
                    ->where('name', $itemName)
                    ->first();

                if (!$product) {
                    $rate = (float)($item['unit_price'] ?? $item['rate'] ?? $item['amount'] ?? 100);
                    $gst = (float)($item['gst_rate'] ?? 18);
                    $product = \App\Models\Product::create([
                        'business_id'       => $business->id,
                        'product_group_id'  => $defaultGroup->id,
                        'item_type'         => ($item['item_type'] ?? 'product') === 'service' ? 'service' : 'product',
                        'name'              => $itemName,
                        'sku'               => 'SKU-' . strtoupper(\Illuminate\Support\Str::random(6)),
                        'hsn_sac_code'      => $item['hsn_sac_code'] ?? ($item['hsn'] ?? '9999'),
                        'primary_unit_id'   => $defaultUnit->id,
                        'purchase_price'    => $rate,
                        'sales_price'       => $rate,
                        'tax_preference'    => 'taxable',
                        'gst_rate'          => $gst,
                        'cgst_rate'         => round($gst / 2, 2),
                        'sgst_rate'         => round($gst / 2, 2),
                        'current_stock'     => 1000,
                        'is_active'         => true,
                    ]);
                }
            }

            $uId = $item['unit_id'] ?? $product->primary_unit_id ?? $defaultUnit->id;
            if (!\App\Models\Unit::where('id', $uId)->exists()) {
                $uId = $defaultUnit->id;
            }

            $qty = (float)($item['quantity'] ?? $item['qty'] ?? 1);
            if ($qty <= 0) $qty = 1;
            $unitPrice = (float)($item['unit_price'] ?? $item['rate'] ?? $product->sales_price ?? 100);
            $gstRate = isset($item['gst_rate']) ? (float)$item['gst_rate'] : (float)($product->gst_rate ?? 18);

            $preparedItems[] = [
                'product_id'       => $product->id,
                'unit_id'          => $uId,
                'quantity'         => $qty,
                'unit_price'       => $unitPrice,
                'discount_percent' => (float)($item['discount_percent'] ?? $item['discount'] ?? 0),
                'gst_rate'         => $gstRate,
                'cess_rate'        => (float)($item['cess_rate'] ?? 0),
                'hsn_sac_code'     => $item['hsn_sac_code'] ?? $product->hsn_sac_code,
                'description'      => $item['description'] ?? $item['name'] ?? null,
            ];
        }

        $request->merge(['items' => $preparedItems]);

        $validated = $request->validate([
            'document_type'              => 'required|in:sales_invoice,proforma_invoice,purchase_bill,sales_return,purchase_return,purchase_order,quotation',
            'branch_id'                  => 'nullable|exists:business_branches,id',
            'bank_account_id'            => 'nullable|exists:business_bank_accounts,id',
            'party_id'                   => 'required|exists:parties,id',
            'document_number'            => 'nullable|string|max:50',
            'reference_number'           => 'nullable|string|max:50',
            'parent_invoice_id'          => 'nullable|exists:invoices,id',
            'document_date'              => 'required|date',
            'due_date'                   => 'nullable|date',
            'place_of_supply_state_code' => 'required|string|max:5',
            'currency_code'              => 'nullable|string|max:10',
            'exchange_rate'              => 'nullable|numeric|min:0.0001',
            'po_number'                  => 'nullable|string|max:60',
            'po_date'                    => 'nullable|date',
            'transport_details'          => 'nullable|string|max:150',
            'eway_bill_number'           => 'nullable|string|max:30',
            'currency_code'              => 'nullable|string|max:10',
            'exchange_rate'              => 'nullable|numeric|min:0.0001',
            'billing_address'            => 'nullable|string|max:500',
            'shipping_address'           => 'nullable|string|max:500',
            'reverse_charge'             => 'nullable|boolean',
            'shipping_charges'           => 'nullable|numeric|min:0',
            'notes'                      => 'nullable|string',
            'terms_and_conditions'       => 'nullable|string',
            'payment_status_override'    => 'nullable|in:paid,unpaid',
            'initial_payment_amount'     => 'nullable|numeric|min:0',
            'payment_mode'               => 'nullable|string',
            'send_notifications'         => 'nullable|boolean',
            'items'                      => 'required|array|min:1',
            'items.*.product_id'         => 'nullable|exists:products,id',
            'items.*.name'               => 'nullable|string|max:255',
            'items.*.item_type'          => 'nullable|in:product,service',
            'items.*.hsn_sac_code'       => 'nullable|string|max:20',
            'items.*.unit_id'            => 'required|exists:units,id',
            'items.*.quantity'           => 'required|numeric|min:0.001',
            'items.*.unit_price'         => 'required|numeric|min:0',
            'items.*.discount_percent'   => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'           => 'required|numeric|min:0|max:40',
            'items.*.cess_rate'          => 'nullable|numeric|min:0|max:100',
            'items.*.description'        => 'nullable|string',
        ]);

        $validated['created_by'] = $user->id;
        $validated['branch_id'] = $validated['branch_id'] ?? session('active_branch_id') ?? $user->default_branch_id;
        $invoice = $this->invoiceService->createDocument($business, $validated);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'invoice' => $invoice], 201)
            : redirect()->route('invoices.show', $invoice->id)->with('success', "{$invoice->document_type_label} #{$invoice->document_number} generated!");
    }

    // =========================================================================
    // CONVERT — Quotation → Proforma / Sales Invoice, Proforma → Sales Invoice,
    //           PO → Purchase Bill, Sales Invoice → Sales Return
    // =========================================================================

    public function convertDocument(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $requestedTarget = $request->input('target_type');

        $targetType = match ($invoice->document_type) {
            'quotation'        => ($requestedTarget === 'proforma_invoice') ? 'proforma_invoice' : 'sales_invoice',
            'proforma_invoice' => 'sales_invoice',
            'purchase_order'   => 'purchase_bill',
            'sales_invoice'    => 'sales_return',
            default            => abort(422, 'This document type cannot be converted.'),
        };

        $itemsPayload = $invoice->items->map(fn ($item) => [
            'product_id'       => $item->product_id,
            'unit_id'          => $item->unit_id,
            'quantity'         => (float) $item->quantity,
            'unit_price'       => (float) $item->unit_price,
            'discount_percent' => (float) $item->discount_percent,
            'gst_rate'         => (float) $item->gst_rate,
            'cess_rate'        => (float) $item->cess_rate,
            'description'      => $item->description,
        ])->toArray();

        $converted = $this->invoiceService->createDocument($business, [
            'document_type'              => $targetType,
            'branch_id'                  => $invoice->branch_id,
            'bank_account_id'            => $invoice->bank_account_id,
            'party_id'                   => $invoice->party_id,
            'parent_invoice_id'          => $invoice->id,
            'reference_number'           => $invoice->document_number,
            'document_date'              => now()->toDateString(),
            'due_date'                   => $invoice->due_date ? now()->addDays(max(7, now()->diffInDays($invoice->due_date, false)))->toDateString() : now()->addDays(30)->toDateString(),
            'place_of_supply_state_code' => $invoice->place_of_supply_state_code,
            'po_number'                  => $invoice->po_number,
            'po_date'                    => $invoice->po_date,
            'transport_details'          => $invoice->transport_details,
            'eway_bill_number'           => $invoice->eway_bill_number,
            'billing_address'            => $invoice->billing_address,
            'shipping_address'           => $invoice->shipping_address,
            'reverse_charge'             => $invoice->reverse_charge,
            'shipping_charges'           => (float) $invoice->shipping_charges,
            'notes'                      => 'Converted from ' . $invoice->document_type_label . ' #' . $invoice->document_number . ($invoice->notes ? "\n" . $invoice->notes : ''),
            'terms_and_conditions'       => $invoice->terms_and_conditions,
            'items'                      => $itemsPayload,
            'created_by'                 => $request->user()->id,
        ]);

        $invoice->update(['document_status' => 'converted']);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'converted_invoice' => $converted], 201)
            : redirect()->route('invoices.show', $converted->id)->with('success', "Converted {$invoice->document_number} into {$converted->document_type_label} #{$converted->document_number}!");
    }

    // =========================================================================
    // SHOW — View / Print / PDF preview
    // =========================================================================

    public function show(Request $request, Invoice $invoice)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $invoice->business ?? \App\Models\Business::find($invoice->business_id);
        abort_if(!$business, 404, 'Business profile not found.');

        if ($user && $user->business_id && (int) $invoice->business_id !== (int) $user->business_id && !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized access to invoice.');
        }

        $requestedTheme = $request->query('theme');
        if ($requestedTheme && array_key_exists($requestedTheme, Business::INVOICE_THEMES)) {
            if ($request->boolean('save_default')) {
                $business->update(['invoice_theme' => $requestedTheme]);
            } else {
                $business->invoice_theme = $requestedTheme;
            }
        }

        $invoice->load(['party', 'items.unit', 'payments', 'parentInvoice', 'branch', 'bankAccount']);
        $bankAccounts = \App\Models\BusinessBankAccount::where('business_id', $business->id)->get();
        $enabledGateways = PaymentGatewayConfig::where('business_id', $business->id)
            ->where('is_enabled', true)
            ->get();

        $upiQr = $this->gatewayService->initiateGatewayPayment($business, $invoice, 'upi_qr', (float) $invoice->balance_due);
        $bankTransfer = $this->gatewayService->initiateGatewayPayment($business, $invoice, 'bank_transfer', (float) $invoice->balance_due);
        $invoiceThemes = Business::INVOICE_THEMES;
        $invoiceSettings = $business->resolved_invoice_settings;

        if ($request->expectsJson()) {
            return response()->json([
                'status'           => 'success',
                'business'         => $business,
                'invoice'          => $invoice,
                'bank_accounts'    => $bankAccounts,
                'invoice_settings' => $invoiceSettings,
                'invoice_themes'   => $invoiceThemes,
                'enabled_gateways' => $enabledGateways,
                'upi_qr'           => $upiQr,
                'bank_transfer'    => $bankTransfer,
            ]);
        }

        return view('invoices.show', compact(
            'business',
            'invoice',
            'bankAccounts',
            'enabledGateways',
            'upiQr',
            'bankTransfer',
            'invoiceThemes',
            'invoiceSettings'
        ));
    }

    // =========================================================================
    // EDIT & UPDATE
    // =========================================================================

    public function edit(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $invoice->load(['party', 'items.product', 'items.unit', 'branch', 'bankAccount']);
        $docType = $invoice->document_type;
        $parties = Party::where('business_id', $business->id)->orderBy('name')->get();
        $products = Product::with(['primaryUnit', 'secondaryUnit'])->where('business_id', $business->id)->orderBy('name')->get();
        Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'DAY'],
            ['name' => 'Days (Per Day)', 'uqc_code' => 'DAY', 'allow_decimal' => true]
        );
        Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'HRS'],
            ['name' => 'Hours', 'uqc_code' => 'HRS', 'allow_decimal' => true]
        );
        Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'MON'],
            ['name' => 'Months', 'uqc_code' => 'MON', 'allow_decimal' => true]
        );
        $pageUnit = Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'PAGE'],
            ['name' => 'Per Page (Printing)', 'uqc_code' => 'PAG', 'allow_decimal' => false]
        );
        $bookUnit = Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'BOOK'],
            ['name' => 'Per Book (Printing)', 'uqc_code' => 'BK', 'allow_decimal' => false]
        );
        $svcGroup = \App\Models\ProductGroup::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Printing & Services'],
            ['default_gst_rate' => 18, 'default_hsn_code' => '998912']
        );
        Product::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Printing Service (Per Page)'],
            [
                'product_group_id' => $svcGroup->id,
                'primary_unit_id'  => $pageUnit->id,
                'item_type'        => 'service',
                'sku'              => 'SVC-PRT-PAGE',
                'hsn_sac_code'     => '998912',
                'gst_rate'         => 18,
                'sales_price'      => 2.00,
                'purchase_price'   => 1.00,
                'current_stock'    => 0,
                'is_active'        => true,
            ]
        );
        Product::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Book Printing Service (Per Book)'],
            [
                'product_group_id' => $svcGroup->id,
                'primary_unit_id'  => $bookUnit->id,
                'item_type'        => 'service',
                'sku'              => 'SVC-PRT-BOOK',
                'hsn_sac_code'     => '998912',
                'gst_rate'         => 18,
                'sales_price'      => 50.00,
                'purchase_price'   => 30.00,
                'current_stock'    => 0,
                'is_active'        => true,
            ]
        );
        $products = Product::with(['primaryUnit', 'secondaryUnit'])->where('business_id', $business->id)->orderBy('name')->get();
        Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'PAGE'],
            ['name' => 'Per Page (Printing)', 'uqc_code' => 'PAG', 'allow_decimal' => false]
        );
        Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => 'BOOK'],
            ['name' => 'Per Book (Printing)', 'uqc_code' => 'BK', 'allow_decimal' => false]
        );
        $units = Unit::where('business_id', $business->id)->get();
        $bankAccounts = \App\Models\BusinessBankAccount::where('business_id', $business->id)->get();
        $branches = $business->branches()->where('is_active', true)->get();
        $states = GstCalculationAndReportService::GST_STATES;

        return view('invoices.edit', compact('invoice', 'docType', 'parties', 'products', 'units', 'states', 'bankAccounts', 'branches', 'business'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $validated = $request->validate([
            'branch_id'                  => 'nullable|exists:business_branches,id',
            'bank_account_id'            => 'nullable|exists:business_bank_accounts,id',
            'party_id'                   => 'required|exists:parties,id',
            'reference_number'           => 'nullable|string|max:50',
            'document_date'              => 'required|date',
            'due_date'                   => 'nullable|date',
            'place_of_supply_state_code' => 'required|string|max:5',
            'currency_code'              => 'nullable|string|max:10',
            'exchange_rate'              => 'nullable|numeric|min:0.0001',
            'po_number'                  => 'nullable|string|max:60',
            'po_date'                    => 'nullable|date',
            'transport_details'          => 'nullable|string|max:150',
            'eway_bill_number'           => 'nullable|string|max:30',
            'currency_code'              => 'nullable|string|max:10',
            'exchange_rate'              => 'nullable|numeric|min:0.0001',
            'billing_address'            => 'nullable|string|max:500',
            'shipping_address'           => 'nullable|string|max:500',
            'reverse_charge'             => 'nullable|boolean',
            'shipping_charges'           => 'nullable|numeric|min:0',
            'notes'                      => 'nullable|string',
            'terms_and_conditions'       => 'nullable|string',
            'payment_status_override'    => 'nullable|in:paid,unpaid',
            'items'                      => 'required|array|min:1',
            'items.*.product_id'         => 'nullable|exists:products,id',
            'items.*.name'               => 'nullable|string|max:255',
            'items.*.item_type'          => 'nullable|in:product,service',
            'items.*.hsn_sac_code'       => 'nullable|string|max:20',
            'items.*.unit_id'            => 'required|exists:units,id',
            'items.*.quantity'           => 'required|numeric|min:0.001',
            'items.*.unit_price'         => 'required|numeric|min:0',
            'items.*.discount_percent'   => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'           => 'required|numeric|min:0|max:40',
            'items.*.cess_rate'          => 'nullable|numeric|min:0|max:100',
            'items.*.description'        => 'nullable|string',
        ]);

        $updated = $this->invoiceService->updateDocument($business, $invoice, $validated);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'invoice' => $updated])
            : redirect()->route('invoices.show', $updated->id)->with('success', "{$updated->document_type_label} #{$updated->document_number} updated successfully!");
    }

    // =========================================================================
    // DELETE
    // =========================================================================

    public function destroy(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $docType  = $invoice->document_type;
        $docLabel = $invoice->document_type_label;
        $docNumber = $invoice->document_number;

        $this->invoiceService->deleteDocument($business, $invoice);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => "{$docLabel} #{$docNumber} deleted successfully."])
            : redirect()->route('invoices.index', ['type' => $docType])->with('success', "{$docLabel} #{$docNumber} deleted successfully. Stock and ledger balances have been reverted.");
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business || (int) $invoice->business_id !== (int) $business->id, 403);

        $docType = $invoice->document_type;
        $docLabel = $invoice->document_type_label;
        $docNumber = $invoice->document_number;

        if ($invoice->document_status !== 'cancelled') {
            $invoice->update([
                'document_status' => 'cancelled',
                'payment_status'  => 'cancelled',
                'balance_due'     => 0,
            ]);
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => "{$docLabel} #{$docNumber} cancelled successfully.", 'invoice' => $invoice->fresh()])
            : redirect()->route('invoices.index', ['type' => $docType])->with('success', "{$docLabel} #{$docNumber} has been cancelled.");
    }

    // =========================================================================
    // PAYMENTS
    // =========================================================================

    public function paymentsIndex(Request $request)
    {
        $business = $request->user()->business;
        $payments = Payment::with(['party', 'invoice'])
            ->where('business_id', $business->id)
            ->latest('payment_date')
            ->get();

        $parties = Party::where('business_id', $business->id)->orderBy('name')->get();
        $unpaidInvoices = Invoice::where('business_id', $business->id)
            ->whereIn('document_type', ['sales_invoice', 'purchase_bill'])
            ->where('balance_due', '>', 0)
            ->get();

        $supportedGateways = MultiPaymentGatewayService::SUPPORTED_GATEWAYS;
        $gatewayConfigs = PaymentGatewayConfig::where('business_id', $business->id)
            ->get()
            ->keyBy('gateway_name');

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'payments' => $payments]);
        }

        return view('payments.index', compact('payments', 'parties', 'unpaidInvoices', 'business', 'supportedGateways', 'gatewayConfigs'));
    }

    public function storePayment(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403);

        $validated = $request->validate([
            'party_id'               => 'required|exists:parties,id',
            'invoice_id'             => 'nullable|exists:invoices,id',
            'payment_type'           => 'required|in:payment_received,payment_made,refund',
            'payment_date'           => 'nullable|date',
            'amount'                 => 'required|numeric|min:0.01',
            'payment_mode'           => 'required|in:cash,bank_transfer,upi_qr,cheque,razorpay,phonepe,paytm,cashfree,instamojo,payu',
            'gateway_order_id'       => 'nullable|string|max:150',
            'gateway_transaction_id' => 'nullable|string|max:150',
            'gateway_signature'      => 'nullable|string|max:255',
            'reference_notes'        => 'nullable|string',
        ]);

        $validated['created_by'] = $user->id;
        $payment = $this->invoiceService->recordPayment($business, $validated);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'payment' => $payment], 201)
            : back()->with('success', "Receipt Voucher #{$payment->payment_number} of ₹" . number_format((float) $payment->amount, 2) . " created & invoice status updated!");
    }

    public function receiptVoucher(Request $request, Payment $payment)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_unless($business && (int) $payment->business_id === (int) $business->id, 403);

        $payment->load(['party', 'invoice']);
        return view('payments.receipt-voucher', compact('payment', 'business'));
    }

    public function onlineTransactions(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403);

        $onlineModes = ['payu', 'razorpay', 'phonepe', 'paytm', 'cashfree', 'instamojo', 'upi_qr', 'bhim_upi', 'bank_transfer'];

        $baseQuery = Payment::with(['party', 'invoice'])
            ->where('business_id', $business->id)
            ->whereIn('payment_mode', $onlineModes);

        $summary = [
            'collected'      => (clone $baseQuery)->where('status', 'Success')->sum('amount'),
            'success_count'  => (clone $baseQuery)->where('status', 'Success')->count(),
            'pending_amount' => (clone $baseQuery)->where('status', 'Pending')->sum('amount'),
            'pending_count'  => (clone $baseQuery)->where('status', 'Pending')->count(),
            'failed_count'   => (clone $baseQuery)->where('status', 'Failed')->count(),
            'total_count'    => (clone $baseQuery)->count(),
        ];

        $query = (clone $baseQuery)->latest('payment_date')->latest('id');

        if ($request->filled('status') && in_array($request->status, ['Success', 'Pending', 'Failed'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('gateway')) {
            $query->where('payment_mode', $request->gateway);
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->search);
            $query->where(function ($q) use ($term) {
                $q->where('payment_number', 'like', "%{$term}%")
                    ->orWhere('gateway_order_id', 'like', "%{$term}%")
                    ->orWhere('gateway_transaction_id', 'like', "%{$term}%")
                    ->orWhereHas('party', fn ($p) => $p->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('invoice', fn ($i) => $i->where('document_number', 'like', "%{$term}%"));
            });
        }

        $transactions = $query->paginate(25)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'summary' => $summary, 'transactions' => $transactions]);
        }

        return view('payments.online-transactions', compact('transactions', 'summary', 'business', 'onlineModes'));
    }

    public function initiateOnlineGateway(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $validated = $request->validate([
            'gateway' => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,payu,upi_qr,bank_transfer',
            'amount'  => 'nullable|numeric|min:1',
        ]);

        $amount = (float) ($validated['amount'] ?? $invoice->balance_due);
        $session = $this->gatewayService->initiateGatewayPayment($business, $invoice, $validated['gateway'], $amount);
        $this->logPendingOnlinePayment($business, $invoice, $validated['gateway'], $session, $request->user()?->id);

        return response()->json([
            'status'          => 'success',
            'gateway_session' => $session,
            'public_pay_url'  => $invoice->getPublicPaymentUrl(),
        ]);
    }

    protected function logPendingOnlinePayment($business, Invoice $invoice, string $gateway, array $session, ?int $createdBy = null): void
    {
        $orderId = $session['gateway_order_id'] ?? $session['order_ref'] ?? null;
        if (!$orderId || !$invoice->party_id) {
            return;
        }

        $commNote = !empty($session['commission_amount'])
            ? " (Incl. {$session['commission_percent']}% Gateway Fee: ₹{$session['commission_amount']})"
            : '';

        $this->invoiceService->recordPayment($business, [
            'party_id'         => $invoice->party_id,
            'invoice_id'       => $invoice->id,
            'payment_type'     => $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received',
            'payment_date'     => now(),
            'amount'           => (float) ($session['payable_amount'] ?? $invoice->balance_due),
            'payment_mode'     => $gateway,
            'gateway_order_id' => $orderId,
            'status'           => 'Pending',
            'reference_notes'  => 'Initiated via ' . strtoupper($gateway) . $commNote,
            'created_by'       => $createdBy,
        ]);
    }

    /**
     * Public Client Invoice Payment Page (Token-verified, no login required)
     */
    public function publicPayPage(Request $request, Invoice $invoice)
    {
        $token = (string) $request->query('token', '');
        abort_unless($token !== '' && hash_equals($invoice->getPublicPaymentToken(), $token), 403, 'Invalid or expired payment link.');

        $invoice->load(['business', 'party', 'bankAccount']);
        $business = $invoice->business;
        $enabledGateways = PaymentGatewayConfig::where('business_id', $business->id)
            ->where('is_enabled', true)
            ->get();

        return view('invoices.public-pay', compact('invoice', 'business', 'enabledGateways', 'token'));
    }

    public function publicInitiateGateway(Request $request, Invoice $invoice)
    {
        $token = (string) $request->input('token', '');
        abort_unless($token !== '' && hash_equals($invoice->getPublicPaymentToken(), $token), 403);

        $validated = $request->validate([
            'gateway' => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,payu,upi_qr,bank_transfer',
        ]);

        $business = $invoice->business;
        $amount = max(1, (float) $invoice->balance_due);
        $session = $this->gatewayService->initiateGatewayPayment($business, $invoice, $validated['gateway'], $amount);
        $this->logPendingOnlinePayment($business, $invoice, $validated['gateway'], $session);

        return response()->json([
            'status'          => 'success',
            'gateway_session' => $session,
            'public_pay_url'  => $invoice->getPublicPaymentUrl(),
        ]);
    }

    public function publicConfirmPayment(Request $request, Invoice $invoice)
    {
        $token = (string) $request->input('token', '');
        abort_unless($token !== '' && hash_equals($invoice->getPublicPaymentToken(), $token), 403);

        if ((float) $invoice->balance_due <= 0) {
            return back()->with('success', 'This invoice is already paid in full.');
        }

        $validated = $request->validate([
            'payment_mode'           => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,payu,upi_qr,bank_transfer',
            'gateway_order_id'       => 'nullable|string|max:150',
            'gateway_transaction_id' => 'required|string|max:150',
            'gateway_signature'      => 'nullable|string|max:255',
        ]);

        $business = $invoice->business;
        $this->invoiceService->recordPayment($business, [
            'party_id'               => $invoice->party_id,
            'invoice_id'             => $invoice->id,
            'payment_type'           => $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received',
            'payment_date'           => date('Y-m-d'),
            'amount'                 => (float) $invoice->balance_due,
            'payment_mode'           => $validated['payment_mode'],
            'gateway_order_id'       => $validated['gateway_order_id'] ?? null,
            'gateway_transaction_id' => $validated['gateway_transaction_id'],
            'gateway_signature'      => $validated['gateway_signature'] ?? null,
            'reference_notes'        => 'Paid by client via Public Invoice Link (' . strtoupper($validated['payment_mode']) . ')',
        ]);

        return back()->with('success', 'Thank you! Your payment has been recorded against Invoice ' . $invoice->document_number . '.');
    }

    /**
     * PayU India Payment Gateway Callback (surl / furl POST handler)
     */
    public function payuCallback(Request $request, Invoice $invoice)
    {
        $token = (string) $request->query('token', '');
        abort_unless($token !== '' && hash_equals($invoice->getPublicPaymentToken(), $token), 403);

        $redirectUrl = route('invoices.public-pay', ['invoice' => $invoice->id, 'token' => $token]);
        $status = strtolower((string) $request->input('status', ''));
        if ($status === '') {
            return redirect($redirectUrl);
        }

        if ($status === 'success') {
            $business = $invoice->business;
            $config = PaymentGatewayConfig::where('business_id', $business->id)
                ->where('gateway_name', 'payu')
                ->first();
            $salt = trim((string) ($config?->key_secret_or_salt ?: env('PAYU_MERCHANT_SALT', '4R38IvwiV57FwVpsgOvTXBdLE4tHUXFW')));

            $postedHash = strtolower((string) $request->input('hash', ''));
            $key = (string) $request->input('key', '');
            $txnid = (string) $request->input('txnid', '');
            $amount = (string) $request->input('amount', '');
            $productinfo = (string) $request->input('productinfo', '');
            $firstname = (string) $request->input('firstname', '');
            $email = (string) $request->input('email', '');
            $additionalCharges = (string) $request->input('additionalCharges', '');
            $baseHashStr = "{$salt}|{$status}|||||||||||{$email}|{$firstname}|{$productinfo}|{$amount}|{$txnid}|{$key}";
            if ($additionalCharges !== '') {
                $baseHashStr = "{$additionalCharges}|{$baseHashStr}";
            }
            $expectedHash = strtolower(hash('sha512', $baseHashStr));

            if ($postedHash !== '' && !hash_equals($expectedHash, $postedHash)) {
                return redirect($redirectUrl)->with('error', 'PayU payment verification failed (hash mismatch).');
            }

            if ((float) $invoice->balance_due > 0) {
                $this->invoiceService->recordPayment($business, [
                    'party_id'               => $invoice->party_id,
                    'invoice_id'             => $invoice->id,
                    'payment_type'           => $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received',
                    'payment_date'           => date('Y-m-d'),
                    'amount'                 => (float) $invoice->balance_due,
                    'payment_mode'           => 'payu',
                    'gateway_order_id'       => $txnid,
                    'gateway_transaction_id' => (string) ($request->input('mihpayid') ?: $txnid),
                    'gateway_signature'      => $postedHash ?: null,
                    'reference_notes'        => "Paid via PayU (Gateway Amt: ₹{$amount})",
                ]);
            }

            return redirect($redirectUrl)->with('success', 'Thank you! PayU payment confirmed for Invoice ' . $invoice->document_number . '.');
        }

        $errMsg = (string) ($request->input('error_Message') ?: 'PayU payment was cancelled or failed.');
        $txnid = (string) $request->input('txnid', '');
        if ($txnid !== '') {
            $this->invoiceService->recordPayment($invoice->business, [
                'party_id'               => $invoice->party_id,
                'invoice_id'             => $invoice->id,
                'payment_type'           => $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received',
                'payment_date'           => now(),
                'amount'                 => (float) ($request->input('amount') ?: $invoice->balance_due),
                'payment_mode'           => 'payu',
                'gateway_order_id'       => $txnid,
                'gateway_transaction_id' => (string) ($request->input('mihpayid') ?: $txnid),
                'status'                 => 'Failed',
                'reference_notes'        => 'PayU Failed: ' . $errMsg,
            ]);
        }

        return redirect($redirectUrl)->with('error', $errMsg);
    }

    /**
     * Cashfree PG Return Callback (Verifies order status via Cashfree Orders API v2023-08-01)
     */
    public function cashfreeCallback(Request $request, Invoice $invoice)
    {
        $token = (string) $request->query('token', '');
        abort_unless($token !== '' && hash_equals($invoice->getPublicPaymentToken(), $token), 403);

        $redirectUrl = route('invoices.public-pay', ['invoice' => $invoice->id, 'token' => $token]);
        $orderId = trim((string) ($request->query('order_id') ?: $request->input('order_id', '')));
        if ($orderId === '') {
            return redirect($redirectUrl)->with('error', 'Missing Cashfree order reference.');
        }

        $business = $invoice->business;
        $config = PaymentGatewayConfig::where('business_id', $business->id)
            ->where('gateway_name', 'cashfree')
            ->first();

        $appId     = trim((string) ($config?->key_id_or_merchant_id ?: env('CASHFREE_APP_ID', '')));
        $secretKey = trim((string) ($config?->key_secret_or_salt ?: env('CASHFREE_SECRET_KEY', '')));
        $env       = ($config?->environment ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
        $apiBase   = $env === 'production' ? 'https://api.cashfree.com/pg/orders' : 'https://sandbox.cashfree.com/pg/orders';

        try {
            $resp = Http::timeout(15)->withHeaders([
                'x-client-id'     => $appId,
                'x-client-secret' => $secretKey,
                'x-api-version'   => '2023-08-01',
                'Accept'          => 'application/json',
            ])->get("{$apiBase}/{$orderId}");

            $order = $resp->json();
            $orderStatus = strtoupper((string) ($order['order_status'] ?? ''));

            if ($resp->successful() && $orderStatus === 'PAID') {
                $cfPaymentId = $orderId;
                $payResp = Http::timeout(10)->withHeaders([
                    'x-client-id'     => $appId,
                    'x-client-secret' => $secretKey,
                    'x-api-version'   => '2023-08-01',
                    'Accept'          => 'application/json',
                ])->get("{$apiBase}/{$orderId}/payments");
                if ($payResp->successful() && is_array($payResp->json())) {
                    $paidRow = collect($payResp->json())->first(fn ($p) => strtoupper((string) ($p['payment_status'] ?? '')) === 'SUCCESS');
                    if (!empty($paidRow['cf_payment_id'])) {
                        $cfPaymentId = (string) $paidRow['cf_payment_id'];
                    }
                }

                if ((float) $invoice->balance_due > 0) {
                    $paidAmt = $order['order_amount'] ?? $invoice->balance_due;
                    $this->invoiceService->recordPayment($business, [
                        'party_id'               => $invoice->party_id,
                        'invoice_id'             => $invoice->id,
                        'payment_type'           => $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received',
                        'payment_date'           => date('Y-m-d'),
                        'amount'                 => (float) $invoice->balance_due,
                        'payment_mode'           => 'cashfree',
                        'gateway_order_id'       => $orderId,
                        'gateway_transaction_id' => $cfPaymentId,
                        'gateway_response_json'  => $order,
                        'status'                 => 'Success',
                        'reference_notes'        => "Paid via Cashfree PG (Gateway Amt: ₹{$paidAmt})",
                    ]);
                }

                return redirect($redirectUrl)->with('success', 'Thank you! Cashfree payment confirmed for Invoice ' . $invoice->document_number . '.');
            }

            $errMsg = 'Cashfree payment status: ' . ($orderStatus ?: 'CANCELLED / UNPAID');
            $this->invoiceService->recordPayment($business, [
                'party_id'               => $invoice->party_id,
                'invoice_id'             => $invoice->id,
                'payment_type'           => $invoice->document_type === 'purchase_bill' ? 'payment_made' : 'payment_received',
                'payment_date'           => now(),
                'amount'                 => (float) ($order['order_amount'] ?? $invoice->balance_due),
                'payment_mode'           => 'cashfree',
                'gateway_order_id'       => $orderId,
                'gateway_transaction_id' => $orderId,
                'status'                 => 'Failed',
                'reference_notes'        => $errMsg,
            ]);

            return redirect($redirectUrl)->with('error', $errMsg);
        } catch (\Throwable $e) {
            return redirect($redirectUrl)->with('error', 'Cashfree verification error: ' . $e->getMessage());
        }
    }

    /**
     * Public Direct Invoice PDF Download (Token-verified, no login required)
     */
    public function publicDownloadPdf(Request $request, Invoice $invoice)
    {
        $token = (string) $request->query('token', '');
        abort_unless($token !== '' && hash_equals($invoice->getPublicPaymentToken(), $token), 403, 'Invalid or expired invoice link.');

        return $this->downloadPdf($request, $invoice);
    }

    // =========================================================================
    // SAVE TO PDF — Server-side DomPDF for all document types
    // =========================================================================

    public function downloadPdf(Request $request, Invoice $invoice)
    {
        // Resolve user via Sanctum guard, query token, Bearer header, or web session
        $user = $request->user('sanctum') ?: $request->user();
        if (!$user && ($tokenStr = $request->query('token') ?: $request->query('api_token') ?: $request->bearerToken())) {
            $tokenStr = trim(str_replace('Bearer ', '', $tokenStr));
            $tokenRecord = \Laravel\Sanctum\PersonalAccessToken::findToken($tokenStr);
            if ($tokenRecord && $tokenRecord->tokenable) {
                $user = $tokenRecord->tokenable;
            }
        }

        // Enforce tenant authorization if authenticated user belongs to another business
        if ($user && $user->business_id && (int) $invoice->business_id !== (int) $user->business_id && !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized access to invoice.');
        }

        $business = $user?->business ?? $invoice->business ?? \App\Models\Business::find($invoice->business_id);
        abort_if(!$business, 404, 'Business profile not found.');

        $invoice->load(['party', 'items.unit', 'payments', 'parentInvoice', 'branch', 'bankAccount']);

        $invoiceSettings = $business->resolved_invoice_settings;
        $primaryColor    = $invoiceSettings['primary_color'] ?? '#1e3a8a';

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'business', 'invoiceSettings', 'primaryColor'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('chroot', public_path());

        $filename = str_replace(['/', ' ', '#'], '-', $invoice->document_number) . '.pdf';

        if ($request->boolean('preview') || $request->boolean('overview') || $request->query('mode') === 'preview' || $request->query('mode') === 'overview' || $request->header('Accept') === 'application/pdf') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    // =========================================================================
    // SEND INVOICE TO CUSTOMER — Email & WhatsApp
    // =========================================================================

    /**
     * Send invoice to customer via Email / WhatsApp.
     * POST /invoices/{invoice}/send
     */
    public function sendToCustomer(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        // Support both email/phone and recipient_email/recipient_phone payloads
        $request->merge([
            'email' => $request->input('email') ?? $request->input('recipient_email'),
            'phone' => $request->input('phone') ?? $request->input('recipient_phone'),
        ]);

        $validated = $request->validate([
            'channel'        => 'required|in:email,whatsapp,both',
            'email'          => 'required_if:channel,email,both|nullable|email|max:150',
            'phone'          => 'required_if:channel,whatsapp,both|nullable|string|max:20',
            'custom_message' => 'nullable|string|max:2000',
        ]);

        $channel       = $validated['channel'];
        $customMessage = $validated['custom_message'] ?? null;
        $results       = [];

        // Email
        if (in_array($channel, ['email', 'both']) && !empty($validated['email'])) {
            $results['email'] = $this->communicationService->sendByEmail(
                $business,
                $invoice,
                $validated['email'],
                $invoice->party?->name,
                $customMessage
            );
        }

        // WhatsApp via Fast2SMS API (with wa.me deep-link fallback)
        if (in_array($channel, ['whatsapp', 'both']) && !empty($validated['phone'])) {
            $pdfUrl = $invoice->getPublicPdfUrl();
            $waLink = $this->communicationService->buildWhatsAppLink(
                $business,
                $invoice,
                $validated['phone'],
                $pdfUrl,
                $customMessage
            );

            $fast2Sms = app(\App\Services\Fast2SmsWhatsAppService::class);
            if ($fast2Sms->isConfigured()) {
                $payUrl = $invoice->getPublicPaymentUrl();
                $customWithLinks = $customMessage;
                if (!empty($customWithLinks)) {
                    if ((float) $invoice->balance_due > 0 && !str_contains($customWithLinks, $payUrl)) {
                        $customWithLinks .= "\n\nPay Online: " . $payUrl;
                    }
                    if (!str_contains($customWithLinks, $pdfUrl)) {
                        $customWithLinks .= "\nPDF: " . $pdfUrl;
                    }
                }
                $f2sRes = !empty($customWithLinks)
                    ? $fast2Sms->sendWhatsAppMessage($validated['phone'], $customWithLinks, $pdfUrl)
                    : $fast2Sms->sendInvoiceWhatsApp($business, $invoice, $validated['phone'], $pdfUrl);

                $results['whatsapp'] = [
                    'success'       => !empty($f2sRes['success']),
                    'provider'      => 'fast2sms',
                    'message'       => $f2sRes['message'] ?? ($f2sRes['success'] ? 'WhatsApp sent via Fast2SMS.' : 'Fast2SMS dispatch failed.'),
                    'whatsapp_url'  => !empty($f2sRes['success']) ? null : $waLink,
                    'fallback_link' => $waLink,
                ];
            } else {
                $results['whatsapp'] = [
                    'success'      => true,
                    'provider'     => 'whatsapp_link',
                    'channel'      => 'whatsapp',
                    'whatsapp_url' => $waLink,
                ];
            }
        }

        $invoice->update(['document_status' => 'sent']);

        $successMsg = '';
        if (!empty($results['email']['success'])) {
            $successMsg .= 'Invoice emailed successfully. ';
        } elseif (!empty($results['email']) && empty($results['email']['success'])) {
            $successMsg .= 'Email notice: ' . ($results['email']['message'] ?? 'SMTP not configured') . '. ';
        }
        if (!empty($results['whatsapp'])) {
            if (($results['whatsapp']['provider'] ?? '') === 'fast2sms') {
                $successMsg .= $results['whatsapp']['success']
                    ? 'WhatsApp sent via Fast2SMS.'
                    : ('Fast2SMS notice: ' . ($results['whatsapp']['message'] ?? 'Failed') . ' (fallback link ready).');
            } elseif (!empty($results['whatsapp']['whatsapp_url'])) {
                $successMsg .= 'WhatsApp link ready.';
            }
        }

        if ($request->expectsJson()) {
            $hasAnySuccess = !empty($results['email']['success']) || !empty($results['whatsapp']['success']) || !empty($results['whatsapp']['whatsapp_url']);
            return response()->json([
                'success'      => $hasAnySuccess,
                'status'       => $hasAnySuccess ? 'success' : 'error',
                'message'      => trim($successMsg) ?: 'Invoice dispatched.',
                'whatsapp_url' => $results['whatsapp']['whatsapp_url'] ?? null,
                'results'      => $results,
            ]);
        }

        return back()
            ->with('success', trim($successMsg) ?: 'Invoice sent.')
            ->with('whatsapp_url', $results['whatsapp']['whatsapp_url'] ?? null);
    }

    // =========================================================================
    // PURCHASE BILL — Upload Vendor Bill
    // =========================================================================

    public function uploadVendorBill(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);
        abort_if($invoice->document_type !== 'purchase_bill', 422, 'Vendor bill upload is only for Purchase Bills.');

        $request->validate([
            'vendor_bill' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        if ($invoice->vendor_bill_path && Storage::disk('public')->exists($invoice->vendor_bill_path)) {
            Storage::disk('public')->delete($invoice->vendor_bill_path);
        }

        $path = $request->file('vendor_bill')->store('vendor_bills/' . $business->id, 'public');
        $invoice->update(['vendor_bill_path' => $path]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'vendor_bill_path' => $path, 'url' => Storage::disk('public')->url($path)])
            : back()->with('success', 'Vendor bill uploaded successfully.');
    }

    // =========================================================================
    // AI BILL SCANNER
    // =========================================================================

    public function aiBillScan(Request $request)
    {
        try {
            $user = $request->user();
            $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

            $request->validate([
                'vendor_bill' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            ]);

            $result = $this->billScanner->scanBill($request->file('vendor_bill'));

            if (!$result['success']) {
                return response()->json(['status' => 'error', 'message' => $result['message']], 422);
            }

            $matchedParty = null;
            if (!empty($result['data']['vendor_gstin']) && $business) {
                $matchedParty = \App\Models\Party::where('business_id', $business->id)
                    ->where('gstin', strtoupper($result['data']['vendor_gstin']))
                    ->first();
            }

            return response()->json([
                'status'        => 'success',
                'source'        => $result['source'] ?? 'ai_scan',
                'message'       => $result['message'] ?? 'Bill scanned successfully',
                'data'          => $result['data'],
                'matched_party' => $matchedParty ? ['id' => $matchedParty->id, 'name' => $matchedParty->name] : null,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('aiBillScan error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Scanner error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // AUTO CREATE PURCHASE BILL DIRECTLY FROM UPLOADED BILL (AI Scanning)
    // =========================================================================
    public function autoCreatePurchaseBillFromUpload(Request $request)
    {
        $user = $request->user() ?: auth()->user();
        $business = $user?->getOrResolveBusiness() ?? ($user?->business_id ? Business::find($user->business_id) : null);
        abort_if(!$business, 403, 'No authorized business account linked.');
        $request->validate([
            'bill_file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $uploadedFile = $request->file('bill_file');
        $storedPath = $uploadedFile->store('vendor_bills/' . $business->id, 'public');

        // Run AI / Regex bill scanner
        $scanResult = $this->billScanner->scanBill($uploadedFile);
        $scanned = $scanResult['data'] ?? [];

        // 1. Resolve or Create Vendor Party
        $vendorName = !empty($scanned['vendor_name']) ? trim($scanned['vendor_name']) : 'Vendor ' . date('d-m-Y');
        $vendorGstin = !empty($scanned['vendor_gstin']) ? strtoupper(trim($scanned['vendor_gstin'])) : null;

        $party = null;
        if ($vendorGstin) {
            $party = Party::where('business_id', $business->id)
                ->where('gstin', $vendorGstin)
                ->first();
        }
        if (!$party && $vendorName) {
            $party = Party::where('business_id', $business->id)
                ->where('party_type', 'vendor')
                ->where('name', $vendorName)
                ->first();
        }

        if (!$party) {
            // Auto create party with GST lookup if GSTIN present
            $lookupService = app(\App\Services\GstLookupApiService::class);
            $gstData = $vendorGstin ? $lookupService->lookupGstin($vendorGstin) : [];
            $stateCode = $vendorGstin ? substr($vendorGstin, 0, 2) : $business->state_code;
            $stateName = \App\Services\GstCalculationAndReportService::GST_STATES[$stateCode] ?? $business->state_name;

            $billingAddr = $gstData['billing_address'] ?? ($vendorName . ', ' . $stateName);
            $shippingAddr = $gstData['shipping_address'] ?? $billingAddr;

            $count = Party::where('business_id', $business->id)->count() + 1;
            $partyCode = 'VND-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

            $party = Party::create([
                'business_id' => $business->id,
                'party_code' => $partyCode,
                'party_type' => 'vendor',
                'name' => $vendorName,
                'company_name' => $gstData['legal_name'] ?? ($gstData['trade_name'] ?? $vendorName),
                'gst_registration_type' => $vendorGstin ? 'registered_regular' : 'unregistered',
                'gstin' => $vendorGstin,
                'pan_number' => $vendorGstin ? substr($vendorGstin, 2, 10) : null,
                'phone' => '0000000000',
                'email' => null,
                'billing_address' => $billingAddr,
                'billing_city' => $gstData['city'] ?? ($business->city ?: 'HQ'),
                'billing_state_code' => $stateCode,
                'billing_state_name' => $stateName,
                'billing_pincode' => $gstData['pincode'] ?? '000000',
                'shipping_address' => $shippingAddr,
                'shipping_city' => $gstData['city'] ?? ($business->city ?: 'HQ'),
                'shipping_state_code' => $stateCode,
                'shipping_state_name' => $stateName,
                'shipping_pincode' => $gstData['pincode'] ?? '000000',
                'current_payable' => 0,
                'current_receivable' => 0,
                'is_active' => true,
            ]);
        }

        // 2. Prepare Invoice Number and Dates
        $docNumber = !empty($scanned['invoice_number']) ? trim($scanned['invoice_number']) : ('PB-' . date('Ymd-His'));
        $existing = Invoice::where('business_id', $business->id)
            ->where('document_type', 'purchase_bill')
            ->where('document_number', $docNumber)
            ->first();
        if ($existing) {
            $docNumber .= '-' . rand(10, 99);
        }

        $docDate = !empty($scanned['invoice_date']) ? $scanned['invoice_date'] : date('Y-m-d');
        $posStateCode = $party->billing_state_code ?: $business->state_code;
        $isInterState = ($posStateCode !== $business->state_code);

        // 3. Line items resolution
        $scannedItems = $scanned['items'] ?? [];
        if (empty($scannedItems)) {
            $grand = floatval($scanned['grand_total'] ?? 0);
            $taxable = floatval($scanned['taxable_amount'] ?? ($grand > 0 ? round($grand / 1.18, 2) : 0));
            $scannedItems[] = [
                'name' => 'General Purchase Goods / Supplies',
                'hsn_sac_code' => '9999',
                'quantity' => 1,
                'unit_price' => $taxable,
                'discount_percent' => 0,
                'gst_rate' => 18,
            ];
        }

        $defaultUnit = \App\Models\Unit::where('business_id', $business->id)->first()
            ?: \App\Models\Unit::create(['business_id' => $business->id, 'name' => 'Pieces', 'short_name' => 'PCS']);

        $defaultGroup = \App\Models\ProductGroup::where('business_id', $business->id)->first()
            ?: \App\Models\ProductGroup::create(['business_id' => $business->id, 'name' => 'General Goods', 'description' => 'Default system product group']);

        $totalTaxable = 0;
        $totalCgst = 0;
        $totalSgst = 0;
        $totalIgst = 0;
        $itemsToInsert = [];

        foreach ($scannedItems as $sItem) {
            $pName = trim($sItem['name'] ?? 'Purchase Item');
            $hsn = trim($sItem['hsn_sac_code'] ?? '9999');
            $qty = max(floatval($sItem['quantity'] ?? 1), 0.001);
            $rate = max(floatval($sItem['unit_price'] ?? 0), 0);
            $disc = floatval($sItem['discount_percent'] ?? 0);
            $gstRate = floatval($sItem['gst_rate'] ?? 18);

            $product = Product::where('business_id', $business->id)
                ->where('name', $pName)
                ->first();
            if (!$product) {
                $product = Product::create([
                    'business_id' => $business->id,
                    'product_group_id' => $defaultGroup->id,
                    'name' => $pName,
                    'sku' => 'SKU-' . strtoupper(\Illuminate\Support\Str::random(6)),
                    'item_type' => 'product',
                    'hsn_sac_code' => $hsn,
                    'primary_unit_id' => $defaultUnit->id,
                    'purchase_price' => $rate,
                    'sales_price' => round($rate * 1.2, 2),
                    'gst_rate' => $gstRate,
                    'current_stock' => 0,
                    'is_active' => true,
                ]);
            }

            $lineTaxable = round(($qty * $rate) * (1 - ($disc / 100)), 2);
            $lineCgst = 0; $lineSgst = 0; $lineIgst = 0;

            if ($isInterState) {
                $lineIgst = round($lineTaxable * ($gstRate / 100), 2);
            } else {
                $lineCgst = round($lineTaxable * ($gstRate / 200), 2);
                $lineSgst = round($lineTaxable * ($gstRate / 200), 2);
            }
            $lineTotal = $lineTaxable + $lineCgst + $lineSgst + $lineIgst;

            $totalTaxable += $lineTaxable;
            $totalCgst += $lineCgst;
            $totalSgst += $lineSgst;
            $totalIgst += $lineIgst;

            $itemsToInsert[] = [
                'product_id' => $product->id,
                'item_name' => $product->name,
                'unit_id' => $defaultUnit->id,
                'unit_short_name' => $defaultUnit->short_name ?: 'PCS',
                'hsn_sac_code' => $hsn ?: ($product->hsn_sac_code ?: '9999'),
                'quantity' => $qty,
                'primary_unit_quantity' => $qty,
                'unit_price' => $rate,
                'discount_percent' => $disc,
                'discount_amount' => round(($qty * $rate) * ($disc / 100), 2),
                'taxable_value' => $lineTaxable,
                'gst_rate' => $gstRate,
                'cgst_rate' => $isInterState ? 0 : ($gstRate / 2),
                'cgst_amount' => $lineCgst,
                'sgst_rate' => $isInterState ? 0 : ($gstRate / 2),
                'sgst_amount' => $lineSgst,
                'igst_rate' => $isInterState ? $gstRate : 0,
                'igst_amount' => $lineIgst,
                'cess_rate' => 0,
                'cess_amount' => 0,
                'line_total' => $lineTotal,
                'product_ref' => $product,
            ];
        }

        $grandTotal = $totalTaxable + $totalCgst + $totalSgst + $totalIgst;

        $invoice = Invoice::create([
            'business_id' => $business->id,
            'branch_id' => session('active_branch_id') ?: $business->branches->first()?->id,
            'party_id' => $party->id,
            'document_type' => 'purchase_bill',
            'document_number' => $docNumber,
            'document_date' => $docDate,
            'billing_state_code' => $posStateCode ?: ($business->state_code ?: '27'),
            'place_of_supply_state_code' => $posStateCode ?: ($business->state_code ?: '27'),
            'place_of_supply_name' => \App\Services\GstCalculationAndReportService::GST_STATES[$posStateCode] ?? ($business->state_name ?? 'State'),
            'is_inter_state' => $isInterState ? 1 : 0,
            'gst_supply_type' => $party->gstin ? 'B2B' : 'B2CS',
            'taxable_amount' => $totalTaxable,
            'cgst_amount' => $totalCgst,
            'sgst_amount' => $totalSgst,
            'igst_amount' => $totalIgst,
            'total_tax_amount' => ($totalCgst + $totalSgst + $totalIgst),
            'shipping_charges' => 0,
            'round_off' => 0,
            'grand_total' => $grandTotal,
            'paid_amount' => 0,
            'balance_due' => $grandTotal,
            'payment_status' => 'unpaid',
            'document_status' => 'confirmed',
            'vendor_bill_path' => $storedPath,
            'billing_address' => $party->full_billing_address,
            'shipping_address' => $party->full_shipping_address,
            'terms_and_conditions' => 'Auto-imported via AI Bill Scanner',
        ]);

        foreach ($itemsToInsert as $ins) {
            $prodRef = $ins['product_ref'];
            unset($ins['product_ref']);
            $ins['invoice_id'] = $invoice->id;
            \App\Models\InvoiceItem::create($ins);
            $prodRef->increment('current_stock', $ins['quantity']);
        }

        $party->increment('current_payable', $grandTotal);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Purchase bill #' . $invoice->document_number . ' successfully created!',
                'invoice_id' => $invoice->id,
                'invoice' => $invoice->load('items', 'party'),
            ]);
        }

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Purchase Bill #' . $invoice->document_number . ' successfully auto-created from uploaded bill! Line items, vendor, and taxes recorded.');
    }
}
