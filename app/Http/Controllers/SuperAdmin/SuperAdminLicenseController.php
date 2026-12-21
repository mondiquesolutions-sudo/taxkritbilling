<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessBranch;
use App\Models\CommunicationConfig;
use App\Models\License;
use App\Models\NotificationLog;
use App\Models\Payment;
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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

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

        self::ensureCommunicationTables();

        try {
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
                'mail_send_on_invoice'       => true,
                'mail_footer_signature'      => "Warm Regards,\nTaxKrit Enterprise GST & License Desk\nSupport: care.mondique@gmail.com",
            ]);
        } catch (\Throwable $e) {
            $mailConfig = new CommunicationConfig([
                'mail_mailer' => 'smtp',
                'mail_host'   => 'smtp.gmail.com',
                'mail_port'   => 587,
            ]);
        }

        try {
            $emailLogs = NotificationLog::where('channel', 'email')->latest('id')->limit(20)->get();
        } catch (\Throwable $e) {
            $emailLogs = collect();
        }
        $states = GstCalculationAndReportService::GST_STATES;

        $pendingPayments = Payment::with(['business', 'business.licenses.plan', 'business.users'])
            ->whereIn('status', ['pending_verification', 'pending'])
            ->latest()
            ->get();

        $heldLicenses = License::with(['business', 'plan'])
            ->where('status', 'pending_approval')
            ->latest()
            ->get();

        $pendingVerificationCount = $pendingPayments->count();

        $stats = [
            'total_businesses'       => $businesses->count(),
            'active_licenses'        => License::where('status', 'active')->where('expires_at', '>', now())->count(),
            'expired_licenses'       => License::where('status', 'expired')->orWhere('expires_at', '<=', now())->count(),
            'total_users'            => $businessUsers->count(),
            'pending_verifications'  => $pendingVerificationCount,
            'subscription_mrr'       => (float) SubscriptionPlan::join('licenses', 'subscription_plans.id', '=', 'licenses.subscription_plan_id')
                ->where('licenses.status', 'active')
                ->sum('subscription_plans.price_monthly'),
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'                     => 'success',
                'stats'                      => $stats,
                'plans'                      => $plans,
                'licenses'                   => $licenses,
                'pending_payments'           => $pendingPayments,
                'held_licenses'              => $heldLicenses,
                'pending_verification_count' => $pendingVerificationCount,
                'businesses'                 => $businesses,
                'business_users'             => $businessUsers,
                'supported_gateways'         => $supportedGateways,
                'global_gateways'            => $globalGateways,
                'mail_config'                => $mailConfig,
                'email_logs'                 => $emailLogs,
            ]);
        }

        $legalPolicies = self::getLegalPolicies();

        return view('superadmin.dashboard', compact(
            'plans',
            'businesses',
            'licenses',
            'pendingPayments',
            'heldLicenses',
            'pendingVerificationCount',
            'businessUsers',
            'supportedGateways',
            'globalGateways',
            'mailConfig',
            'emailLogs',
            'states',
            'stats',
            'legalPolicies'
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

    public function fetchBusinessPayment(Request $request, Business $business)
    {
        $payment = Payment::where('business_id', $business->id)
            ->whereIn('status', ['paid', 'Success', 'pending_verification', 'pending'])
            ->latest()
            ->first();

        if ($payment) {
            $isPaid = in_array(strtolower($payment->status), ['paid', 'success'], true);
            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'payment' => [
                    'id'             => $payment->id,
                    'amount'         => (float) $payment->amount,
                    'payment_mode'   => strtoupper(str_replace('_', ' ', $payment->payment_mode)),
                    'transaction_id' => $payment->gateway_transaction_id ?: $payment->gateway_order_id,
                    'order_id'       => $payment->gateway_order_id,
                    'date'           => $payment->payment_date?->format('d-M-Y H:i') ?? $payment->created_at->format('d-M-Y H:i'),
                    'status'         => $isPaid ? 'PAID' : 'PENDING VERIFICATION',
                    'is_pending'     => !$isPaid,
                ],
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'found'   => false,
            'message' => 'No payment found on record for this business profile.',
        ]);
    }

    public function autoGenerateLicenseForBusiness(Request $request)
    {
        $validated = $request->validate([
            'business_id'             => 'required|exists:businesses,id',
            'subscription_plan_id'    => 'required|exists:subscription_plans,id',
            'duration_days'           => 'nullable|integer|min:1|max:3650',
            'max_users'               => 'nullable|integer|min:1|max:500',
            'max_android_devices'     => 'nullable|integer|min:1|max:100',
            'custom_prefix'           => 'nullable|string|max:6',
            'send_license_email'      => 'nullable|boolean',
            'gateway_transaction_id'  => 'nullable|string|max:100',
            'payment_gateway'         => 'nullable|string|max:50',
        ]);

        $business = Business::findOrFail($validated['business_id']);
        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);

        // REQUIREMENT: License will only generate after fetching/verifying payment
        $payment = Payment::where('business_id', $business->id)
            ->whereIn('status', ['paid', 'Success', 'pending_verification'])
            ->latest()
            ->first();

        if ($payment && in_array($payment->status, ['pending_verification', 'pending'], true)) {
            $payment->update(['status' => 'paid']);
        }

        if (!$payment && !empty($validated['gateway_transaction_id'])) {
            $payment = Payment::create([
                'business_id'            => $business->id,
                'party_id'               => null,
                'payment_number'         => 'PAY-SUB-' . strtoupper(Str::random(8)),
                'payment_type'           => 'subscription',
                'payment_date'           => now(),
                'amount'                 => $plan->price_yearly,
                'payment_mode'           => $validated['payment_gateway'] ?? 'online_gateway',
                'gateway_transaction_id' => $validated['gateway_transaction_id'],
                'status'                 => 'paid',
                'reference_notes'        => 'Payment verified & fetched via Gateway by SuperAdmin',
                'created_by'             => $request->user()?->id,
            ]);
        }

        if (!$payment) {
            $errorMsg = "Cannot generate license for {$business->business_name}: No successful payment found! Please fetch or verify the payment before generating a license.";
            return ($request->expectsJson() || $request->is('api/*'))
                ? response()->json(['status' => 'error', 'message' => $errorMsg], 422)
                : back()->withErrors(['payment' => $errorMsg])->withInput();
        }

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
            'notes'                => "Activated after verified payment Ref: {$payment->gateway_transaction_id}",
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
                    "Dear {$business->business_name},\n\n{$alertMsg}\n\nPlan: {$plan->name}\nMax Users: {$license->max_users}\nMax Android Devices: {$license->max_android_devices}\nVerified Payment Ref: {$payment->gateway_transaction_id}"
                );
            }
        }

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'license' => $license->load(['business', 'plan'])], 201)
            : back()->with('success', "Payment Verified! Automatically Generated & Activated License Key [{$license->license_key}] for {$business->business_name}!");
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
            'activate' => (function() use ($license) {
                $license->update(['status' => 'active']);
                \App\Models\Payment::where('business_id', $license->business_id)
                    ->whereIn('status', ['pending_verification', 'pending'])
                    ->update(['status' => 'paid']);
            })(),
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
    // 4B. PAYMENT APPROVAL & VERIFICATION DESK (OFFLINE UPI / NEFT HOLD QUEUE)
    // =========================================================================

    public function approvePayment(Payment $payment)
    {
        $payment->update([
            'status'          => 'paid',
            'reference_notes' => trim(($payment->reference_notes ?? '') . ' [APPROVED BY SUPERADMIN on ' . now()->format('d-M-Y H:i') . ']'),
        ]);

        $business = $payment->business;
        if ($business) {
            // Find or activate pending/suspended licenses
            $licenses = License::where('business_id', $business->id)
                ->whereIn('status', ['pending_approval', 'suspended'])
                ->get();

            if ($licenses->isEmpty()) {
                $activeLic = License::where('business_id', $business->id)->latest()->first();
                if ($activeLic) {
                    $activeLic->update(['status' => 'active']);
                } else {
                    $plan = SubscriptionPlan::first();
                    License::create([
                        'business_id'          => $business->id,
                        'subscription_plan_id' => $plan?->id,
                        'license_key'          => License::generateUniqueLicenseKey(),
                        'status'               => 'active',
                        'starts_at'            => now(),
                        'expires_at'           => now()->addDays(365),
                        'max_users'            => $plan?->max_users ?: 10,
                        'max_android_devices'  => 5,
                        'allowed_modules'      => ['sales', 'purchases', 'inventory', 'gst', 'accounting', 'banking'],
                        'notes'                => "Approved by SuperAdmin (UTR: {$payment->gateway_transaction_id})",
                    ]);
                }
            } else {
                foreach ($licenses as $lic) {
                    $lic->update([
                        'status'     => 'active',
                        'starts_at'  => now(),
                        'expires_at' => now()->addDays(365),
                        'notes'      => trim(($lic->notes ?? '') . " [Approved via UTR: {$payment->gateway_transaction_id}]"),
                    ]);
                }
            }

            // Auto-generate official GST Tax Invoice for this subscription
            try {
                $subInvoiceService = app(\App\Services\SubscriptionInvoiceService::class);
                $subInvoiceService->generateForPayment($payment);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Subscription invoice auto-generation failed: " . $e->getMessage());
            }
        }

        return back()->with('success', "Payment of ₹" . number_format($payment->amount, 2) . " (UTR: {$payment->gateway_transaction_id}) verified, License activated & GST Subscription Tax Invoice generated for {$business?->business_name}!");
    }

    public function rejectPayment(Payment $payment)
    {
        $payment->update([
            'status'          => 'failed',
            'reference_notes' => trim(($payment->reference_notes ?? '') . ' [REJECTED BY SUPERADMIN on ' . now()->format('d-M-Y H:i') . ']'),
        ]);

        if ($payment->business_id) {
            License::where('business_id', $payment->business_id)
                ->where('status', 'pending_approval')
                ->update(['status' => 'revoked']);
        }

        return back()->with('warning', "Payment reference {$payment->gateway_transaction_id} rejected and associated pending license revoked.");
    }

    public function deleteBusiness(Request $request, $business)
    {
        $biz = $business instanceof Business ? $business : Business::find($business);

        if (!$biz) {
            return redirect()->route('superadmin.dashboard')
                ->with('info', "Business profile #{$business} does not exist or has already been deleted.");
        }

        // Protect Platform Master Business Account
        if ((int)$biz->id === 1 || ($biz->id === Auth::user()?->business_id && Auth::user()?->isSuperAdmin())) {
            return redirect()->route('superadmin.dashboard')
                ->with('warning', "Cannot delete Platform Master Account [{$biz->business_name}] (#{$biz->id}). This business profile holds the SuperAdmin core system configuration.");
        }

        $businessId = $biz->id;
        $businessName = $biz->business_name;

        try {
            // Disable MySQL foreign key checks so cascading deletions never trigger constraint violations
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            } catch (\Throwable $e) {}

            // 1. Invoices & Invoice Items
            try {
                if (Schema::hasTable('invoice_items')) {
                    DB::statement("DELETE FROM `invoice_items` WHERE `invoice_id` IN (SELECT `id` FROM `invoices` WHERE `business_id` = ?)", [$businessId]);
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('invoices')) {
                    DB::table('invoices')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 2. Payments & Licenses
            try {
                if (Schema::hasTable('payments')) {
                    DB::table('payments')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('licenses')) {
                    DB::table('licenses')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 3. Products, Stock Movements, Unit Conversions, Groups & Units
            try {
                if (Schema::hasTable('stock_movements')) {
                    DB::table('stock_movements')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('product_unit_conversions')) {
                    DB::statement("DELETE FROM `product_unit_conversions` WHERE `product_id` IN (SELECT `id` FROM `products` WHERE `business_id` = ?)", [$businessId]);
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('products')) {
                    DB::table('products')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('product_groups')) {
                    DB::table('product_groups')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('units')) {
                    DB::table('units')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 4. Accounting, Journals & GST Return Filings
            try {
                if (Schema::hasTable('journal_entry_lines')) {
                    DB::statement("DELETE FROM `journal_entry_lines` WHERE `journal_entry_id` IN (SELECT `id` FROM `journal_entries` WHERE `business_id` = ?)", [$businessId]);
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('journal_entries')) {
                    DB::table('journal_entries')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('accounts')) {
                    DB::table('accounts')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('gst_return_filings')) {
                    DB::table('gst_return_filings')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 5. Parties, Multi-Bank Accounts & Gateway Configs
            try {
                if (Schema::hasTable('parties')) {
                    DB::table('parties')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('business_bank_accounts')) {
                    DB::table('business_bank_accounts')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('payment_gateway_configs')) {
                    DB::table('payment_gateway_configs')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 6. Support Tickets & Helpdesk
            try {
                if (Schema::hasTable('support_tickets')) {
                    DB::table('support_tickets')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 7. Users, Branches & Tokens
            try {
                if (Schema::hasTable('personal_access_tokens')) {
                    DB::statement("DELETE FROM `personal_access_tokens` WHERE `tokenable_type` LIKE '%User%' AND `tokenable_id` IN (SELECT `id` FROM `users` WHERE `business_id` = ?)", [$businessId]);
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('branch_user')) {
                    DB::statement("DELETE FROM `branch_user` WHERE `business_branch_id` IN (SELECT `id` FROM `business_branches` WHERE `business_id` = ?)", [$businessId]);
                    DB::statement("DELETE FROM `branch_user` WHERE `user_id` IN (SELECT `id` FROM `users` WHERE `business_id` = ?)", [$businessId]);
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('users')) {
                    // Safe guard: detach superadmin users instead of deleting
                    DB::table('users')->where('business_id', $businessId)->where('role', 'superadmin')->update(['business_id' => 1, 'default_branch_id' => null]);
                    // Delete all tenant staff users
                    DB::table('users')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('business_branches')) {
                    DB::table('business_branches')->where('business_id', $businessId)->delete();
                }
            } catch (\Throwable $e) {}

            // 8. Delete the Business Profile Record
            DB::table('businesses')->where('id', $businessId)->delete();

            // Re-enable foreign key checks
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Throwable $e) {}

            return redirect()->route('superadmin.dashboard')
                ->with('success', "Business profile [{$businessName}] (#{$businessId}) and all associated accounts and data deleted successfully.");

        } catch (\Throwable $e) {
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Throwable $ignored) {}

            Log::error("Failed to delete business #{$businessId}: " . $e->getMessage() . "\n" . $e->getTraceAsString());

            return redirect()->route('superadmin.dashboard')
                ->with('error', "Could not delete business [{$businessName}]: " . $e->getMessage());
        }
    }

    /**
     * Purge Demo / Test Accounts (Strictly id > 1)
     */
    public function purgeDemoAccounts(Request $request)
    {
        $bizQuery = Business::where('id', '>', 1);

        if ($request->filled('business_id')) {
            $bizQuery->where('id', (int) $request->input('business_id'));
        } else {
            $bizQuery->where(function ($q) {
                $q->where('business_name', 'LIKE', '%demo%')
                  ->orWhere('business_name', 'LIKE', '%test%')
                  ->orWhere('business_name', 'LIKE', '%sample%')
                  ->orWhere('email', 'LIKE', '%demo%')
                  ->orWhere('email', 'LIKE', '%test%');
            });
        }

        $targets = $bizQuery->get();
        if ($targets->isEmpty()) {
            return redirect()->route('superadmin.dashboard')
                ->with('info', "No demo or test business accounts found to purge.");
        }

        $purgedCount = 0;
        foreach ($targets as $biz) {
            if ((int)$biz->id === 1) continue;
            $this->cascadeDeleteSingleBusiness($biz->id);
            $purgedCount++;
        }

        return redirect()->route('superadmin.dashboard')
            ->with('success', "Safe purge completed: {$purgedCount} demo/test business account(s) and all child records deleted cleanly.");
    }

    /**
     * Reusable clean cascading delete for any single business
     */
    protected function cascadeDeleteSingleBusiness(int $businessId): void
    {
        try { DB::statement('SET FOREIGN_KEY_CHECKS=0;'); } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('invoice_items')) {
                DB::statement("DELETE FROM `invoice_items` WHERE `invoice_id` IN (SELECT `id` FROM `invoices` WHERE `business_id` = ?)", [$businessId]);
            }
        } catch (\Throwable $e) {}

        try { if (Schema::hasTable('invoices')) DB::table('invoices')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('payments')) DB::table('payments')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('licenses')) DB::table('licenses')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('stock_movements')) DB::table('stock_movements')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try {
            if (Schema::hasTable('product_unit_conversions')) {
                DB::statement("DELETE FROM `product_unit_conversions` WHERE `product_id` IN (SELECT `id` FROM `products` WHERE `business_id` = ?)", [$businessId]);
            }
        } catch (\Throwable $e) {}
        try { if (Schema::hasTable('products')) DB::table('products')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('product_groups')) DB::table('product_groups')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('units')) DB::table('units')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try {
            if (Schema::hasTable('journal_entry_lines')) {
                DB::statement("DELETE FROM `journal_entry_lines` WHERE `journal_entry_id` IN (SELECT `id` FROM `journal_entries` WHERE `business_id` = ?)", [$businessId]);
            }
        } catch (\Throwable $e) {}
        try { if (Schema::hasTable('journal_entries')) DB::table('journal_entries')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('accounts')) DB::table('accounts')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('gst_return_filings')) DB::table('gst_return_filings')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('parties')) DB::table('parties')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('business_bank_accounts')) DB::table('business_bank_accounts')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('support_tickets')) DB::table('support_tickets')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try {
            if (Schema::hasTable('personal_access_tokens')) {
                DB::statement("DELETE FROM `personal_access_tokens` WHERE `tokenable_type` LIKE '%User%' AND `tokenable_id` IN (SELECT `id` FROM `users` WHERE `business_id` = ?)", [$businessId]);
            }
        } catch (\Throwable $e) {}
        try {
            if (Schema::hasTable('branch_user')) {
                DB::statement("DELETE FROM `branch_user` WHERE `business_branch_id` IN (SELECT `id` FROM `business_branches` WHERE `business_id` = ?)", [$businessId]);
                DB::statement("DELETE FROM `branch_user` WHERE `user_id` IN (SELECT `id` FROM `users` WHERE `business_id` = ?)", [$businessId]);
            }
        } catch (\Throwable $e) {}
        try { if (Schema::hasTable('business_branches')) DB::table('business_branches')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { if (Schema::hasTable('users')) DB::table('users')->where('business_id', $businessId)->delete(); } catch (\Throwable $e) {}
        try { DB::table('businesses')->where('id', $businessId)->delete(); } catch (\Throwable $e) {}

        try { DB::statement('SET FOREIGN_KEY_CHECKS=1;'); } catch (\Throwable $e) {}
    }

    /**
     * Download or Stream Statutory GST Tax Invoice for Subscription
     */
    public function downloadSubscriptionInvoice(Payment $payment)
    {
        $subInvoiceService = app(\App\Services\SubscriptionInvoiceService::class);
        $invoice = $subInvoiceService->generateForPayment($payment);

        $business = Business::find(1) ?? Business::first();
        $invoiceSettings = $business->resolved_invoice_settings;
        $primaryColor    = $invoiceSettings['primary_color'] ?? '#1e3a8a';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.pdf', compact('invoice', 'business', 'invoiceSettings', 'primaryColor'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true);

        return $pdf->download("TaxKrit-Subscription-Invoice-{$invoice->document_number}.pdf");
    }

    /**
     * Trigger AI Reminder Agent (15 Days, 7 Days, Due Today & GST Return Deadlines)
     */
    public function triggerAiReminders(Request $request)
    {
        try {
            $reminderService = app(\App\Services\AiReminderAgentService::class);
            $businessId = $request->input('business_id') ? (int) $request->input('business_id') : null;
            $stats = $reminderService->runAllReminders($businessId);

            return back()->with('success', "AI Reminder Agent ran successfully: {$stats['due_in_7_days']} due in 7 days, {$stats['due_today']} due today, {$stats['overdue_15_days']} 15-day overdue, and {$stats['gst_alerts']} GST filing alerts processed via WhatsApp & Email.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("triggerAiReminders failed: " . $e->getMessage());
            return back()->with('warning', "AI Reminder Agent completed with notice: " . $e->getMessage());
        }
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
            'price_3_months'         => 'nullable|numeric|min:0',
            'price_6_months'         => 'nullable|numeric|min:0',
            'price_yearly'           => 'required|numeric|min:0',
            'duration_days'          => 'required|integer|min:1',
            'max_users'              => 'required|integer|min:1',
            'max_invoices_per_month' => 'required|integer|min:10',
            'max_products'           => 'required|integer|min:10',
            'web_access'             => 'nullable|boolean',
            'android_app_access'     => 'nullable|boolean',
            'multi_payment_gateway'  => 'nullable|boolean',
            'gst_reports_enabled'    => 'nullable|boolean',
            'features_json'          => 'nullable|array',
            'features_json.*'        => 'string|max:60',
        ]);

        $priceMonthly = (float) $validated['price_monthly'];
        $price3Mo = !empty($validated['price_3_months']) ? (float)$validated['price_3_months'] : round($priceMonthly * 3 * 0.95, 2);
        $price6Mo = !empty($validated['price_6_months']) ? (float)$validated['price_6_months'] : round($priceMonthly * 6 * 0.90, 2);
        $features = $request->has('features_submitted')
            ? array_values($request->input('features_json', []))
            : ($validated['features_json'] ?? array_keys(SubscriptionPlan::AVAILABLE_FEATURES));

        $plan = SubscriptionPlan::updateOrCreate(
            ['code' => strtoupper($validated['code'])],
            array_merge($validated, [
                'code'                  => strtoupper($validated['code']),
                'price_3_months'        => $price3Mo,
                'price_6_months'        => $price6Mo,
                'web_access'            => (bool) ($validated['web_access'] ?? true),
                'android_app_access'    => (bool) ($validated['android_app_access'] ?? true),
                'multi_payment_gateway' => (bool) ($validated['multi_payment_gateway'] ?? true),
                'gst_reports_enabled'   => (bool) ($validated['gst_reports_enabled'] ?? true),
                'features_json'         => $features,
                'is_active'             => true,
            ])
        );

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'plan' => $plan], 201)
            : back()->with('success', "Subscription Plan [{$plan->name}] saved successfully!");
    }

    public function updateSubscriptionPlan(Request $request, SubscriptionPlan $plan)
    {
        if ($request->has('is_active')) {
            $request->merge(['is_active' => filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)]);
        }

        $validated = $request->validate([
            'name'                   => 'required|string|max:100',
            'code'                   => 'required|string|max:50|unique:subscription_plans,code,' . $plan->id,
            'description'            => 'nullable|string',
            'price_monthly'          => 'required|numeric|min:0',
            'price_3_months'         => 'nullable|numeric|min:0',
            'price_6_months'         => 'nullable|numeric|min:0',
            'price_yearly'           => 'required|numeric|min:0',
            'duration_days'          => 'required|integer|min:1',
            'max_users'              => 'required|integer|min:1',
            'max_invoices_per_month' => 'required|integer|min:10',
            'max_products'           => 'required|integer|min:10',
            'web_access'             => 'nullable|boolean',
            'android_app_access'     => 'nullable|boolean',
            'multi_payment_gateway'  => 'nullable|boolean',
            'gst_reports_enabled'    => 'nullable|boolean',
            'is_active'              => 'nullable|boolean',
            'features_json'          => 'nullable|array',
            'features_json.*'        => 'string|max:60',
        ]);

        $priceMonthly = (float) $validated['price_monthly'];
        $price3Mo = !empty($validated['price_3_months']) ? (float)$validated['price_3_months'] : round($priceMonthly * 3 * 0.95, 2);
        $price6Mo = !empty($validated['price_6_months']) ? (float)$validated['price_6_months'] : round($priceMonthly * 6 * 0.90, 2);
        $features = $request->has('features_submitted')
            ? array_values($request->input('features_json', []))
            : ($validated['features_json'] ?? $plan->features_json ?? array_keys(SubscriptionPlan::AVAILABLE_FEATURES));

        $plan->update(array_merge($validated, [
            'code'                  => strtoupper($validated['code']),
            'price_3_months'        => $price3Mo,
            'price_6_months'        => $price6Mo,
            'web_access'            => (bool) ($validated['web_access'] ?? true),
            'android_app_access'    => (bool) ($validated['android_app_access'] ?? true),
            'multi_payment_gateway' => (bool) ($validated['multi_payment_gateway'] ?? true),
            'gst_reports_enabled'   => (bool) ($validated['gst_reports_enabled'] ?? true),
            'features_json'         => $features,
            'is_active'             => (bool) ($validated['is_active'] ?? true),
        ]));

        // Sync updated features to active licenses on this plan
        License::where('subscription_plan_id', $plan->id)->update(['allowed_modules' => $features]);

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'plan' => $plan])
            : back()->with('success', "Subscription Plan [{$plan->name}] updated successfully!");
    }

    public function deleteSubscriptionPlan(SubscriptionPlan $plan)
    {
        $activeLicensesCount = License::where('subscription_plan_id', $plan->id)
            ->whereIn('status', ['active', 'trial', 'pending_approval'])
            ->count();

        if ($activeLicensesCount > 0) {
            $plan->update(['is_active' => false]);
            return back()->with('warning', "Plan [{$plan->name}] has {$activeLicensesCount} tenant licenses associated with it, so it cannot be permanently removed. It has been deactivated instead.");
        }

        $planName = $plan->name;
        $plan->delete();

        return back()->with('success', "Subscription Plan [{$planName}] deleted successfully.");
    }

    // =========================================================================
    // 6. SUPERADMIN PAYMENT GATEWAY MANAGEMENT (7 INDIAN GATEWAYS - STRIPE REMOVED)
    // =========================================================================

    public function updatePaymentGateway(Request $request)
    {
        $validated = $request->validate([
            'business_id'           => 'nullable|exists:businesses,id',
            'gateway_name'          => 'required|in:razorpay,phonepe,paytm,cashfree,instamojo,upi_qr,bhim_upi,bank_transfer',
            'environment'           => 'required|in:sandbox,production',
            'key_id_or_merchant_id' => 'nullable|string|max:255',
            'key_secret_or_salt'    => 'nullable|string|max:255',
            'webhook_secret'        => 'nullable|string|max:255',
            'bank_name'             => 'nullable|string|max:150',
            'bank_account_name'     => 'nullable|string|max:150',
            'bank_account_number'   => 'nullable|string|max:50',
            'bank_ifsc_code'        => 'nullable|string|max:20',
            'bank_branch'           => 'nullable|string|max:150',
            'is_enabled'            => 'nullable|boolean',
            'is_default'            => 'nullable|boolean',
        ]);

        $targetBusinessId = $validated['business_id'] ?? Business::first()?->id;

        // Preserve existing secret key/salt if left blank on form submission
        $existing = PaymentGatewayConfig::where('business_id', $targetBusinessId)
            ->where('gateway_name', $validated['gateway_name'])
            ->first();

        $secretToSave = !empty($validated['key_secret_or_salt'])
            ? $validated['key_secret_or_salt']
            : ($existing?->key_secret_or_salt ?? ($validated['bank_ifsc_code'] ?? null));

        $extraConfig = $existing?->additional_config ?? [];
        if (!empty($validated['bank_name'])) {
            $extraConfig['bank_name'] = $validated['bank_name'];
        }

        $config = PaymentGatewayConfig::updateOrCreate(
            [
                'business_id'  => $targetBusinessId,
                'gateway_name' => $validated['gateway_name'],
            ],
            [
                'display_label'         => MultiPaymentGatewayService::SUPPORTED_GATEWAYS[$validated['gateway_name']] ?? strtoupper($validated['gateway_name']),
                'environment'           => $validated['environment'],
                'key_id_or_merchant_id' => $validated['key_id_or_merchant_id'] ?? ($validated['bank_account_number'] ?? null),
                'key_secret_or_salt'    => $secretToSave,
                'webhook_secret'        => $validated['webhook_secret'] ?? ($existing?->webhook_secret ?? null),
                'bank_account_name'     => $validated['bank_account_name'] ?? null,
                'bank_account_number'   => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code'        => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : null,
                'bank_branch'           => $validated['bank_branch'] ?? null,
                'additional_config'     => !empty($extraConfig) ? $extraConfig : null,
                'is_enabled'            => (bool) ($validated['is_enabled'] ?? false),
                'is_default'            => (bool) ($validated['is_default'] ?? false),
            ]
        );

        if ($validated['gateway_name'] === 'bank_transfer' && $targetBusinessId) {
            Business::where('id', $targetBusinessId)->update(array_filter([
                'bank_name'           => $validated['bank_name'] ?? null,
                'bank_account_name'   => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc_code'      => !empty($validated['bank_ifsc_code']) ? strtoupper($validated['bank_ifsc_code']) : null,
                'bank_branch'         => $validated['bank_branch'] ?? null,
            ]));
        }

        if (in_array($validated['gateway_name'], ['bhim_upi', 'upi_qr']) && $targetBusinessId && !empty($validated['key_id_or_merchant_id'])) {
            Business::where('id', $targetBusinessId)->update([
                'upi_id' => trim($validated['key_id_or_merchant_id']),
            ]);
        }

        return ($request->expectsJson() || $request->is('api/*'))
            ? response()->json(['status' => 'success', 'gateway_config' => $config])
            : redirect()->route('superadmin.dashboard', ['tab' => 'payment_gateways'])
                ->with('active_tab', 'payment_gateways')
                ->with('success', "SuperAdmin Payment Gateway [" . strtoupper($validated['gateway_name']) . "] updated successfully!");
    }

    // =========================================================================
    // 7. SUPERADMIN MAIL CONFIGURATION (SMTP / TRANSACTIONAL EMAIL SERVER)
    // =========================================================================

    public function updateMailConfiguration(Request $request)
    {
        $validated = $request->validate([
            'mail_mailer'                => 'nullable|in:smtp,ses,postmark,mailgun,sendmail,log',
            'mail_host'                  => 'nullable|string|max:191',
            'mail_port'                  => 'nullable|integer|min:1|max:65535',
            'mail_username'              => 'nullable|string|max:191',
            'mail_password'              => 'nullable|string|max:255',
            'mail_encryption'            => 'nullable|in:tls,ssl,none',
            'mail_from_address'          => 'nullable|email|max:150',
            'mail_from_name'             => 'nullable|string|max:150',
            'mail_reply_to_address'      => 'nullable|email|max:150',
            'mail_cc_admin_address'      => 'nullable|email|max:150',
            'mail_enabled'               => 'nullable|boolean',
            'mail_send_on_license_issue' => 'nullable|boolean',
            'mail_send_on_invoice'       => 'nullable|boolean',
            'mail_footer_signature'      => 'nullable|string|max:1000',

            // Gupshup WhatsApp Integration
            'gupshup_api_key'            => 'nullable|string|max:255',
            'gupshup_app_name'           => 'nullable|string|max:100',
            'gupshup_source_number'      => 'nullable|string|max:50',
            'gupshup_enabled'            => 'nullable|boolean',

            // Fast2SMS WhatsApp & Messaging Integration (https://www.fast2sms.com/)
            'fast2sms_api_key'           => 'nullable|string|max:255',
            'fast2sms_enabled'           => 'nullable|boolean',

            // GstZEN & Multi-Provider GST API Configuration
            'gst_primary_provider'       => 'nullable|string|in:gstzen,sandbox,mastergst,gstinapi,auto',
            'gstzen_api_key'             => 'nullable|string|max:255',
            'gstzen_token'               => 'nullable|string|max:255',
            'gstzen_enabled'             => 'nullable|boolean',
            'mastergst_client_id'        => 'nullable|string|max:255',
            'mastergst_client_secret'    => 'nullable|string|max:255',
            'mastergst_enabled'          => 'nullable|boolean',
            'gst_failover_enabled'       => 'nullable|boolean',

            // https://www.gstinapi.in/ Integration (Primary GST API)
            'gstinapi_key'               => 'nullable|string|max:255',
            'gstinapi_enabled'           => 'nullable|boolean',

            // https://sandbox.co.in/ Integration (Secondary Fallback GST API)
            'sandbox_api_key'            => 'nullable|string|max:255',
            'sandbox_api_secret'         => 'nullable|string|max:255',
            'sandbox_enabled'            => 'nullable|boolean',

            // AI Reminder Agent
            'ai_reminder_enabled'        => 'nullable|boolean',
            'ai_reminder_whatsapp'       => 'nullable|boolean',
            'ai_reminder_email'          => 'nullable|boolean',

            // Google OAuth Sign-in & Sign-up
            'google_client_id'           => 'nullable|string|max:255',
            'google_client_secret'       => 'nullable|string|max:255',
            'google_auth_enabled'        => 'nullable|boolean',
        ]);

        self::ensureCommunicationTables();

        try {
            $targetBusinessId = 1;
            $existing = CommunicationConfig::where('business_id', $targetBusinessId)->first() ?: CommunicationConfig::first();

            $payload = array_merge($validated, [
                'mail_encryption'            => ($validated['mail_encryption'] ?? 'tls') === 'none' ? null : ($validated['mail_encryption'] ?? 'tls'),
                'mail_enabled'               => $request->has('mail_enabled') ? (bool) $request->input('mail_enabled') : ($existing->mail_enabled ?? false),
                'mail_send_on_license_issue' => $request->has('mail_send_on_license_issue') ? (bool) $request->input('mail_send_on_license_issue') : ($existing->mail_send_on_license_issue ?? false),
                'mail_send_on_invoice'       => $request->has('mail_send_on_invoice') ? (bool) $request->input('mail_send_on_invoice') : ($existing->mail_send_on_invoice ?? false),
                'gupshup_enabled'            => $request->has('gupshup_enabled') ? (bool) $request->input('gupshup_enabled') : ($existing->gupshup_enabled ?? false),
                'fast2sms_enabled'           => $request->has('fast2sms_enabled') ? (bool) $request->input('fast2sms_enabled') : ($existing->fast2sms_enabled ?? true),
                'gst_primary_provider'       => $validated['gst_primary_provider'] ?? ($existing->gst_primary_provider ?? 'gstzen'),
                'gstzen_enabled'             => $request->has('gstzen_enabled') ? (bool) $request->input('gstzen_enabled') : ($existing->gstzen_enabled ?? true),
                'mastergst_enabled'          => $request->has('mastergst_enabled') ? (bool) $request->input('mastergst_enabled') : ($existing->mastergst_enabled ?? true),
                'gst_failover_enabled'       => $request->has('gst_failover_enabled') ? (bool) $request->input('gst_failover_enabled') : ($existing->gst_failover_enabled ?? true),
                'gstinapi_enabled'           => $request->has('gstinapi_enabled') ? (bool) $request->input('gstinapi_enabled') : ($existing->gstinapi_enabled ?? false),
                'sandbox_enabled'            => $request->has('sandbox_enabled') ? (bool) $request->input('sandbox_enabled') : ($existing->sandbox_enabled ?? true),
                'ai_reminder_enabled'        => $request->has('ai_reminder_enabled') ? (bool) $request->input('ai_reminder_enabled') : ($existing->ai_reminder_enabled ?? true),
                'ai_reminder_whatsapp'       => $request->has('ai_reminder_whatsapp') ? (bool) $request->input('ai_reminder_whatsapp') : ($existing->ai_reminder_whatsapp ?? true),
                'ai_reminder_email'          => $request->has('ai_reminder_email') ? (bool) $request->input('ai_reminder_email') : ($existing->ai_reminder_email ?? true),
                'google_auth_enabled'        => $request->has('google_auth_enabled') ? (bool) $request->input('google_auth_enabled') : ($existing->google_auth_enabled ?? true),
            ]);

            // Preserve existing passwords & secrets if left empty
            if (empty($validated['mail_password']) && $existing?->mail_password) {
                $payload['mail_password'] = $existing->mail_password;
            }
            if (empty($validated['gupshup_api_key']) && $existing?->gupshup_api_key) {
                $payload['gupshup_api_key'] = $existing->gupshup_api_key;
            }
            if (empty($validated['gstinapi_key']) && $existing?->gstinapi_key) {
                $payload['gstinapi_key'] = $existing->gstinapi_key;
            }
            if (empty($validated['gstzen_token']) && $existing?->gstzen_token) {
                $payload['gstzen_token'] = $existing->gstzen_token;
            }
            if (empty($validated['mastergst_client_secret']) && $existing?->mastergst_client_secret) {
                $payload['mastergst_client_secret'] = $existing->mastergst_client_secret;
            }
            if (empty($validated['google_client_secret']) && $existing?->google_client_secret) {
                $payload['google_client_secret'] = $existing->google_client_secret;
            }
            if (empty($validated['sandbox_api_secret']) && $existing?->sandbox_api_secret) {
                $payload['sandbox_api_secret'] = $existing->sandbox_api_secret;
            }

            if ($existing) {
                // Perform direct database update to ensure values persist regardless of model fillable restrictions
                \Illuminate\Support\Facades\DB::table('communication_configs')
                    ->where('id', $existing->id)
                    ->update(array_merge($payload, ['updated_at' => now()]));
                $config = CommunicationConfig::find($existing->id) ?: $existing;
            } else {
                $payload['business_id'] = $targetBusinessId;
                $payload['created_at'] = now();
                $payload['updated_at'] = now();
                $newId = \Illuminate\Support\Facades\DB::table('communication_configs')->insertGetId($payload);
                $config = CommunicationConfig::find($newId);
            }

            // Remove any dangling duplicate rows to keep a single, clean master communication config row
            CommunicationConfig::where('id', '!=', $config->id)->delete();

            self::applyRuntimeMailConfig($config);

            // Persist to .env for seamless background and transactional mailers
            $envUpdates = [
                'MAIL_MAILER'       => $config->mail_mailer ?: 'smtp',
                'MAIL_HOST'         => $config->mail_host ?: 'smtp.gmail.com',
                'MAIL_PORT'         => (string) ($config->mail_port ?: 587),
                'MAIL_USERNAME'     => $config->mail_username ?: '',
                'MAIL_PASSWORD'     => $config->mail_password ?: '',
                'MAIL_ENCRYPTION'   => $config->mail_encryption ?: 'tls',
                'MAIL_FROM_ADDRESS' => $config->mail_from_address ?: 'care.mondique@gmail.com',
                'MAIL_FROM_NAME'    => $config->mail_from_name ?: 'TaxKrit GST & License Desk',
            ];
            if (!empty($payload['gupshup_api_key'])) {
                $envUpdates['GUPSHUP_API_KEY'] = $payload['gupshup_api_key'];
            }
            if (!empty($payload['fast2sms_api_key'])) {
                $envUpdates['FAST2SMS_API_KEY'] = $payload['fast2sms_api_key'];
            }
            if (!empty($payload['gstinapi_key'])) {
                $envUpdates['GSTINAPI_KEY'] = $payload['gstinapi_key'];
            }
            if (!empty($payload['google_client_id'])) {
                $envUpdates['GOOGLE_CLIENT_ID'] = $payload['google_client_id'];
            }
            if (!empty($payload['google_client_secret'])) {
                $envUpdates['GOOGLE_CLIENT_SECRET'] = $payload['google_client_secret'];
            }
            if (!empty($payload['sandbox_api_key'])) {
                $envUpdates['SANDBOX_API_KEY'] = $payload['sandbox_api_key'];
            }
            if (!empty($payload['sandbox_api_secret'])) {
                $envUpdates['SANDBOX_API_SECRET'] = $payload['sandbox_api_secret'];
            }
            if (!empty($payload['gst_primary_provider'])) {
                $envUpdates['GST_PRIMARY_PROVIDER'] = $payload['gst_primary_provider'];
            }
            if (!empty($payload['gstzen_api_key'])) {
                $envUpdates['GSTZEN_API_KEY'] = $payload['gstzen_api_key'];
            }
            if (!empty($payload['gstzen_token'])) {
                $envUpdates['GSTZEN_TOKEN'] = $payload['gstzen_token'];
            }
            if (!empty($payload['mastergst_client_id'])) {
                $envUpdates['MASTERGST_CLIENT_ID'] = $payload['mastergst_client_id'];
            }
            if (!empty($payload['mastergst_client_secret'])) {
                $envUpdates['MASTERGST_CLIENT_SECRET'] = $payload['mastergst_client_secret'];
            }
            self::updateEnvVariables($envUpdates);

            return ($request->expectsJson() || $request->is('api/*'))
                ? response()->json(['status' => 'success', 'config' => $config])
                : redirect()->route('superadmin.dashboard', ['tab' => 'mail_config'])->with('success', "SuperAdmin Communication, SMTP Mail Server, Gupshup WhatsApp & GSTINAPI configuration updated successfully!");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('updateMailConfiguration error: ' . $e->getMessage());
            return ($request->expectsJson() || $request->is('api/*'))
                ? response()->json(['status' => 'error', 'message' => $e->getMessage()], 500)
                : redirect()->route('superadmin.dashboard', ['tab' => 'mail_config'])->with('error', "Failed to update mail settings: " . $e->getMessage());
        }
    }

    public function sendTestEmail(Request $request)
    {
        try {
            self::ensureCommunicationTables();

            $validated = $request->validate([
                'recipient_email' => 'required|email|max:150',
                'subject'         => 'required|string|max:200',
                'message'         => 'required|string|max:2000',
            ]);

            $businessId = 1;
            $log = $this->dispatchSuperAdminEmail(
                $businessId,
                $validated['recipient_email'],
                $validated['subject'],
                $validated['message']
            );

            if ($log->status === 'sent') {
                $msg = "SuperAdmin Test Email delivered successfully to {$validated['recipient_email']}! (SMTP Handshake Confirmed)";
                return ($request->expectsJson() || $request->is('api/*'))
                    ? response()->json(['status' => 'success', 'message' => $msg, 'email_log' => $log])
                    : redirect()->route('superadmin.dashboard', ['tab' => 'mail_config'])->with('success', $msg);
            } else {
                $note = $log->provider_response['smtp_note'] ?? 'Mail could not be delivered to remote SMTP server. Please verify Host, Port, Username and App Password.';
                $msg = "Outbound Mail Notice: " . $note;
                return ($request->expectsJson() || $request->is('api/*'))
                    ? response()->json(['status' => 'warning', 'message' => $msg, 'email_log' => $log])
                    : redirect()->route('superadmin.dashboard', ['tab' => 'mail_config'])->with('warning', $msg);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('sendTestEmail error: ' . $e->getMessage());
            return ($request->expectsJson() || $request->is('api/*'))
                ? response()->json(['status' => 'error', 'message' => $e->getMessage()], 500)
                : redirect()->route('superadmin.dashboard', ['tab' => 'mail_config'])->with('error', "Test Email Failed: " . $e->getMessage());
        }
    }

    public static function applyRuntimeMailConfig(?CommunicationConfig $config = null): void
    {
        try {
            if (!$config) {
                self::ensureCommunicationTables();
                $config = CommunicationConfig::first();
            }

            if (!$config) {
                return;
            }

            // Invalidate any previously cached mail manager/transports so fresh credentials take effect immediately
            try {
                \Illuminate\Support\Facades\Mail::clearResolvedInstances();
                if (function_exists('app')) {
                    app()->forgetInstance('mail.manager');
                    app()->forgetInstance('mailer');
                }
            } catch (\Throwable $ev) {
                // Ignore if not initialized
            }

            if (!empty($config->mail_mailer)) {
                Config::set('mail.default', $config->mail_mailer);
            }
            if (!empty($config->mail_host)) {
                Config::set('mail.mailers.smtp.host', $config->mail_host);
            }
            if (!empty($config->mail_port)) {
                Config::set('mail.mailers.smtp.port', (int) $config->mail_port);
            }
            Config::set('mail.mailers.smtp.encryption', $config->mail_encryption ?: null);
            if (!empty($config->mail_username)) {
                Config::set('mail.mailers.smtp.username', $config->mail_username);
            }
            if (!empty($config->mail_password)) {
                Config::set('mail.mailers.smtp.password', $config->mail_password);
            }
            if (!empty($config->mail_from_address)) {
                Config::set('mail.from.address', $config->mail_from_address);
            }
            if (!empty($config->mail_from_name)) {
                Config::set('mail.from.name', $config->mail_from_name);
            }

            // Ensure SSL peer verification does not block cPanel or self-signed cert handshakes
            Config::set('mail.mailers.smtp.verify_peer', false);
            Config::set('mail.mailers.smtp.verify_peer_name', false);
            Config::set('mail.mailers.smtp.stream', [
                'ssl' => [
                    'allow_self_signed' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('applyRuntimeMailConfig: ' . $e->getMessage());
        }
    }

    public static function ensureCommunicationTables(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('communication_configs')) {
                \Illuminate\Support\Facades\Schema::create('communication_configs', function ($table) {
                    $table->id();
                    $table->unsignedBigInteger('business_id')->nullable()->index();
                    $table->string('mail_mailer', 50)->default('smtp');
                    $table->string('mail_host', 191)->nullable()->default('smtp.gmail.com');
                    $table->integer('mail_port')->default(587);
                    $table->string('mail_username', 191)->nullable();
                    $table->string('mail_password', 255)->nullable();
                    $table->string('mail_encryption', 20)->nullable()->default('tls');
                    $table->string('mail_from_address', 150)->nullable()->default('care.mondique@gmail.com');
                    $table->string('mail_from_name', 150)->nullable()->default('TaxKrit GST & License Desk');
                    $table->string('mail_reply_to_address', 150)->nullable();
                    $table->string('mail_cc_admin_address', 150)->nullable();
                    $table->boolean('mail_enabled')->default(true);
                    $table->boolean('mail_send_on_license_issue')->default(true);
                    $table->boolean('mail_send_on_invoice')->default(true);
                    $table->text('mail_footer_signature')->nullable();
                    $table->string('gupshup_api_key', 255)->nullable();
                    $table->string('gupshup_app_name', 100)->nullable();
                    $table->string('gupshup_source_number', 50)->nullable();
                    $table->boolean('gupshup_enabled')->default(false);
                    $table->string('fast2sms_api_key', 255)->nullable();
                    $table->boolean('fast2sms_enabled')->default(true);
                    $table->string('gstinapi_key', 255)->nullable();
                    $table->boolean('gstinapi_enabled')->default(false);
                    $table->string('sandbox_api_key', 255)->nullable();
                    $table->string('sandbox_api_secret', 255)->nullable();
                    $table->boolean('sandbox_enabled')->default(true);
                    $table->boolean('ai_reminder_enabled')->default(true);
                    $table->boolean('ai_reminder_whatsapp')->default(true);
                    $table->boolean('ai_reminder_email')->default(true);
                    $table->string('google_client_id', 255)->nullable();
                    $table->string('google_client_secret', 255)->nullable();
                    $table->boolean('google_auth_enabled')->default(true);
                    $table->timestamps();
                });
            } else {
                // Ensure all statutory API & Google OAuth columns exist on legacy tables
                \Illuminate\Support\Facades\Schema::table('communication_configs', function ($table) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gupshup_api_key')) {
                        $table->string('gupshup_api_key', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gupshup_app_name')) {
                        $table->string('gupshup_app_name', 100)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gupshup_source_number')) {
                        $table->string('gupshup_source_number', 50)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gupshup_enabled')) {
                        $table->boolean('gupshup_enabled')->default(false);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'fast2sms_api_key')) {
                        $table->string('fast2sms_api_key', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'fast2sms_enabled')) {
                        $table->boolean('fast2sms_enabled')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gstinapi_key')) {
                        $table->string('gstinapi_key', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gstinapi_enabled')) {
                        $table->boolean('gstinapi_enabled')->default(false);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gst_primary_provider')) {
                        $table->string('gst_primary_provider', 50)->default('gstzen');
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gstzen_api_key')) {
                        $table->string('gstzen_api_key', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gstzen_token')) {
                        $table->string('gstzen_token', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gstzen_enabled')) {
                        $table->boolean('gstzen_enabled')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'mastergst_client_id')) {
                        $table->string('mastergst_client_id', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'mastergst_client_secret')) {
                        $table->string('mastergst_client_secret', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'mastergst_enabled')) {
                        $table->boolean('mastergst_enabled')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'gst_failover_enabled')) {
                        $table->boolean('gst_failover_enabled')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'sandbox_api_key')) {
                        $table->string('sandbox_api_key', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'sandbox_api_secret')) {
                        $table->string('sandbox_api_secret', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'sandbox_enabled')) {
                        $table->boolean('sandbox_enabled')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'ai_reminder_enabled')) {
                        $table->boolean('ai_reminder_enabled')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'ai_reminder_whatsapp')) {
                        $table->boolean('ai_reminder_whatsapp')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'ai_reminder_email')) {
                        $table->boolean('ai_reminder_email')->default(true);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'google_client_id')) {
                        $table->string('google_client_id', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'google_client_secret')) {
                        $table->string('google_client_secret', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('communication_configs', 'google_auth_enabled')) {
                        $table->boolean('google_auth_enabled')->default(true);
                    }
                });
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('notification_logs')) {
                \Illuminate\Support\Facades\Schema::create('notification_logs', function ($table) {
                    $table->id();
                    $table->unsignedBigInteger('business_id')->nullable()->index();
                    $table->string('channel', 50)->default('email');
                    $table->string('recipient', 150);
                    $table->string('template_or_event', 200)->nullable();
                    $table->text('message_payload')->nullable();
                    $table->json('provider_response')->nullable();
                    $table->string('status', 50)->default('sent');
                    $table->timestamp('created_at')->useCurrent();
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ensureCommunicationTables: ' . $e->getMessage());
        }
    }

    public static function updateEnvVariables(array $data): void
    {
        try {
            $envPath = base_path('.env');
            if (!file_exists($envPath) || !is_writable($envPath)) {
                return;
            }

            $envContent = file_get_contents($envPath);

            foreach ($data as $key => $val) {
                $valStr = (string) $val;
                $formattedVal = (strpos($valStr, ' ') !== false || strpos($valStr, '#') !== false)
                    ? '"' . addcslashes($valStr, '"') . '"'
                    : $valStr;

                if (preg_match("/^{$key}=.*/m", $envContent)) {
                    $envContent = preg_replace("/^{$key}=.*/m", "{$key}={$formattedVal}", $envContent);
                } else {
                    $envContent .= "\n{$key}={$formattedVal}";
                }
            }

            @file_put_contents($envPath, $envContent);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('updateEnvVariables failed: ' . $e->getMessage());
        }
    }

    protected function dispatchSuperAdminEmail(?int $businessId, string $recipientEmail, string $subject, string $body): NotificationLog
    {
        self::ensureCommunicationTables();
        $config = CommunicationConfig::first();
        if ($config) {
            self::applyRuntimeMailConfig($config);
        }

        $fullMessage = $body;
        if (!empty($config?->mail_footer_signature)) {
            $fullMessage .= "\n\n--\n" . $config->mail_footer_signature;
        }

        $status = 'simulated';
        $providerResponse = [
            'mailer'     => $config?->mail_mailer ?? config('mail.default', 'smtp'),
            'host'       => $config?->mail_host ?? config('mail.mailers.smtp.host', 'smtp.gmail.com'),
            'port'       => $config?->mail_port ?? config('mail.mailers.smtp.port', 587),
            'encryption' => $config?->mail_encryption ?? config('mail.mailers.smtp.encryption', 'tls'),
            'from'       => $config?->mail_from_address ?? config('mail.from.address', 'care.mondique@gmail.com'),
            'subject'    => $subject,
        ];

        $hasHost = !empty($config?->mail_host) || !empty(config('mail.mailers.smtp.host'));
        $hasUser = !empty($config?->mail_username) || !empty(config('mail.mailers.smtp.username'));
        $hasPass = !empty($config?->mail_password) || !empty(config('mail.mailers.smtp.password'));

        if (($config?->mail_enabled ?? true) && $hasHost && $hasUser && $hasPass) {
            try {
                Mail::raw($fullMessage, function ($mail) use ($recipientEmail, $subject, $config) {
                    $mail->to($recipientEmail)->subject($subject);
                    if (!empty($config?->mail_reply_to_address)) {
                        $mail->replyTo($config->mail_reply_to_address);
                    }
                    if (!empty($config?->mail_cc_admin_address)) {
                        $mail->cc($config->mail_cc_admin_address);
                    }
                });
                $status = 'sent';
            } catch (\Throwable $e) {
                $providerResponse['smtp_note'] = $e->getMessage();
                $status = 'simulated';
            }
        } else {
            $providerResponse['smtp_note'] = 'SMTP Host, Username, or Password is not configured yet. Email logged in simulation mode.';
        }

        try {
            return NotificationLog::create([
                'business_id'       => $businessId,
                'channel'           => 'email',
                'recipient'         => $recipientEmail,
                'template_or_event' => $subject,
                'message_payload'   => json_encode(['subject' => $subject, 'body' => $fullMessage]),
                'provider_response' => $providerResponse,
                'status'            => $status,
            ]);
        } catch (\Throwable $e) {
            return new NotificationLog([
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

    // =========================================================================
    // 7. SUPERADMIN PROFILE & GST REGISTRATION MANAGEMENT
    // =========================================================================

    public function profile(Request $request)
    {
        $superadmin = $request->user();
        return view('superadmin.profile', compact('superadmin'));
    }

    public function updateProfile(Request $request)
    {
        $superadmin = $request->user();

        $validated = $request->validate([
            'name'             => 'required|string|max:150',
            'company_name'     => 'nullable|string|max:200',
            'email'            => 'required|email|max:150|unique:users,email,' . $superadmin->id,
            'phone'            => 'nullable|string|max:25',
            'gstin'            => 'nullable|string|max:20',
            'address'          => 'nullable|string|max:500',
            'password'         => 'nullable|string|min:6|confirmed',
            'support_email'    => 'nullable|email|max:150',
            'support_phone'    => 'nullable|string|max:30',
            'support_whatsapp' => 'nullable|string|max:30',
            'support_hours'    => 'nullable|string|max:150',
            'support_website'  => 'nullable|string|max:200',
        ]);

        $superadmin->name         = $validated['name'];
        $superadmin->company_name = $validated['company_name'] ?? 'Mondique Solutions (OPC) Private Limited';
        $superadmin->email        = $validated['email'];
        $superadmin->phone        = $validated['phone'];
        $superadmin->gstin        = !empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $superadmin->address      = $validated['address'];

        if (array_key_exists('support_email', $validated)) $superadmin->support_email = $validated['support_email'];
        if (array_key_exists('support_phone', $validated)) $superadmin->support_phone = $validated['support_phone'];
        if (array_key_exists('support_whatsapp', $validated)) $superadmin->support_whatsapp = $validated['support_whatsapp'];
        if (array_key_exists('support_hours', $validated)) $superadmin->support_hours = $validated['support_hours'];
        if (array_key_exists('support_website', $validated)) $superadmin->support_website = $validated['support_website'];

        if (!empty($validated['password'])) {
            $superadmin->password = Hash::make($validated['password']);
        }

        $superadmin->save();

        return back()->with('success', 'SuperAdmin Profile, Organization GST, and Helpdesk Support Channels updated successfully!');
    }

    public function updateSupportSettings(Request $request)
    {
        $superadmin = $request->user();

        $validated = $request->validate([
            'support_email'    => 'required|email|max:150',
            'support_phone'    => 'required|string|max:30',
            'support_whatsapp' => 'nullable|string|max:30',
            'support_hours'    => 'nullable|string|max:150',
            'support_website'  => 'nullable|string|max:200',
        ]);

        $superadmin->support_email    = $validated['support_email'];
        $superadmin->support_phone    = $validated['support_phone'];
        $superadmin->support_whatsapp = $validated['support_whatsapp'] ?: $validated['support_phone'];
        $superadmin->support_hours    = $validated['support_hours'] ?: 'Mon-Sat, 10:00 AM - 7:00 PM IST';
        $superadmin->support_website  = $validated['support_website'] ?: 'https://mondique.in';
        $superadmin->save();

        return back()->with('success', 'Customer Support Desk Channels (Helpline, Mobile, WhatsApp, Email) updated successfully across all tenant business portals!');
    }

    /**
     * Test connection to GstZEN or alternate GST API providers from SuperAdmin.
     * POST /superadmin/gst-api/test-connection
     */
    public function testGstProviderConnection(Request $request)
    {
        $provider  = $request->input('provider', 'gstzen');
        $apiKey    = $request->input('api_key');
        $apiSecret = $request->input('api_secret');

        /** @var \App\Services\GstLookupApiService $lookup */
        $lookup = app(\App\Services\GstLookupApiService::class);
        $result = $lookup->testProvider($provider, $apiKey, $apiSecret);

        return response()->json($result);
    }

    // =========================================================================
    // 8. GLOBAL SUPPORT TICKETS HELPDESK (WITH FULL UPDATE RIGHTS)
    // =========================================================================

    public function tickets(Request $request)
    {
        $superadmin = $request->user();
        $status = $request->query('status');
        $query = \App\Models\SupportTicket::with(['business', 'user'])->latest();
        if ($status) {
            $query->where('status', $status);
        }
        $tickets = $query->paginate(15);
        $counts = [
            'all'         => \App\Models\SupportTicket::count(),
            'open'        => \App\Models\SupportTicket::where('status', 'open')->count(),
            'in_progress' => \App\Models\SupportTicket::where('status', 'in_progress')->count(),
            'resolved'    => \App\Models\SupportTicket::where('status', 'resolved')->count(),
            'closed'      => \App\Models\SupportTicket::where('status', 'closed')->count(),
        ];
        return view('superadmin.tickets', compact('tickets', 'counts', 'status', 'superadmin'));
    }

    public function updateTicket(Request $request, \App\Models\SupportTicket $ticket)
    {
        $validated = $request->validate([
            'status'           => 'required|in:open,in_progress,resolved,closed',
            'priority'         => 'required|in:low,medium,high,urgent',
            'resolution_notes' => 'nullable|string|max:3000',
        ]);

        $ticket->update($validated);

        return back()->with('success', "Support Ticket #{$ticket->ticket_number} updated successfully!");
    }

    public static function getLegalPolicies(): array
    {
        $defaults = [
            'last_updated' => date('F d, Y'),
            'privacy' => "<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">1. Information We Collect</h2>\n    <p>We collect business and user details necessary to provide GST billing, accounting, payroll, and online payment services, including business name, GSTIN, PAN, email address, phone number, billing/shipping addresses, invoice records, and payment transaction references.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">2. Payment &amp; Financial Data Security</h2>\n    <p>Online payments are processed through PCI-DSS compliant Indian payment gateways (PayU, Razorpay, PhonePe, Paytm, Cashfree, Instamojo, and NPCI BHIM UPI). TaxKrit GST ERP does not store raw credit/debit card numbers, CVV, or netbanking passwords on its servers.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">3. How We Use Your Data</h2>\n    <p>Your information is used strictly to generate GST-compliant invoices, calculate taxes and payroll statutory deductions, send invoice notifications via Email/WhatsApp, verify software licenses, and provide customer support.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">4. Data Sharing &amp; Statutory Compliance</h2>\n    <p>We do not sell or rent your personal or business data to third parties. Data is shared only with authorized payment gateways or GST/communication APIs when initiated by you, or when required by applicable Indian law.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">5. Data Retention &amp; Contact</h2>\n    <p>You may request access, correction, or deletion of your account data (subject to statutory GST record retention requirements) by writing to <a href=\"mailto:care@mondique.in\" class=\"text-indigo-600 font-semibold hover:underline\">care@mondique.in</a>.</p>\n</section>",
            'terms' => "<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">1. Acceptance of Terms</h2>\n    <p>By accessing or using TaxKrit GST ERP (Web, Windows Desktop, or Android Mobile Apps), you agree to be bound by these Terms &amp; Conditions, our Privacy Policy, and our Refund &amp; Cancellation Policy.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">2. License &amp; Authorized Use</h2>\n    <p>Each subscription license is granted strictly for the registered business entity and authorized users/devices within your plan limits. Unauthorized redistribution, reverse engineering, or sharing of license keys is prohibited.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">3. GST, Tax &amp; Accounting Accuracy</h2>\n    <p>TaxKrit GST ERP provides automated GST, HSN/SAC, TDS, PF/ESI, and accounting computations as business productivity tools. The business owner/accountant remains responsible for verifying statutory filings (GSTR-1, GSTR-3B, TDS, EPF/ESIC) prior to submission.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">4. Online Payment Gateways &amp; Commission</h2>\n    <p>Merchants integrating PayU, Razorpay, PhonePe, Paytm, Cashfree, or Instamojo are responsible for maintaining valid KYC and gateway credentials. Where gateway commission/convenience fees are configured, the applicable fee percentage is transparently displayed prior to payment confirmation.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">5. Governing Law</h2>\n    <p>These terms are governed by the laws of India, with exclusive jurisdiction in the courts of New Delhi, India. Support queries may be directed to <a href=\"mailto:care@mondique.in\" class=\"text-indigo-600 font-semibold hover:underline\">care@mondique.in</a>.</p>\n</section>",
            'refund' => "<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">1. Subscription &amp; Software License Refunds</h2>\n    <p>TaxKrit GST ERP offers SaaS subscriptions and software licenses on monthly, quarterly, half-yearly, and annual billing cycles. Due to the immediate provisioning of cloud infrastructure, license keys, and GST API credits, subscription fees once activated are generally non-refundable, except in cases of duplicate billing or verified technical failure where the service could not be accessed for more than 7 consecutive days.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">2. Invoice &amp; Merchant Payments via Payment Gateways</h2>\n    <p>Payments made by end customers against business tax invoices using integrated payment gateways (including PayU, Razorpay, PhonePe, Paytm, Cashfree, Instamojo, or BHIM UPI) are settled directly to the respective merchant/business account. Any refund or cancellation requests for goods or services billed on an invoice must be raised directly with the issuing business.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">3. Payment Gateway Convenience Fees / Commission</h2>\n    <p>Where an online payment gateway convenience fee or commission is applicable and displayed at checkout, such processing charges are collected by the payment processor/merchant and are non-refundable once a transaction is settled, unless required by applicable law.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">4. Refund Processing Timeline</h2>\n    <p>Approved refund requests are processed within <strong>5 to 7 business days</strong> to the original payment method (Credit/Debit Card, UPI, NetBanking, or Wallet), subject to banking and payment gateway settlement timelines.</p>\n</section>\n<section>\n    <h2 class=\"font-bold text-slate-900 text-base mb-1\">5. Contact for Billing &amp; Refund Support</h2>\n    <p>For duplicate charges or refund inquiries, please email <a href=\"mailto:care@mondique.in\" class=\"text-indigo-600 font-semibold hover:underline\">care@mondique.in</a> with your Transaction ID, Invoice Number, and Registered Email/Phone.</p>\n</section>",
            'about' => "<p><strong>Mondique Solutions (OPC) Private Limited</strong> is the company behind <strong class=\"text-indigo-700\">TaxKrit GST ERP</strong> — an all-in-one GST billing, invoicing, multi-currency accounting, inventory, service &amp; AMC management, and online payment platform built for modern Indian businesses.</p>\n<p>Our mission is to simplify GST compliance, multi-branch operations, automated WhatsApp &amp; email invoicing, and digital collections across Web, Android, and Windows Desktop.</p>",
            'about_email' => 'admin@miondique.in',
            'about_phone' => '9425178303',
        ];

        $path = storage_path('app/legal_policies.json');
        if (is_file($path)) {
            $decoded = json_decode((string) @file_get_contents($path), true);
            if (is_array($decoded)) {
                return [
                    'last_updated' => !empty($decoded['last_updated']) ? (string) $decoded['last_updated'] : $defaults['last_updated'],
                    'privacy'      => isset($decoded['privacy']) && trim((string) $decoded['privacy']) !== '' ? (string) $decoded['privacy'] : $defaults['privacy'],
                    'terms'        => isset($decoded['terms']) && trim((string) $decoded['terms']) !== '' ? (string) $decoded['terms'] : $defaults['terms'],
                    'refund'       => isset($decoded['refund']) && trim((string) $decoded['refund']) !== '' ? (string) $decoded['refund'] : $defaults['refund'],
                    'about'        => isset($decoded['about']) && trim((string) $decoded['about']) !== '' ? (string) $decoded['about'] : $defaults['about'],
                    'about_email'  => isset($decoded['about_email']) && trim((string) $decoded['about_email']) !== '' ? (string) $decoded['about_email'] : $defaults['about_email'],
                    'about_phone'  => isset($decoded['about_phone']) && trim((string) $decoded['about_phone']) !== '' ? (string) $decoded['about_phone'] : $defaults['about_phone'],
                ];
            }
        }

        return $defaults;
    }

    public function updateLegalPolicies(Request $request)
    {
        $validated = $request->validate([
            'privacy_content' => 'required|string',
            'terms_content'   => 'required|string',
            'refund_content'  => 'required|string',
            'about_content'   => 'nullable|string',
            'about_email'     => 'nullable|string|max:150',
            'about_phone'     => 'nullable|string|max:30',
        ]);

        $payload = [
            'last_updated' => date('F d, Y'),
            'privacy'      => $validated['privacy_content'],
            'terms'        => $validated['terms_content'],
            'refund'       => $validated['refund_content'],
            'about'        => $validated['about_content'] ?? '',
            'about_email'  => $validated['about_email'] ?? 'admin@miondique.in',
            'about_phone'  => $validated['about_phone'] ?? '9425178303',
        ];

        $dir = storage_path('app');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents(storage_path('app/legal_policies.json'), json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Privacy Policy, Terms & Conditions, and Refund Policy updated successfully!');
    }
}
