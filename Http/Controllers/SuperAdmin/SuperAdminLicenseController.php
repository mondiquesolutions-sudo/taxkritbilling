<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessBranch;
use App\Models\CommunicationConfig;
use App\Models\License;
use App\Models\NotificationLog;
use App\Models\PaymentGatewayConfig;
use App\Models\ProductGroup;
use App\Models\SubscriptionPlan;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccountingAndReportService;
use App\Services\GstCalculationAndReportService;
use App\Services\MultiPaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class SuperAdminLicenseController extends Controller
{
    public function __construct(
        protected AccountingAndReportService $accountingService
    ) {}

    // =========================================================================
    // 0. ISOLATED SUPERADMIN AUTHENTICATION (`/superadmin/login`)
    // =========================================================================

    public function showLoginForm()
    {
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }
        return view('superadmin.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['email' => 'Invalid SuperAdmin credentials.'])->withInput();
        }

        if (!$user->isSuperAdmin()) {
            return back()->withErrors([
                'email' => 'Access Denied: Business, Staff, Client, and Vendor accounts cannot log in to the SuperAdmin Portal.',
            ])->withInput();
        }

        Auth::login($user);
        $user->update(['last_login_at' => now()]);

        return redirect()->route('superadmin.dashboard')
            ->with('success', 'Authenticated into the isolated SuperAdmin Control Portal.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('superadmin.login');
    }

    // =========================================================================
    // 1. UNIFIED SUPERADMIN CONTROL PORTAL (ONLY 6 PERMITTED MODULES):
    //    - License Management
    //    - Automatic License Key Generator
    //    - Subscription Plan Creation & Management
    //    - Payment Gateway Configuration (7 Indian Gateways + NEFT/RTGS/IMPS)
    //    - Mail Configuration (SMTP / Transactional Email Server)
    //    - Business User Profile & Statutory Identifiers (GSTIN, FSSAI, DUNS, IEC, PAN, CIN)
    // =========================================================================

    public function dashboard(Request $request)
    {
        $plans = SubscriptionPlan::orderBy('price_yearly')->get();
        $businesses = Business::with(['activeLicense.plan', 'licenses.plan', 'users', 'branches', 'paymentGateways'])
            ->latest()
            ->get();

        $licenses = License::with(['business', 'plan'])->latest()->get();
        $businessUsers = User::with(['business', 'defaultBranch'])
            ->where('role', '!=', 'superadmin')
            ->latest()
            ->get();

        $supportedGateways = MultiPaymentGatewayService::SUPPORTED_GATEWAYS;
        $globalGateways = PaymentGatewayConfig::whereNull('business_id')
            ->orWhere('business_id', $businesses->first()?->id)
            ->get()
            ->keyBy('gateway_name');

        $mailConfig = CommunicationConfig::first() ?? new CommunicationConfig([
            'mail_mailer'                => 'smtp',
            'mail_host'                  => 'smtp.gmail.com',
            'mail_port'                  => 587,
            'mail_username'              => 'care.mondique@gmail.com',
            'mail_encryption'            => 'tls',
            'mail_from_address'          => 'care.mondique@gmail.com',
            'mail_from_name'             => 'TaxKrit GST & License Desk',
            'mail_reply_to_address'      => 'care.mondique@gmail.com',
            'mail_cc_admin_address'      => 'care.mondique@gmail.com',
            'mail_enabled'               => true,
            'mail_send_on_license_issue' => true,
            'mail_send_on_invoice'        => true,
            'mail_footer_signature'      => "Warm Regards,\nTaxKrit Enterprise GST & License Desk\nSupport: care.mondique@gmail.com",
        ]);

        $emailLogs = NotificationLog::where('channel', 'email')->latest('id')->limit(20)->get();
        $states = GstCalculationAndReportService::GST_STATES;

        $stats = [
            'total_businesses' => $businesses->count(),
            'active_licenses'  => License::where('status', 'active')->where('expires_at', '>', now())->count(),
            'expired_licenses' => License::where('status', 'expired')->orWhere('expires_at', '<=', now())->count(),
            'total_users'      => $businessUsers->count(),
            'subscription_mrr' => (float) SubscriptionPlan::join('licenses', 'subscription_plans.id', '=', 'licenses.subscription_plan_id')
                ->where('licenses.status', 'active')
                ->sum('subscription_plans.price_monthly'),
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'             => 'success',
                'stats'              => $stats,
                'plans'              => $plans,
                'licenses'           => $licenses,
                'businesses'         => $businesses,
                'business_users'     => $businessUsers,
                'supported_gateways' => $supportedGateways,
                'global_gateways'    => $globalGateways,
                'mail_config'        => $mailConfig,
                'email_logs'         => $emailLogs,
            ]);
        }

        return view('superadmin.dashboard', compact(
            'plans',
            'businesses',
            'licenses',
            'businessUsers',
            'supportedGateways',
            'globalGateways',
            'mailConfig',
            'emailLogs',
            'states',
            'stats'
        ));
    }

    // =========================================================================
    // 2. AUTOMATIC LICENSE KEY GENERATOR (SINGLE & BATCH AUTO-GENERATOR)
    // =========================================================================

    public function previewAutoLicenseKey()
    {
        return response()->json([
            'status'      => 'success',
            'license_key' => License::generateUniqueLicenseKey(),
        ]);
    }

    public function autoGenerateLicenseForBusiness(Request $request)
    {
        $validated = $request->validate([
            'business_id'          => 'required|exists:businesses,id',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'duration_days'        => 'nullable|integer|min:1|max:3650',
            'max_users'            => 'nullable|integer|min:1|max:500',
            'max_android_devices'  => 'nullable|integer|min:1|max:100',
            'custom_prefix'        => 'nullable|string|max:6',
            'send_license_email'   => 'nullable|boolean',
        ]);

        $business = Business::findOrFail($validated['business_id']);
        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);

        $key = License::generateUniqueLicenseKey();
        if (!empty($validated['custom_prefix'])) {
            $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', $validated['custom_prefix']));
            $key = substr($prefix . '-' . substr($key, 5), 0, 24);
        }

        $duration = (int) ($validated['duration_days'] ?? $plan->duration_days);

        $license = License::create([
            'business_id'          => $business->id,
            'subscription_plan_id' => $plan->id,
            'license_key'          => $key,
            'status'               => 'active',
            'starts_at'            => now(),
            'expires_at'           => now()->addDays($duration),
            'max_users'            => (int) ($validated['max_users'] ?? $plan->max_users),
            'max_android_devices'  => (int) ($validated['max_android_devices'] ?? 5),
            'allowed_modules'      => ['invoicing', 'gst', 'accounting', 'inventory', 'gateways', 'android', 'parties'],
            'created_by'           => $request->user()?->id,
        ]);

        if (!empty($validated['send_license_email']) && !empty($business->email)) {
            $alertMsg = "Your TaxKrit Software License Key [{$license->license_key}] ({$plan->name}) is active until {$license->expires_at->format('d-M-Y')}.";
            $commCfg = CommunicationConfig::first();
            if (($commCfg?->mail_enabled ?? true) && ($commCfg?->mail_send_on_license_issue ?? true)) {
                $this->dispatchSuperAdminEmail(
                    $business->id,
                    $business->email,
                    "TaxKrit Software License Key Activated — [{$license->license_key}]",
                    "Dear {$business->business_name},\n\n{$alertMsg}\n\nPlan: {$plan->name}\nMax Users: {$license->max_users}\nMax Android Devices: {$license->max_android_devices}"
                );
            }
        }

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'license' => $license->load(['business', 'plan'])], 201)
            : back()->with('success', "Automatically Generated & Activated License Key [{$license->license_key}] for {$business->business_name}!");
    }

    // =========================================================================
    // 3. BUSINESS USER PROFILE & TENANT PROVISIONING (GSTIN, FSSAI, DUNS, IEC, PAN, CIN)
    // =========================================================================

    public function storeTenantAndLicense(Request $request)
    {
        $validated = $request->validate([
            'business_name'        => 'required|string|max:200',
            'trade_name'           => 'nullable|string|max:200',
            'email'                => 'required|email|unique:users,email',
            'phone'                => 'required|string|max:25',
            'admin_name'           => 'nullable|string|max:150',
            'admin_password'       => 'required|string|min:6',
            'gstin'                => 'nullable|string|max:20',
            'pan_number'           => 'nullable|string|max:15',
            'cin_number'           => 'nullable|string|max:30',
            'fssai_license'        => 'nullable|string|max:30',
            'duns_number'          => 'nullable|string|max:20',
            'iec_code'             => 'nullable|string|max:20',
            'state_code'           => 'required|string|max:5',
            'state_name'           => 'nullable|string|max:100',
            'city'                 => 'required|string|max:100',
            'pincode'              => 'required|string|max:15',
            'address_line1'        => 'required|string|max:255',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'duration_days'        => 'nullable|integer|min:7|max:3650',
            'max_android_devices'  => 'nullable|integer|min:1|max:100',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
            $stateName = $validated['state_name'] ?? (GstCalculationAndReportService::GST_STATES[$validated['state_code']] ?? 'Maharashtra');

            $business = Business::create([
                'business_name' => $validated['business_name'],
                'trade_name'    => $validated['trade_name'] ?? $validated['business_name'],
                'email'         => $validated['email'],
                'phone'         => $validated['phone'],
                'gstin'         => strtoupper($validated['gstin'] ?? ''),
                'pan_number'    => strtoupper($validated['pan_number'] ?? ''),
                'cin_number'    => strtoupper($validated['cin_number'] ?? ''),
                'fssai_license' => $validated['fssai_license'] ?? null,
                'duns_number'   => $validated['duns_number'] ?? null,
                'iec_code'      => strtoupper($validated['iec_code'] ?? ''),
                'address_line1' => $validated['address_line1'],
                'city'          => $validated['city'],
                'state_name'    => $stateName,
                'state_code'    => $validated['state_code'],
                'pincode'       => $validated['pincode'],
                'is_active'     => true,
            ]);

            $branch = null;
            if (!empty($business->gstin)) {
                $branch = BusinessBranch::create([
                    'business_id'    => $business->id,
                    'branch_name'    => $business->business_name . ' (Head Office)',
                    'branch_code'    => $business->state_code . '-HO',
                    'gstin'          => $business->gstin,
                    'state_name'     => $stateName,
                    'state_code'     => $business->state_code,
                    'address_line1'  => $business->address_line1,
                    'city'           => $business->city,
                    'pincode'        => $business->pincode,
                    'phone'          => $business->phone,
                    'email'          => $business->email,
                    'invoice_prefix' => 'INV-',
                    'fssai_license'  => $business->fssai_license,
                    'is_head_office' => true,
                    'is_active'      => true,
                ]);
            }

            $durationDays = (int) ($validated['duration_days'] ?? $plan->duration_days);
            $license = License::create([
                'business_id'          => $business->id,
                'subscription_plan_id' => $plan->id,
                'license_key'          => License::generateUniqueLicenseKey(),
                'status'               => 'active',
                'starts_at'            => now(),
                'expires_at'           => now()->addDays($durationDays),
                'max_users'            => $plan->max_users,
                'max_android_devices'  => (int) ($validated['max_android_devices'] ?? 5),
                'allowed_modules'      => ['invoicing', 'gst', 'accounting', 'inventory', 'gateways', 'android', 'parties'],
                'created_by'           => $request->user()?->id,
            ]);

            $adminUser = User::create([
                'business_id'       => $business->id,
                'default_branch_id' => $branch?->id,
                'name'              => $validated['admin_name'] ?? ($validated['business_name'] . ' Admin'),
                'email'             => $validated['email'],
                'phone'             => $validated['phone'],
                'password'          => Hash::make($validated['admin_password']),
                'role'              => 'business_admin',
                'permissions_json'  => ['all'],
                'is_active'         => true,
            ]);

            if ($branch) {
                $adminUser->branches()->sync([$branch->id => ['is_default' => true]]);
            }

            // Initialize standard GST units and default product groups for new tenant
            $defaultUnits = [
                ['PCS', 'Pieces', 'PCS'],
                ['BOX', 'Box', 'BOX'],
                ['KG',  'Kilograms', 'KGS'],
                ['GM',  'Grams', 'GMS'],
                ['LTR', 'Litres', 'LTR'],
                ['MTR', 'Metres', 'MTR'],
                ['BAG', 'Bags', 'BAG'],
                ['NOS', 'Numbers', 'NOS'],
            ];
            foreach ($defaultUnits as [$short, $name, $uqc]) {
                Unit::firstOrCreate(
                    ['business_id' => $business->id, 'short_name' => $short],
                    ['name' => $name, 'uqc_code' => $uqc]
                );
            }

            ProductGroup::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'General Goods'],
                ['code' => 'GRP-GEN', 'default_hsn_code' => null, 'default_gst_rate' => 18.00]
            );
            ProductGroup::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'Services'],
                ['code' => 'GRP-SRV', 'default_hsn_code' => null, 'default_gst_rate' => 18.00]
            );

            $this->accountingService->initializeBusinessChartOfAccounts($business->id);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status'   => 'success',
                    'message'  => 'Tenant Business User Profile & Software License Key generated.',
                    'business' => $business,
                    'license'  => $license,
                    'user'     => $adminUser,
                ], 201);
            }

            return back()->with('success', "Business Profile [{$business->business_name}] created & License Key [{$license->license_key}] automatically generated!");
        });
    }

    /**
     * Update Business User Profile & Statutory Identifiers (GSTIN, FSSAI, DUNS, IEC, PAN, CIN, Admin User Status/Password)
     */
    public function updateBusinessUserProfile(Request $request, Business $business)
    {
        $validated = $request->validate([
            'business_name'     => 'required|string|max:200',
            'trade_name'        => 'nullable|string|max:200',
            'email'             => 'required|email|max:150',
            'phone'             => 'required|string|max:25',
            'gstin'             => 'nullable|string|max:20',
            'pan_number'        => 'nullable|string|max:15',
            'cin_number'        => 'nullable|string|max:30',
            'fssai_license'     => 'nullable|string|max:30',
            'duns_number'       => 'nullable|string|max:20',
            'iec_code'          => 'nullable|string|max:20',
            'tan_number'        => 'nullable|string|max:15',
            'msme_udyam_number' => 'nullable|string|max:30',
            'bank_account_name'   => 'nullable|string|max:150',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_ifsc_code'      => 'nullable|string|max:20',
            'bank_branch'         => 'nullable|string|max:150',
            'bank_name'           => 'nullable|string|max:150',
            'state_code'        => 'required|string|max:5',
            'city'              => 'required|string|max:100',
            'pincode'           => 'required|string|max:15',
            'address_line1'     => 'required|string|max:255',
            'is_active'         => 'nullable|boolean',
            'reset_password'    => 'nullable|string|min:6',
        ]);

        $validated['state_name'] = GstCalculationAndReportService::GST_STATES[$validated['state_code']] ?? $business->state_name;
        $validated['is_active'] = $request->has('is_active') ? (bool) $validated['is_active'] : true;

        $business->update($validated);

        if (!empty($validated['reset_password'])) {
            User::where('business_id', $business->id)
                ->where('role', 'business_admin')
                ->update(['password' => Hash::make($validated['reset_password'])]);
        }

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'business' => $business->fresh()])
            : back()->with('success', "Business User Profile [{$business->business_name}] updated by SuperAdmin!");
    }

    // =========================================================================
    // 4. LICENSE LIFECYCLE MANAGEMENT (RENEW, SUSPEND, REVOKE, RESET ANDROID IDs)
    // =========================================================================

    public function updateLicenseStatus(Request $request, License $license)
    {
        $validated = $request->validate([
            'action'      => 'required|in:activate,suspend,revoke,extend,reset_android_devices,regenerate_key',
            'extend_days' => 'nullable|integer|min:1|max:3650',
        ]);

        match ($validated['action']) {
            'activate' => $license->update(['status' => 'active']),
            'suspend'  => $license->update(['status' => 'suspended']),
            'revoke'   => $license->update(['status' => 'revoked']),
            'extend'   => $license->update([
                'status'     => 'active',
                'expires_at' => ($license->expires_at->isFuture() ? $license->expires_at : now())
                    ->addDays((int) ($validated['extend_days'] ?? 365)),
            ]),
            'reset_android_devices' => $license->update(['activated_android_devices' => []]),
            'regenerate_key'        => $license->update(['license_key' => License::generateUniqueLicenseKey()]),
        };

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'license' => $license->fresh()])
            : back()->with('success', "License [{$license->license_key}] updated ({$validated['action']}).");
    }

    // =========================================================================
    // 5. SUBSCRIPTION PLAN CREATION & MANAGEMENT
    // =========================================================================

    public function storeSubscriptionPlan(Request $request)
    {
        $validated = $request->validate([
            'name'                   => 'required|string|max:100',
            'code'                   => 'required|string|max:50',
            'description'            => 'nullable|string',
            'price_monthly'          => 'required|numeric|min:0',
            'price_yearly'           => 'required|numeric|min:0',
            'duration_days'          => 'required|integer|min:1',
            'max_users'              => 'required|integer|min:1',
            'max_invoices_per_month' => 'required|integer|min:10',
            'max_products'           => 'required|integer|min:10',
            'web_access'             => 'nullable|boolean',
            'android_app_access'     => 'nullable|boolean',
            'multi_payment_gateway'  => 'nullable|boolean',
            'gst_reports_enabled'    => 'nullable|boolean',
        ]);

        $plan = SubscriptionPlan::updateOrCreate(
            ['code' => strtoupper($validated['code'])],
            array_merge($validated, [
                'code'                  => strtoupper($validated['code']),
                'web_access'            => (bool) ($validated['web_access'] ?? true),
                'android_app_access'    => (bool) ($validated['android_app_access'] ?? true),
                'multi_payment_gateway' => (bool) ($validated['multi_payment_gateway'] ?? true),
                'gst_reports_enabled'   => (bool) ($validated['gst_reports_enabled'] ?? true),
                'is_active'             => true,
            ])
        );

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'plan' => $plan], 201)
            : back()->with('success', "Subscription Plan [{$plan->name}] saved!");
    }

    // =========================================================================
    // 6. SUPERADMIN PAYMENT GATEWAY MANAGEMENT (7 INDIAN GATEWAYS - STRIPE REMOVED)
    // =========================================================================

    public function updatePaymentGateway(Request $request)
    {
        $validated = $request->validate([
            'business_id'           => 'nullable|exists:businesses,id',
            'gateway_name'          => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,upi_qr,bank_transfer',
            'environment'           => 'required|in:sandbox,production',
            'key_id_or_merchant_id' => 'nullable|string|max:255',
            'key_secret_or_salt'    => 'nullable|string|max:255',
            'webhook_secret'        => 'nullable|string|max:255',
            'bank_account_name'     => 'nullable|string|max:150',
            'bank_account_number'   => 'nullable|string|max:50',
            'bank_ifsc_code'        => 'nullable|string|max:20',
            'bank_branch'           => 'nullable|string|max:150',
            'is_enabled'            => 'nullable|boolean',
            'is_default'            => 'nullable|boolean',
        ]);

        $targetBusinessId = $validated['business_id'] ?? Business::first()?->id;

        $config = PaymentGatewayConfig::updateOrCreate(
            [
                'business_id'  => $targetBusinessId,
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
                'is_enabled'            => (bool) ($validated['is_enabled'] ?? false),
                'is_default'            => (bool) ($validated['is_default'] ?? false),
            ]
        );

        if ($validated['gateway_name'] === 'bank_transfer' && $targetBusinessId) {
            Business::where('id', $targetBusinessId)->update(array_filter([
                'bank_account_name'   => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code'      => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : null,
                'bank_branch'         => $validated['bank_branch'] ?? null,
            ]));
        }

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'gateway_config' => $config])
            : back()->with('success', "SuperAdmin Payment Gateway [" . strtoupper($validated['gateway_name']) . "] updated!");
    }

    // =========================================================================
    // 7. SUPERADMIN MAIL CONFIGURATION (SMTP / TRANSACTIONAL EMAIL SERVER)
    // =========================================================================

    public function updateMailConfiguration(Request $request)
    {
        $validated = $request->validate([
            'mail_mailer'                => 'required|in:smtp,ses,postmark,mailgun,sendmail,log',
            'mail_host'                  => 'required|string|max:191',
            'mail_port'                  => 'required|integer|min:1|max:65535',
            'mail_username'              => 'nullable|string|max:191',
            'mail_password'              => 'nullable|string|max:255',
            'mail_encryption'            => 'nullable|in:tls,ssl,none',
            'mail_from_address'          => 'required|email|max:150',
            'mail_from_name'             => 'required|string|max:150',
            'mail_reply_to_address'      => 'nullable|email|max:150',
            'mail_cc_admin_address'      => 'nullable|email|max:150',
            'mail_enabled'               => 'nullable|boolean',
            'mail_send_on_license_issue' => 'nullable|boolean',
            'mail_send_on_invoice'        => 'nullable|boolean',
            'mail_footer_signature'      => 'nullable|string|max:1000',
        ]);

        $targetBusinessId = Business::first()?->id;
        $existing = CommunicationConfig::where('business_id', $targetBusinessId)->first();

        $payload = array_merge($validated, [
            'mail_encryption'            => ($validated['mail_encryption'] ?? 'tls') === 'none' ? null : ($validated['mail_encryption'] ?? 'tls'),
            'mail_enabled'               => $request->has('mail_enabled') ? (bool) $validated['mail_enabled'] : false,
            'mail_send_on_license_issue' => $request->has('mail_send_on_license_issue') ? (bool) $validated['mail_send_on_license_issue'] : false,
            'mail_send_on_invoice'        => $request->has('mail_send_on_invoice') ? (bool) $validated['mail_send_on_invoice'] : false,
        ]);

        // Preserve existing SMTP password if left blank in UI
        if (empty($validated['mail_password']) && $existing?->mail_password) {
            $payload['mail_password'] = $existing->mail_password;
        }

        $config = CommunicationConfig::updateOrCreate(
            ['business_id' => $targetBusinessId],
            $payload
        );

        $this->applyRuntimeMailConfig($config);

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'mail_config' => $config])
            : back()->with('success', "SuperAdmin Mail Configuration ({$config->mail_host}:{$config->mail_port} / " . strtoupper($config->mail_mailer) . ") saved!");
    }

    public function sendTestEmail(Request $request)
    {
        $validated = $request->validate([
            'recipient_email' => 'required|email|max:150',
            'subject'         => 'required|string|max:200',
            'message'         => 'required|string|max:2000',
        ]);

        $businessId = Business::first()?->id;
        $log = $this->dispatchSuperAdminEmail(
            $businessId,
            $validated['recipient_email'],
            $validated['subject'],
            $validated['message']
        );

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'email_log' => $log])
            : back()->with('success', "SuperAdmin Test Email [{$validated['subject']}] dispatched to {$validated['recipient_email']} ({$log->status})!");
    }

    protected function applyRuntimeMailConfig(CommunicationConfig $config): void
    {
        Config::set('mail.default', $config->mail_mailer ?: 'smtp');
        Config::set('mail.mailers.smtp.host', $config->mail_host ?: 'smtp.gmail.com');
        Config::set('mail.mailers.smtp.port', (int) ($config->mail_port ?: 587));
        Config::set('mail.mailers.smtp.encryption', $config->mail_encryption ?: null);
        Config::set('mail.mailers.smtp.username', $config->mail_username);
        Config::set('mail.mailers.smtp.password', $config->mail_password);
        Config::set('mail.from.address', $config->mail_from_address ?: 'care.mondique@gmail.com');
        Config::set('mail.from.name', $config->mail_from_name ?: 'TaxKrit GST & License Desk');
    }

    protected function dispatchSuperAdminEmail(?int $businessId, string $recipientEmail, string $subject, string $body): NotificationLog
    {
        $config = CommunicationConfig::first();
        if ($config) {
            $this->applyRuntimeMailConfig($config);
        }

        $fullMessage = $body;
        if (!empty($config?->mail_footer_signature)) {
            $fullMessage .= "\n\n--\n" . $config->mail_footer_signature;
        }

        $status = 'simulated';
        $providerResponse = [
            'mailer'     => $config?->mail_mailer ?? 'smtp',
            'host'       => $config?->mail_host ?? 'smtp.gmail.com',
            'port'       => $config?->mail_port ?? 587,
            'encryption' => $config?->mail_encryption ?? 'tls',
            'from'       => $config?->mail_from_address ?? 'care.mondique@gmail.com',
            'subject'    => $subject,
        ];

        if (($config?->mail_enabled ?? true) && !empty($config?->mail_host) && !empty($config?->mail_username) && !empty($config?->mail_password)) {
            try {
                Mail::raw($fullMessage, function ($mail) use ($recipientEmail, $subject, $config) {
                    $mail->to($recipientEmail)->subject($subject);
                    if (!empty($config->mail_reply_to_address)) {
                        $mail->replyTo($config->mail_reply_to_address);
                    }
                    if (!empty($config->mail_cc_admin_address)) {
                        $mail->cc($config->mail_cc_admin_address);
                    }
                });
                $status = 'sent';
            } catch (\Throwable $e) {
                $providerResponse['smtp_note'] = $e->getMessage();
                $status = 'simulated';
            }
        }

        return NotificationLog::create([
            'business_id'       => $businessId,
            'channel'           => 'email',
            'recipient'         => $recipientEmail,
            'template_or_event' => $subject,
            'message_payload'   => json_encode(['subject' => $subject, 'body' => $fullMessage]),
            'provider_response' => $providerResponse,
            'status'            => $status,
        ]);
    }
}
