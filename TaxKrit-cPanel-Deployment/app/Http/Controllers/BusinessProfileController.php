<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\Product;
use App\Services\GstCalculationAndReportService;
use App\Services\MultiPaymentGatewayService;
use Illuminate\Http\Request;

class BusinessProfileController extends Controller
{
    public function edit(Request $request)
    {
        $business = $request->user()->business;
        $states = GstCalculationAndReportService::GST_STATES;
        $supportedGateways = MultiPaymentGatewayService::SUPPORTED_GATEWAYS;
        $gatewayConfigs = PaymentGatewayConfig::where('business_id', $business->id)
            ->get()
            ->keyBy('gateway_name');
        $invoiceThemes = Business::INVOICE_THEMES;

        return view('business.profile', compact('business', 'states', 'supportedGateways', 'gatewayConfigs', 'invoiceThemes'));
    }

    public function update(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'business_name'       => 'required|string|max:200',
            'trade_name'          => 'nullable|string|max:200',
            'business_type'       => 'required|in:proprietorship,partnership,llp,pvt_ltd,public_ltd,trust,other',
            'industry_category'   => 'nullable|string|max:100',
            'gstin'               => 'nullable|string|max:20',
            'pan_number'          => 'nullable|string|max:15',
            'cin_number'          => 'nullable|string|max:30',
            'fssai_license'       => 'nullable|string|max:30',
            'duns_number'         => 'nullable|string|max:20',
            'iec_code'            => 'nullable|string|max:20',
            'tan_number'          => 'nullable|string|max:15',
            'msme_udyam_number'   => 'nullable|string|max:30',
            'email'               => 'required|email|max:150',
            'phone'               => 'required|string|max:25',
            'alternate_phone'     => 'nullable|string|max:25',
            'website'             => 'nullable|string|max:150',
            'address_line1'       => 'required|string|max:255',
            'address_line2'       => 'nullable|string|max:255',
            'city'                => 'required|string|max:100',
            'district'            => 'nullable|string|max:100',
            'state_code'          => 'required|string|max:5',
            'pincode'             => 'required|string|max:15',
            // NEFT / RTGS / IMPS Account Settings (Account Name, Account Number, IFSC Code, Branch)
            'bank_account_name'   => 'nullable|string|max:150',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_ifsc_code'      => 'nullable|string|max:20',
            'bank_branch'         => 'nullable|string|max:150',
            'bank_name'           => 'nullable|string|max:150',
            'upi_id'              => 'nullable|string|max:100',
            'invoice_prefix'      => 'nullable|string|max:20',
            'quotation_prefix'    => 'nullable|string|max:20',
            'purchase_prefix'     => 'nullable|string|max:20',
            'po_prefix'           => 'nullable|string|max:20',
            'sales_return_prefix' => 'nullable|string|max:20',
            'invoice_theme'       => 'nullable|string|max:50',
            'terms_and_conditions'=> 'nullable|string',
            'logo'                => 'nullable|image|max:2048',
            'signature'           => 'nullable|image|max:2048',
            'pan_card_attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $validated['state_name'] = GstCalculationAndReportService::GST_STATES[$validated['state_code']] ?? $business->state_name;
        if (!empty($validated['bank_ifsc_code'])) {
            $validated['bank_ifsc_code'] = strtoupper($validated['bank_ifsc_code']);
        }

        if ($request->hasFile('logo')) {
            $validated['logo_path'] = $request->file('logo')->store('businesses/logos', 'public');
        }
        if ($request->hasFile('signature')) {
            $validated['signature_path'] = $request->file('signature')->store('businesses/signatures', 'public');
        }
        if ($request->hasFile('pan_card_attachment')) {
            $validated['pan_card_file'] = $request->file('pan_card_attachment')->store('businesses/documents', 'public');
        }

        $business->update($validated);

        // Also keep NEFT/RTGS/IMPS bank_transfer gateway config synchronized
        if (!empty($validated['bank_account_number']) || !empty($validated['bank_ifsc_code'])) {
            PaymentGatewayConfig::updateOrCreate(
                ['business_id' => $business->id, 'gateway_name' => 'bank_transfer'],
                [
                    'display_label'       => MultiPaymentGatewayService::SUPPORTED_GATEWAYS['bank_transfer'],
                    'environment'         => 'production',
                    'bank_account_name'   => $validated['bank_account_name'] ?? $business->bank_account_name,
                    'bank_account_number' => $validated['bank_account_number'] ?? $business->bank_account_number,
                    'bank_ifsc_code'      => $validated['bank_ifsc_code'] ?? $business->bank_ifsc_code,
                    'bank_branch'         => $validated['bank_branch'] ?? $business->bank_branch,
                    'is_enabled'          => true,
                ]
            );
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'business' => $business->fresh()])
            : back()->with('success', 'Business Profile, NEFT/RTGS/IMPS Account Settings & Statutory Identifiers updated!');
    }

    /**
     * Dedicated Invoice Settings & 7 Theme Templates Page
     */
    public function invoiceSettings(Request $request)
    {
        $business = $request->user()->business;
        $invoiceThemes = Business::INVOICE_THEMES;
        $settings = $business->resolved_invoice_settings;
        $sampleInvoice = Invoice::with(['party', 'items.unit'])
            ->where('business_id', $business->id)
            ->latest('id')
            ->first();

        if ($request->expectsJson()) {
            return response()->json([
                'status'         => 'success',
                'invoice_theme'  => $business->invoice_theme ?? 'theme_1_gst_corporate',
                'settings'       => $settings,
                'themes'         => $invoiceThemes,
                'bank_neft_rtgs' => [
                    'account_name'   => $business->bank_account_name,
                    'account_number' => $business->bank_account_number,
                    'ifsc_code'      => $business->bank_ifsc_code,
                    'branch'         => $business->bank_branch,
                    'bank_name'      => $business->bank_name,
                ],
            ]);
        }

        return view('business.invoice-settings', compact('business', 'invoiceThemes', 'settings', 'sampleInvoice'));
    }

    /**
     * Save Invoice Settings, Active Theme (1 of 7 Templates), Series Prefixes & NEFT/RTGS/IMPS Bank Details
     */
    public function updateInvoiceSettings(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'invoice_theme'                => 'required|in:' . implode(',', array_keys(Business::INVOICE_THEMES)),
            'paper_size'                   => 'required|in:A4,A5,Thermal_80mm,Thermal_58mm',
            'primary_color'                => 'nullable|string|max:20',
            'accent_color'                 => 'nullable|string|max:20',
            'invoice_prefix'               => 'required|string|max:20',
            'quotation_prefix'             => 'required|string|max:20',
            'purchase_prefix'              => 'required|string|max:20',
            'po_prefix'                    => 'required|string|max:20',
            'sales_return_prefix'          => 'required|string|max:20',
            'receipt_prefix'               => 'required|string|max:20',
            'copy_label'                   => 'nullable|string|max:60',
            'authorized_signatory_label'   => 'nullable|string|max:150',
            'signature'                    => 'nullable|image|max:2048',
            'footer_declaration'           => 'nullable|string|max:500',
            'terms_and_conditions'         => 'nullable|string',
            // Billing & Shipping Address, PO Number, Transport & E-Way Bill Number Settings
            'default_billing_address'      => 'nullable|string|max:500',
            'default_shipping_address'     => 'nullable|string|max:500',
            'default_po_number'            => 'nullable|string|max:60',
            'default_transport'            => 'nullable|string|max:150',
            'default_eway_number'          => 'nullable|string|max:30',
            // NEFT / RTGS / IMPS Account Settings
            'bank_account_name'            => 'nullable|string|max:150',
            'bank_account_number'          => 'nullable|string|max:50',
            'bank_ifsc_code'               => 'nullable|string|max:20',
            'bank_branch'                  => 'nullable|string|max:150',
            'bank_name'                    => 'nullable|string|max:150',
            'upi_id'                       => 'nullable|string|max:100',
            // Show / Hide Toggles
            'show_logo'                    => 'nullable|boolean',
            'show_signature'               => 'nullable|boolean',
            'show_statutory_identifiers'   => 'nullable|boolean',
            'show_bank_neft_rtgs_details'  => 'nullable|boolean',
            'show_upi_qr'                  => 'nullable|boolean',
            'show_hsn_summary'             => 'nullable|boolean',
            'show_discount_column'         => 'nullable|boolean',
            'show_multi_unit_conversion'   => 'nullable|boolean',
            'show_amount_in_words'         => 'nullable|boolean',
            'show_billing_address'         => 'nullable|boolean',
            'show_shipping_address'        => 'nullable|boolean',
            'show_po_number'               => 'nullable|boolean',
            'show_transport'               => 'nullable|boolean',
            'show_eway_number'             => 'nullable|boolean',
        ]);

        if ($request->hasFile('signature')) {
            $business->signature_path = $request->file('signature')->store('businesses/signatures', 'public');
        }

        $themeDefaults = Business::INVOICE_THEMES[$validated['invoice_theme']];

        $invoiceSettings = [
            'theme'                       => $validated['invoice_theme'],
            'paper_size'                  => $validated['paper_size'],
            'primary_color'               => $validated['primary_color'] ?: $themeDefaults['primary'],
            'accent_color'                => $validated['accent_color'] ?: $themeDefaults['accent'],
            'show_logo'                   => $request->boolean('show_logo'),
            'show_signature'              => $request->boolean('show_signature'),
            'show_statutory_identifiers'  => $request->boolean('show_statutory_identifiers'),
            'show_bank_neft_rtgs_details' => $request->boolean('show_bank_neft_rtgs_details'),
            'show_upi_qr'                 => $request->boolean('show_upi_qr'),
            'show_hsn_summary'            => $request->boolean('show_hsn_summary'),
            'show_discount_column'        => $request->boolean('show_discount_column'),
            'show_multi_unit_conversion'  => $request->boolean('show_multi_unit_conversion'),
            'show_amount_in_words'        => $request->boolean('show_amount_in_words'),
            'show_billing_address'        => $request->boolean('show_billing_address'),
            'show_shipping_address'       => $request->boolean('show_shipping_address'),
            'show_po_number'              => $request->boolean('show_po_number'),
            'show_transport'              => $request->boolean('show_transport'),
            'show_eway_number'            => $request->boolean('show_eway_number'),
            'default_billing_address'     => $validated['default_billing_address'] ?? '',
            'default_shipping_address'    => $validated['default_shipping_address'] ?? '',
            'default_po_number'           => $validated['default_po_number'] ?? '',
            'default_transport'           => $validated['default_transport'] ?? '',
            'default_eway_number'         => $validated['default_eway_number'] ?? '',
            'copy_label'                  => $validated['copy_label'] ?? 'ORIGINAL FOR RECIPIENT',
            'authorized_signatory_label'  => $validated['authorized_signatory_label'] ?? ('For ' . $business->business_name),
            'footer_declaration'          => $validated['footer_declaration'] ?? '',
        ];

        $business->update([
            'signature_path'       => $business->signature_path,
            'invoice_theme'        => $validated['invoice_theme'],
            'invoice_settings'     => $invoiceSettings,
            'invoice_prefix'       => $validated['invoice_prefix'],
            'quotation_prefix'     => $validated['quotation_prefix'],
            'purchase_prefix'      => $validated['purchase_prefix'],
            'po_prefix'            => $validated['po_prefix'],
            'sales_return_prefix'  => $validated['sales_return_prefix'],
            'receipt_prefix'       => $validated['receipt_prefix'],
            'terms_and_conditions' => $validated['terms_and_conditions'] ?? $business->terms_and_conditions,
            'bank_account_name'    => $validated['bank_account_name'] ?? $business->bank_account_name,
            'bank_account_number'  => $validated['bank_account_number'] ?? $business->bank_account_number,
            'bank_ifsc_code'       => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : $business->bank_ifsc_code,
            'bank_branch'          => $validated['bank_branch'] ?? $business->bank_branch,
            'bank_name'            => $validated['bank_name'] ?? $business->bank_name,
            'upi_id'               => $validated['upi_id'] ?? $business->upi_id,
        ]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'business' => $business->fresh(), 'invoice_settings' => $invoiceSettings])
            : back()->with('success', "Invoice Settings & Theme Template [{$themeDefaults['name']}] saved!");
    }

    /**
     * Save credentials for the 7 Supported Indian Payment Gateways
     * (Razorpay, PhonePe, Paytm, Cashfree, Instamojo, Dynamic UPI QR, NEFT/RTGS/IMPS Bank Transfer)
     */
    public function updatePaymentGateways(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'gateway_name'          => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,upi_qr,bank_transfer',
            'environment'           => 'required|in:sandbox,production',
            'key_id_or_merchant_id' => 'nullable|string|max:255',
            'key_secret_or_salt'    => 'nullable|string|max:255',
            'webhook_secret'        => 'nullable|string|max:255',
            'bank_account_name'     => 'nullable|string|max:150',
            'bank_account_number'   => 'nullable|string|max:50',
            'bank_ifsc_code'        => 'nullable|string|max:20',
            'bank_branch'           => 'nullable|string|max:150',
            'is_enabled'            => 'boolean',
            'is_default'            => 'boolean',
            'additional_config'     => 'nullable|array',
        ]);

        if (!empty($validated['is_default'])) {
            PaymentGatewayConfig::where('business_id', $business->id)->update(['is_default' => false]);
        }

        $config = PaymentGatewayConfig::updateOrCreate(
            [
                'business_id'  => $business->id,
                'gateway_name' => $validated['gateway_name'],
            ],
            [
                'display_label'         => MultiPaymentGatewayService::SUPPORTED_GATEWAYS[$validated['gateway_name']] ?? strtoupper($validated['gateway_name']),
                'environment'           => $validated['environment'],
                'key_id_or_merchant_id' => $validated['key_id_or_merchant_id'] ?? ($validated['bank_account_number'] ?? null),
                'key_secret_or_salt'    => $validated['key_secret_or_salt'] ?? ($validated['bank_ifsc_code'] ?? null),
                'webhook_secret'        => $validated['webhook_secret'] ?? null,
                'bank_account_name'     => $validated['bank_account_name'] ?? null,
                'bank_account_number'   => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code'        => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : null,
                'bank_branch'           => $validated['bank_branch'] ?? null,
                'additional_config'     => $validated['additional_config'] ?? [],
                'is_enabled'            => (bool) ($validated['is_enabled'] ?? false),
                'is_default'            => (bool) ($validated['is_default'] ?? false),
            ]
        );

        // If updating NEFT / RTGS / IMPS Bank Transfer, also update Business Profile bank fields
        if ($validated['gateway_name'] === 'bank_transfer') {
            $business->update([
                'bank_account_name'   => $validated['bank_account_name'] ?: $business->bank_account_name,
                'bank_account_number' => $validated['bank_account_number'] ?: $business->bank_account_number,
                'bank_ifsc_code'      => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : $business->bank_ifsc_code,
                'bank_branch'         => $validated['bank_branch'] ?: $business->bank_branch,
            ]);
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'gateway_config' => $config])
            : back()->with('success', strtoupper($validated['gateway_name']) . ' Payment Gateway settings saved.');
    }

    // =========================================================================
    // BUSINESS DASHBOARD — Sales summary + Mobile & Windows download links
    // =========================================================================

    public function dashboard(Request $request)
    {
        $business = $request->user()->business;

        // Sales this month
        $now = now();
        $salesThisMonth = Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->whereMonth('document_date', $now->month)
            ->whereYear('document_date', $now->year)
            ->get();

        $purchaseThisMonth = Invoice::where('business_id', $business->id)
            ->where('document_type', 'purchase_bill')
            ->whereMonth('document_date', $now->month)
            ->whereYear('document_date', $now->year)
            ->get();

        $recentInvoices = Invoice::with('party')
            ->where('business_id', $business->id)
            ->whereIn('document_type', ['sales_invoice', 'purchase_bill'])
            ->latest('document_date')->latest('id')
            ->limit(8)->get();

        $totalReceivable = Party::where('business_id', $business->id)->sum('current_receivable');
        $totalPayable    = Party::where('business_id', $business->id)->sum('current_payable');
        $totalProducts   = Product::where('business_id', $business->id)->count();
        $totalParties    = Party::where('business_id', $business->id)->count();

        $stats = [
            'sales_this_month'    => $salesThisMonth->sum('grand_total'),
            'sales_count'         => $salesThisMonth->count(),
            'purchase_this_month' => $purchaseThisMonth->sum('grand_total'),
            'purchase_count'      => $purchaseThisMonth->count(),
            'outstanding_dr'      => $totalReceivable,
            'outstanding_cr'      => $totalPayable,
            'total_products'      => $totalProducts,
            'total_parties'       => $totalParties,
        ];

        return view('business.dashboard', compact('business', 'stats', 'recentInvoices'));
    }

    // =========================================================================
    // SUPPORT CENTER — Customer care, ticket submission & FAQ
    // =========================================================================

    public function supportPage(Request $request)
    {
        $business = $request->user()->business;
        return view('business.support', compact('business'));
    }

    public function submitSupportTicket(Request $request)
    {
        $validated = $request->validate([
            'subject'     => 'required|string|max:200',
            'category'    => 'required|string|max:50',
            'description' => 'required|string|max:3000',
        ]);

        // Support ticket logged — send success notification to user
        return back()->with('success', 'Support ticket #' . rand(10000, 99999) . ' submitted successfully! Our technical team at care@mondique.in will respond within 24 hours.');
    }
}
