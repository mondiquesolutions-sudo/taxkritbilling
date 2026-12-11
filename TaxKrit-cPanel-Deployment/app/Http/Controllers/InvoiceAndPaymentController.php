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
        $user = $request->user();
        $business = $user->business;
        $docType = $request->query('type', 'sales_invoice');
        $activeBranchId = $request->query('branch_id') ?? session('active_branch_id') ?? $user->default_branch_id;

        $query = Invoice::with(['party', 'items', 'branch'])
            ->where('business_id', $business->id)
            ->where('document_type', $docType)
            ->latest('document_date')
            ->latest('id');

        if ($activeBranchId && $request->query('filter_branch')) {
            $query->where('branch_id', $activeBranchId);
        }

        $invoices = $query->get();
        $parties = Party::where('business_id', $business->id)->orderBy('name')->get();
        $products = Product::with(['primaryUnit', 'secondaryUnit'])->where('business_id', $business->id)->orderBy('name')->get();
        $units = Unit::where('business_id', $business->id)->get();
        $states = GstCalculationAndReportService::GST_STATES;
        $nextNumber = $this->invoiceService->generateNextDocumentNumber($business, $docType);
        $invoiceThemes = Business::INVOICE_THEMES;

        if ($request->expectsJson()) {
            return response()->json([
                'status'        => 'success',
                'document_type' => $docType,
                'next_number'   => $nextNumber,
                'invoices'      => $invoices,
            ]);
        }

        return view('invoices.index', compact('invoices', 'docType', 'parties', 'products', 'units', 'states', 'nextNumber', 'business', 'invoiceThemes'));
    }

    // =========================================================================
    // STORE — Create new document
    // =========================================================================

    public function store(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'document_type'              => 'required|in:sales_invoice,purchase_bill,sales_return,purchase_return,purchase_order,quotation',
            'branch_id'                  => 'nullable|exists:business_branches,id',
            'party_id'                   => 'required|exists:parties,id',
            'document_number'            => 'nullable|string|max:50',
            'reference_number'           => 'nullable|string|max:50',
            'parent_invoice_id'          => 'nullable|exists:invoices,id',
            'document_date'              => 'required|date',
            'due_date'                   => 'nullable|date',
            'place_of_supply_state_code' => 'required|string|max:5',
            'po_number'                  => 'nullable|string|max:60',
            'po_date'                    => 'nullable|date',
            'transport_details'          => 'nullable|string|max:150',
            'eway_bill_number'           => 'nullable|string|max:30',
            'billing_address'            => 'nullable|string|max:500',
            'shipping_address'           => 'nullable|string|max:500',
            'reverse_charge'             => 'nullable|boolean',
            'shipping_charges'           => 'nullable|numeric|min:0',
            'notes'                      => 'nullable|string',
            'terms_and_conditions'       => 'nullable|string',
            'initial_payment_amount'     => 'nullable|numeric|min:0',
            'payment_mode'               => 'nullable|string',
            'send_notifications'         => 'nullable|boolean',
            'items'                      => 'required|array|min:1',
            'items.*.product_id'         => 'required|exists:products,id',
            'items.*.unit_id'            => 'required|exists:units,id',
            'items.*.quantity'           => 'required|numeric|min:0.001',
            'items.*.unit_price'         => 'required|numeric|min:0',
            'items.*.discount_percent'   => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'           => 'required|numeric|min:0|max:40',
            'items.*.cess_rate'          => 'nullable|numeric|min:0|max:100',
            'items.*.description'        => 'nullable|string',
        ]);

        $validated['created_by'] = $request->user()->id;
        $validated['branch_id'] = $validated['branch_id'] ?? session('active_branch_id') ?? $request->user()->default_branch_id;
        $invoice = $this->invoiceService->createDocument($business, $validated);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'invoice' => $invoice], 201)
            : redirect()->route('invoices.show', $invoice->id)->with('success', "{$invoice->document_type_label} #{$invoice->document_number} generated!");
    }

    // =========================================================================
    // CONVERT — Quotation → Sales Invoice, PO → Purchase Bill, Sales Invoice → Sales Return
    // =========================================================================

    public function convertDocument(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $targetType = match ($invoice->document_type) {
            'quotation'      => 'sales_invoice',
            'purchase_order' => 'purchase_bill',
            'sales_invoice'  => 'sales_return',
            default          => abort(422, 'This document type cannot be converted.'),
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
            'party_id'                   => $invoice->party_id,
            'parent_invoice_id'          => $invoice->id,
            'reference_number'           => $invoice->document_number,
            'document_date'              => now()->toDateString(),
            'place_of_supply_state_code' => $invoice->place_of_supply_state_code,
            'shipping_charges'           => (float) $invoice->shipping_charges,
            'notes'                      => 'Converted from ' . $invoice->document_number,
            'items'                      => $itemsPayload,
            'created_by'                 => $request->user()->id,
        ]);

        $invoice->update(['document_status' => 'converted']);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'converted_invoice' => $converted], 201)
            : redirect()->route('invoices.show', $converted->id)->with('success', "Converted {$invoice->document_number} into {$converted->document_number}!");
    }

    // =========================================================================
    // SHOW — View / Print / PDF preview
    // =========================================================================

    public function show(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $requestedTheme = $request->query('theme');
        if ($requestedTheme && array_key_exists($requestedTheme, Business::INVOICE_THEMES)) {
            if ($request->boolean('save_default')) {
                $business->update(['invoice_theme' => $requestedTheme]);
            } else {
                $business->invoice_theme = $requestedTheme;
            }
        }

        $invoice->load(['party', 'items.unit', 'payments', 'parentInvoice', 'branch']);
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

        $invoice->load(['party', 'items.product', 'items.unit', 'branch']);
        $docType = $invoice->document_type;
        $parties = Party::where('business_id', $business->id)->orderBy('name')->get();
        $products = Product::with(['primaryUnit', 'secondaryUnit'])->where('business_id', $business->id)->orderBy('name')->get();
        $units = Unit::where('business_id', $business->id)->get();
        $states = GstCalculationAndReportService::GST_STATES;

        return view('invoices.edit', compact('invoice', 'docType', 'parties', 'products', 'units', 'states', 'business'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $validated = $request->validate([
            'branch_id'                  => 'nullable|exists:business_branches,id',
            'party_id'                   => 'required|exists:parties,id',
            'reference_number'           => 'nullable|string|max:50',
            'document_date'              => 'required|date',
            'due_date'                   => 'nullable|date',
            'place_of_supply_state_code' => 'required|string|max:5',
            'po_number'                  => 'nullable|string|max:60',
            'po_date'                    => 'nullable|date',
            'transport_details'          => 'nullable|string|max:150',
            'eway_bill_number'           => 'nullable|string|max:30',
            'billing_address'            => 'nullable|string|max:500',
            'shipping_address'           => 'nullable|string|max:500',
            'reverse_charge'             => 'nullable|boolean',
            'shipping_charges'           => 'nullable|numeric|min:0',
            'notes'                      => 'nullable|string',
            'terms_and_conditions'       => 'nullable|string',
            'items'                      => 'required|array|min:1',
            'items.*.product_id'         => 'required|exists:products,id',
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

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'payments' => $payments]);
        }

        return view('payments.index', compact('payments', 'parties', 'unpaidInvoices', 'business'));
    }

    public function storePayment(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'party_id'               => 'required|exists:parties,id',
            'invoice_id'             => 'nullable|exists:invoices,id',
            'payment_type'           => 'required|in:payment_received,payment_made,refund',
            'payment_date'           => 'nullable|date',
            'amount'                 => 'required|numeric|min:0.01',
            'payment_mode'           => 'required|in:cash,bank_transfer,upi_qr,cheque,razorpay,phonepe,paytm,cashfree,instamojo',
            'gateway_order_id'       => 'nullable|string|max:150',
            'gateway_transaction_id' => 'nullable|string|max:150',
            'gateway_signature'      => 'nullable|string|max:255',
            'reference_notes'        => 'nullable|string',
        ]);

        $validated['created_by'] = $request->user()->id;
        $payment = $this->invoiceService->recordPayment($business, $validated);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'payment' => $payment], 201)
            : back()->with('success', "Payment #{$payment->payment_number} of ₹" . number_format((float) $payment->amount, 2) . " recorded!");
    }

    public function initiateOnlineGateway(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $validated = $request->validate([
            'gateway' => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,upi_qr,bank_transfer',
            'amount'  => 'nullable|numeric|min:1',
        ]);

        $amount = (float) ($validated['amount'] ?? $invoice->balance_due);
        $session = $this->gatewayService->initiateGatewayPayment($business, $invoice, $validated['gateway'], $amount);

        return response()->json(['status' => 'success', 'gateway_session' => $session]);
    }

    // =========================================================================
    // SAVE TO PDF — Server-side DomPDF for all document types
    // =========================================================================

    public function downloadPdf(Request $request, Invoice $invoice)
    {
        $business = $request->user()->business;
        abort_if($invoice->business_id !== $business->id, 403);

        $invoice->load(['party', 'items.unit', 'payments', 'parentInvoice', 'branch']);

        $invoiceSettings = $business->resolved_invoice_settings;
        $primaryColor    = $invoiceSettings['primary_color'] ?? '#1e3a8a';

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'business', 'invoiceSettings', 'primaryColor'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('chroot', public_path());

        $filename = str_replace(['/', ' ', '#'], '-', $invoice->document_number) . '.pdf';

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

        // WhatsApp deep-link
        if (in_array($channel, ['whatsapp', 'both']) && !empty($validated['phone'])) {
            $pdfUrl = route('invoices.pdf', $invoice->id);
            $waLink = $this->communicationService->buildWhatsAppLink(
                $business,
                $invoice,
                $validated['phone'],
                $pdfUrl,
                $customMessage
            );
            $results['whatsapp'] = ['success' => true, 'channel' => 'whatsapp', 'whatsapp_url' => $waLink];
        }

        $invoice->update(['document_status' => 'sent']);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'results' => $results]);
        }

        $successMsg = '';
        if (!empty($results['email']['success'])) $successMsg .= 'Invoice emailed. ';
        if (!empty($results['whatsapp']['whatsapp_url'])) $successMsg .= 'WhatsApp link ready.';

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
        $business = $request->user()->business;

        $request->validate([
            'vendor_bill' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $result = $this->billScanner->scanBill($request->file('vendor_bill'));

        if (!$result['success']) {
            return response()->json(['status' => 'error', 'message' => $result['message']], 422);
        }

        $matchedParty = null;
        if (!empty($result['data']['vendor_gstin'])) {
            $matchedParty = \App\Models\Party::where('business_id', $business->id)
                ->where('gstin', strtoupper($result['data']['vendor_gstin']))
                ->first();
        }

        return response()->json([
            'status'        => 'success',
            'source'        => $result['source'],
            'message'       => $result['message'],
            'data'          => $result['data'],
            'matched_party' => $matchedParty ? ['id' => $matchedParty->id, 'name' => $matchedParty->name] : null,
        ]);
    }

    // =========================================================================
    // AUTO CREATE PURCHASE BILL DIRECTLY FROM UPLOADED BILL (AI Scanning)
    // =========================================================================
    public function autoCreatePurchaseBillFromUpload(Request $request)
    {
        $business = $request->user()->business;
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

            $party = Party::create([
                'business_id' => $business->id,
                'party_type' => 'vendor',
                'name' => $vendorName,
                'trade_name' => $gstData['trade_name'] ?? $vendorName,
                'gstin' => $vendorGstin,
                'pan_number' => $vendorGstin ? substr($vendorGstin, 2, 10) : null,
                'phone' => 'N/A',
                'email' => null,
                'billing_address_line1' => $billingAddr,
                'billing_state_code' => $stateCode,
                'billing_state_name' => $stateName,
                'billing_pincode' => $gstData['pincode'] ?? '000000',
                'shipping_address_line1' => $shippingAddr,
                'shipping_state_code' => $stateCode,
                'shipping_state_name' => $stateName,
                'shipping_pincode' => $gstData['pincode'] ?? '000000',
                'is_same_as_billing' => true,
                'current_payable' => 0,
                'current_receivable' => 0,
                'status' => 'active',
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
                    'name' => $pName,
                    'item_type' => 'goods',
                    'hsn_sac_code' => $hsn,
                    'primary_unit_id' => $defaultUnit->id,
                    'purchase_price' => $rate,
                    'sales_price' => round($rate * 1.2, 2),
                    'gst_rate' => $gstRate,
                    'current_stock' => 0,
                    'min_stock_alert' => 5,
                    'status' => 'active',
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
                'unit_id' => $defaultUnit->id,
                'hsn_sac_code' => $hsn,
                'quantity' => $qty,
                'unit_price' => $rate,
                'discount_percent' => $disc,
                'taxable_amount' => $lineTaxable,
                'gst_rate' => $gstRate,
                'cgst_amount' => $lineCgst,
                'sgst_amount' => $lineSgst,
                'igst_amount' => $lineIgst,
                'total_amount' => $lineTotal,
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
            'place_of_supply_state_code' => $posStateCode,
            'place_of_supply_name' => \App\Services\GstCalculationAndReportService::GST_STATES[$posStateCode] ?? 'State',
            'is_inter_state' => $isInterState,
            'gst_supply_type' => $party->gstin ? 'b2b' : 'b2c',
            'taxable_amount' => $totalTaxable,
            'cgst_amount' => $totalCgst,
            'sgst_amount' => $totalSgst,
            'igst_amount' => $totalIgst,
            'total_tax_amount' => ($totalCgst + $totalSgst + $totalIgst),
            'shipping_charges' => 0,
            'round_off_amount' => 0,
            'grand_total' => $grandTotal,
            'amount_paid' => 0,
            'balance_due' => $grandTotal,
            'payment_status' => 'unpaid',
            'document_status' => 'final',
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
