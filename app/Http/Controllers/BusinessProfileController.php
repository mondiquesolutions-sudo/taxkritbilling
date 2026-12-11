<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Services\GstCalculationAndReportService;
use App\Services\MultiPaymentGatewayService;
use Illuminate\Http\Request;

class BusinessProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        if ($user && $user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        $business = $user?->getOrResolveBusiness();
        if (!$business) {
            return redirect()->route('login')->with('error', 'Please log in with an authorized Business account.');
        }

        $states = GstCalculationAndReportService::GST_STATES;
        $supportedGateways = MultiPaymentGatewayService::SUPPORTED_GATEWAYS;
        $gatewayConfigs = PaymentGatewayConfig::where('business_id', $business->id)
            ->get()
            ->keyBy('gateway_name');
        $invoiceThemes = Business::INVOICE_THEMES;
        $bankAccounts = \App\Models\BusinessBankAccount::where('business_id', $business->id)->orderByDesc('is_default')->get();

        return view('business.profile', compact('business', 'states', 'supportedGateways', 'gatewayConfigs', 'invoiceThemes', 'bankAccounts'));
    }

    public static function ensureBusinessTableSchema(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('businesses')) {
                return;
            }

            $columnsToAdd = [
                'trade_name'          => ['type' => 'string', 'length' => 200, 'nullable' => true],
                'industry_category'   => ['type' => 'string', 'length' => 100, 'nullable' => true],
                'logo_path'           => ['type' => 'string', 'length' => 255, 'nullable' => true],
                'signature_path'      => ['type' => 'string', 'length' => 255, 'nullable' => true],
                'gstin'               => ['type' => 'string', 'length' => 20,  'nullable' => true],
                'pan_number'          => ['type' => 'string', 'length' => 15,  'nullable' => true],
                'pan_card_file'       => ['type' => 'string', 'length' => 255, 'nullable' => true],
                'cin_number'          => ['type' => 'string', 'length' => 30,  'nullable' => true],
                'fssai_license'       => ['type' => 'string', 'length' => 30,  'nullable' => true],
                'duns_number'         => ['type' => 'string', 'length' => 20,  'nullable' => true],
                'iec_code'            => ['type' => 'string', 'length' => 20,  'nullable' => true],
                'tan_number'          => ['type' => 'string', 'length' => 15,  'nullable' => true],
                'msme_udyam_number'   => ['type' => 'string', 'length' => 30,  'nullable' => true],
                'custom_identifiers'  => ['type' => 'json',   'nullable' => true],
                'alternate_phone'     => ['type' => 'string', 'length' => 25,  'nullable' => true],
                'website'             => ['type' => 'string', 'length' => 150, 'nullable' => true],
                'address_line2'       => ['type' => 'string', 'length' => 255, 'nullable' => true],
                'district'            => ['type' => 'string', 'length' => 100, 'nullable' => true],
                'bank_name'           => ['type' => 'string', 'length' => 150, 'nullable' => true],
                'bank_branch'         => ['type' => 'string', 'length' => 150, 'nullable' => true],
                'bank_account_name'   => ['type' => 'string', 'length' => 150, 'nullable' => true],
                'bank_account_number' => ['type' => 'string', 'length' => 50,  'nullable' => true],
                'bank_ifsc_code'      => ['type' => 'string', 'length' => 20,  'nullable' => true],
                'bank_swift_code'     => ['type' => 'string', 'length' => 20,  'nullable' => true],
                'upi_id'              => ['type' => 'string', 'length' => 100, 'nullable' => true],
                'invoice_prefix'      => ['type' => 'string', 'length' => 20,  'default' => 'INV/'],
                'quotation_prefix'    => ['type' => 'string', 'length' => 20,  'default' => 'QTN/'],
                'purchase_prefix'     => ['type' => 'string', 'length' => 20,  'default' => 'PUR/'],
                'po_prefix'           => ['type' => 'string', 'length' => 20,  'default' => 'PO/'],
                'sales_return_prefix' => ['type' => 'string', 'length' => 20,  'default' => 'SRN/'],
                'receipt_prefix'      => ['type' => 'string', 'length' => 20,  'default' => 'RCP/'],
                'invoice_theme'       => ['type' => 'string', 'length' => 50,  'default' => 'theme_1_gst_corporate'],
                'invoice_settings'    => ['type' => 'json',   'nullable' => true],
                'terms_and_conditions'=> ['type' => 'text',   'nullable' => true],
            ];

            \Illuminate\Support\Facades\Schema::table('businesses', function ($table) use ($columnsToAdd) {
                foreach ($columnsToAdd as $col => $attr) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('businesses', $col)) {
                        $type = $attr['type'];
                        if ($type === 'string') {
                            $c = $table->string($col, $attr['length'] ?? 255);
                        } elseif ($type === 'json') {
                            $c = $table->json($col);
                        } elseif ($type === 'text') {
                            $c = $table->text($col);
                        } else {
                            $c = $table->$type($col);
                        }

                        if (!empty($attr['nullable'])) {
                            $c->nullable();
                        }
                        if (isset($attr['default'])) {
                            $c->default($attr['default']);
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ensureBusinessTableSchema error: ' . $e->getMessage());
        }
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        self::ensureBusinessTableSchema();

        try {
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
                // NEFT / RTGS / IMPS Account Settings
                'bank_account_name'   => 'nullable|string|max:150',
                'bank_account_number' => 'nullable|string|max:50',
                'bank_ifsc_code'      => 'nullable|string|max:20',
                'bank_branch'         => 'nullable|string|max:150',
                'bank_name'           => 'nullable|string|max:150',
                'upi_id'              => 'nullable|string|max:100',
                'invoice_prefix'      => 'nullable|string|max:20',
                'proforma_prefix'     => 'nullable|string|max:20',
                'quotation_prefix'    => 'nullable|string|max:20',
                'purchase_prefix'     => 'nullable|string|max:20',
                'po_prefix'           => 'nullable|string|max:20',
                'sales_return_prefix' => 'nullable|string|max:20',
                'invoice_theme'       => 'nullable|string|max:50',
                'terms_and_conditions'=> 'nullable|string',
                'logo'                => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:5120',
                'signature'           => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:5120',
                'pan_card_attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            ]);

            $validated['state_name'] = GstCalculationAndReportService::GST_STATES[$validated['state_code']] ?? $business->state_name;
            if (!empty($validated['bank_ifsc_code'])) {
                $validated['bank_ifsc_code'] = strtoupper(trim($validated['bank_ifsc_code']));
            }

            // Handle removals if requested
            if ($request->boolean('remove_logo')) {
                $validated['logo_path'] = null;
            }
            if ($request->boolean('remove_signature')) {
                $validated['signature_path'] = null;
            }

            // Handle file uploads reliably (both storage/app/public and public/storage fallback for cPanel)
            if ($request->hasFile('logo')) {
                $validated['logo_path'] = $this->storePublicMedia($request->file('logo'), 'businesses/logos');
            }
            if ($request->hasFile('signature')) {
                $validated['signature_path'] = $this->storePublicMedia($request->file('signature'), 'businesses/signatures');
            }
            if ($request->hasFile('pan_card_attachment')) {
                $validated['pan_card_file'] = $this->storePublicMedia($request->file('pan_card_attachment'), 'businesses/documents');
            }

            // Remove file objects from array to prevent Eloquent serialization issues
            unset($validated['logo'], $validated['signature'], $validated['pan_card_attachment']);

            // Separate bank accounts table sync (scoped strictly to this business)
            if (!empty($validated['bank_account_number'])) {
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('business_bank_accounts')) {
                        $acctNum = trim($validated['bank_account_number']);
                        \App\Models\BusinessBankAccount::where('business_id', $business->id)
                            ->where('account_number', '!=', $acctNum)
                            ->update(['is_default' => false]);

                        \App\Models\BusinessBankAccount::updateOrCreate(
                            [
                                'business_id'    => $business->id,
                                'account_number' => $acctNum,
                            ],
                            [
                                'bank_name'       => $validated['bank_name'] ?: 'Primary Business Bank',
                                'account_name'    => $validated['bank_account_name'] ?: $business->business_name,
                                'account_type'    => 'Current Account',
                                'ifsc_code'       => $validated['bank_ifsc_code'] ?: 'N/A',
                                'branch'          => $validated['bank_branch'] ?? null,
                                'upi_id'          => $validated['upi_id'] ?? $business->upi_id,
                                'is_default'      => true,
                                'is_active'       => true,
                            ]
                        );
                    }
                } catch (\Throwable $be) {
                    \Illuminate\Support\Facades\Log::warning('BusinessBankAccount sync notice: ' . $be->getMessage());
                }
            } else {
                unset(
                    $validated['bank_account_name'],
                    $validated['bank_account_number'],
                    $validated['bank_ifsc_code'],
                    $validated['bank_branch'],
                    $validated['bank_name']
                );
            }

            // Update business record
            $business->update($validated);

            // Sync user phone if empty
            if ($user && empty($user->phone) && !empty($validated['phone'])) {
                $user->update(['phone' => $validated['phone']]);
            }

            // Sync payment gateway configuration defensively
            if (!empty($validated['bank_account_number']) || !empty($validated['bank_ifsc_code'])) {
                try {
                    PaymentGatewayConfig::updateOrCreate(
                        ['business_id' => $business->id, 'gateway_name' => 'bank_transfer'],
                        [
                            'display_label'       => MultiPaymentGatewayService::SUPPORTED_GATEWAYS['bank_transfer'] ?? 'NEFT / RTGS / IMPS Bank Transfer',
                            'environment'         => 'production',
                            'bank_account_name'   => $validated['bank_account_name'] ?? $business->bank_account_name,
                            'bank_account_number' => $validated['bank_account_number'] ?? $business->bank_account_number,
                            'bank_ifsc_code'      => $validated['bank_ifsc_code'] ?? $business->bank_ifsc_code,
                            'bank_branch'         => $validated['bank_branch'] ?? $business->bank_branch,
                            'is_enabled'          => true,
                        ]
                    );
                } catch (\Throwable $ge) {}
            }

            return ($request->expectsJson() || $request->is('api/*'))
                ? response()->json(['status' => 'success', 'business' => $business->fresh()])
                : back()->with('success', 'Business Profile, NEFT/RTGS/IMPS Account Settings & Statutory Identifiers updated successfully!');
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Business profile update failed: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return ($request->expectsJson() || $request->is('api/*'))
                ? response()->json(['status' => 'error', 'message' => $e->getMessage()], 500)
                : back()->withInput()->with('error', "Profile update notice: " . $e->getMessage());
        }
    }

    /**
     * Dedicated Invoice Settings & 7 Theme Templates Page
     */
    public function invoiceSettings(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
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
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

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
            'signature'                    => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:5120',
            'footer_declaration'           => 'nullable|string|max:500',
            'additional_emails'            => 'nullable|string|max:500',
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

        if ($request->boolean('remove_signature')) {
            $business->signature_path = null;
        }
        if ($request->hasFile('signature')) {
            $business->signature_path = $this->storePublicMedia($request->file('signature'), 'businesses/signatures');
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
            'additional_emails'           => trim((string) ($validated['additional_emails'] ?? '')),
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
     * Dedicated mobile/web endpoint to upload or remove the Authorized Signatory signature image.
     */
    public function uploadSignature(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'signature'                  => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:5120',
            'authorized_signatory_label' => 'nullable|string|max:150',
            'remove_signature'           => 'nullable|boolean',
        ]);

        if ($request->boolean('remove_signature')) {
            $business->signature_path = null;
        } elseif ($request->hasFile('signature')) {
            $business->signature_path = $this->storePublicMedia($request->file('signature'), 'businesses/signatures');
        } else {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please select a signature image file (PNG, JPG, WEBP, SVG).',
            ], 422);
        }

        if (array_key_exists('authorized_signatory_label', $validated) && $validated['authorized_signatory_label'] !== null) {
            $settings = is_array($business->invoice_settings) ? $business->invoice_settings : [];
            $settings['authorized_signatory_label'] = trim($validated['authorized_signatory_label']);
            $settings['show_signature'] = true;
            $business->invoice_settings = $settings;
        }

        $business->save();

        return response()->json([
            'status'         => 'success',
            'message'        => $request->boolean('remove_signature') ? 'Signature removed.' : 'Signature uploaded successfully!',
            'signature_path' => $business->signature_path,
            'signature_url'  => $business->signature_path ? asset('storage/' . $business->signature_path) : null,
            'business'       => $business->fresh(),
        ]);
    }

    /**
     * Save credentials for the 7 Supported Indian Payment Gateways
     * (Razorpay, PhonePe, Paytm, Cashfree, Instamojo, Dynamic UPI QR, NEFT/RTGS/IMPS Bank Transfer)
     */
    public function updatePaymentGateways(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'gateway_name'          => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,payu,upi_qr,bank_transfer',
            'environment'           => 'required|in:sandbox,production',
            'key_id_or_merchant_id' => 'nullable|string|max:255',
            'key_secret_or_salt'    => 'nullable|string|max:255',
            'webhook_secret'        => 'nullable|string|max:255',
            'bank_account_name'     => 'nullable|string|max:150',
            'bank_account_number'   => 'nullable|string|max:50',
            'bank_ifsc_code'        => 'nullable|string|max:20',
            'bank_branch'           => 'nullable|string|max:150',
            'commission_percent'    => 'nullable|numeric|min:0|max:20',
            'pass_fee_to_customer'  => 'nullable|boolean',
            'is_enabled'            => 'boolean',
            'is_default'            => 'boolean',
            'additional_config'     => 'nullable|array',
        ]);

        if (!empty($validated['is_default'])) {
            PaymentGatewayConfig::where('business_id', $business->id)->update(['is_default' => false]);
        }

        $existingConfig = PaymentGatewayConfig::where('business_id', $business->id)
            ->where('gateway_name', $validated['gateway_name'])
            ->first();

        $additionalConfig = array_merge(
            is_array($existingConfig?->additional_config) ? $existingConfig->additional_config : [],
            $validated['additional_config'] ?? [],
            [
                'commission_percent'   => round((float) ($validated['commission_percent'] ?? ($existingConfig?->additional_config['commission_percent'] ?? 0)), 2),
                'pass_fee_to_customer' => $request->has('commission_percent') ? $request->boolean('pass_fee_to_customer') : (bool) ($existingConfig?->additional_config['pass_fee_to_customer'] ?? false),
            ]
        );

        $secretToSave = !empty($validated['key_secret_or_salt'])
            ? $validated['key_secret_or_salt']
            : ($validated['bank_ifsc_code'] ?? $existingConfig?->key_secret_or_salt);

        $config = PaymentGatewayConfig::updateOrCreate(
            [
                'business_id'  => $business->id,
                'gateway_name' => $validated['gateway_name'],
            ],
            [
                'display_label'         => MultiPaymentGatewayService::SUPPORTED_GATEWAYS[$validated['gateway_name']] ?? strtoupper($validated['gateway_name']),
                'environment'           => $validated['environment'],
                'key_id_or_merchant_id' => $validated['key_id_or_merchant_id'] ?? ($validated['bank_account_number'] ?? null),
                'key_secret_or_salt'    => $secretToSave,
                'webhook_secret'        => $validated['webhook_secret'] ?? $existingConfig?->webhook_secret,
                'bank_account_name'     => $validated['bank_account_name'] ?? null,
                'bank_account_number'   => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code'        => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : null,
                'bank_branch'           => $validated['bank_branch'] ?? null,
                'additional_config'     => $additionalConfig,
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

        if (in_array($validated['gateway_name'], ['bhim_upi', 'upi_qr']) && !empty($validated['key_id_or_merchant_id'])) {
            $business->update(['upi_id' => trim($validated['key_id_or_merchant_id'])]);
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
        $user = $request->user();
        if ($user && $user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        $business = $user?->getOrResolveBusiness();

        if (!$business) {
            return redirect()->route('login')->with('error', 'Please log in with an authorized Business account.');
        }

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

        $onlineModes = ['payu', 'razorpay', 'phonepe', 'paytm', 'cashfree', 'instamojo', 'upi_qr', 'bhim_upi', 'bank_transfer'];
        $onlineBase = Payment::where('business_id', $business->id)->whereIn('payment_mode', $onlineModes);
        $onlineStats = [
            'collected'     => (clone $onlineBase)->where('status', 'Success')->sum('amount'),
            'success_count' => (clone $onlineBase)->where('status', 'Success')->count(),
            'pending_count' => (clone $onlineBase)->where('status', 'Pending')->count(),
            'failed_count'  => (clone $onlineBase)->where('status', 'Failed')->count(),
        ];
        $recentOnlinePayments = Payment::with(['party', 'invoice'])
            ->where('business_id', $business->id)
            ->whereIn('payment_mode', $onlineModes)
            ->latest('payment_date')->latest('id')
            ->limit(5)
            ->get();

        return view('business.dashboard', compact('business', 'stats', 'recentInvoices', 'onlineStats', 'recentOnlinePayments'));
    }

    // =========================================================================
    // PUBLIC CONTACT US PAGE
    // =========================================================================

    public function contactUsPage()
    {
        $superadmin = \App\Models\User::where('role', 'superadmin')->first();
        $contactInfo = [
            'company'  => $superadmin?->company_name ?: 'TaxKrit GST ERP (Mondique Solutions (OPC) Private Limited)',
            'email'    => $superadmin?->support_email ?: 'care@mondique.in',
            'phone'    => $superadmin?->support_phone ?: '+91 99999 99999',
            'whatsapp' => $superadmin?->support_whatsapp ?: ($superadmin?->support_phone ?: '+91 99999 99999'),
            'hours'    => $superadmin?->support_hours ?: 'Mon–Sat, 10:00 AM – 7:00 PM IST',
            'website'  => $superadmin?->support_website ?: 'https://mondique.in',
            'address'  => $superadmin?->address ?: 'New Delhi, India',
        ];

        return view('policies.contact', compact('contactInfo'));
    }

    public function submitContactUs(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:120',
            'email'   => 'required|email|max:150',
            'phone'   => 'nullable|string|max:30',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:3000',
        ]);

        $path = storage_path('app/contact_inquiries.json');
        $items = [];
        if (is_file($path)) {
            $decoded = json_decode((string) @file_get_contents($path), true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }

        array_unshift($items, [
            'id'         => uniqid('INQ-'),
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'] ?? '',
            'subject'    => $validated['subject'],
            'message'    => $validated['message'],
            'ip'         => $request->ip(),
            'created_at' => now()->toDateTimeString(),
        ]);

        if (!is_dir(storage_path('app'))) {
            @mkdir(storage_path('app'), 0755, true);
        }
        @file_put_contents($path, json_encode(array_slice($items, 0, 200), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Thank you for contacting us! Our support team will get back to you shortly.');
    }

    // =========================================================================
    // SUPPORT CENTER — Customer care, ticket submission & FAQ
    // =========================================================================

    public function supportPage(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        $tickets = SupportTicket::where('business_id', $business->id)->latest()->get();
        $superadmin = \App\Models\User::where('role', 'superadmin')->first();
        $supportContacts = [
            'email'    => $superadmin?->support_email ?: 'care@mondique.in',
            'phone'    => $superadmin?->support_phone ?: '+91 99999 99999',
            'whatsapp' => $superadmin?->support_whatsapp ?: ($superadmin?->support_phone ?: '+91 99999 99999'),
            'hours'    => $superadmin?->support_hours ?: 'Mon-Sat, 10:00 AM - 7:00 PM IST',
            'website'  => $superadmin?->support_website ?: 'https://mondique.in',
        ];
        return view('business.support', compact('business', 'tickets', 'supportContacts'));
    }

    public function submitSupportTicket(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'subject'     => 'required|string|max:200',
            'category'    => 'required|string|max:50',
            'priority'    => 'nullable|in:low,medium,high,urgent',
            'description' => 'required|string|max:3000',
        ]);

        $ticket = SupportTicket::create([
            'business_id' => $business->id,
            'user_id'     => $request->user()->id,
            'subject'     => $validated['subject'],
            'category'    => $validated['category'],
            'priority'    => $validated['priority'] ?? 'medium',
            'description' => $validated['description'],
            'status'      => 'open',
        ]);

        return back()->with('success', "Support ticket #{$ticket->ticket_number} created successfully! Our technical desk will assist you shortly.");
    }

    public function updateSupportTicket(Request $request, SupportTicket $ticket)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        if ($ticket->business_id !== $business->id) {
            abort(403, 'Unauthorized ticket access.');
        }

        $validated = $request->validate([
            'status'           => 'nullable|in:open,in_progress,resolved,closed',
            'priority'         => 'nullable|in:low,medium,high,urgent',
            'resolution_notes' => 'nullable|string|max:3000',
        ]);

        $ticket->update(array_filter($validated));

        return back()->with('success', "Ticket #{$ticket->ticket_number} updated successfully!");
    }

    /**
     * Store an uploaded file on the public disk and mirror it into public/storage
     * if the storage symlink is missing (common on cPanel / shared hosting).
     */
    protected function storePublicMedia(\Illuminate\Http\UploadedFile $file, string $folder): string
    {
        $path = $file->store($folder, 'public');

        $sourceFile = storage_path('app/public/' . $path);
        $publicTarget = public_path('storage/' . $path);

        if (file_exists($sourceFile) && !file_exists($publicTarget)) {
            $targetDir = dirname($publicTarget);
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            @copy($sourceFile, $publicTarget);
        }

        return $path;
    }
}
