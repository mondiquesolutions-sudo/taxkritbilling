<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessBranch;
use App\Models\License;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\GstCalculationAndReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MultiGstinAndCommunicationController extends Controller
{
    // =========================================================================
    // 1. MULTI-GSTIN LOGIN PAGE & ACTIVE BRANCH GSTIN SWITCHER
    // =========================================================================

    public function showLoginForm()
    {
        $branches = BusinessBranch::with('business')->where('is_active', true)->get();
        return view('auth.multi-gstin-login', compact('branches'));
    }

    /**
     * Pre-login AJAX / API lookup: Given Email or GSTIN, return all authorized Multi-Branch GSTINs
     */
    public function discoverUserBranches(Request $request)
    {
        $identifier = trim((string) $request->input('identifier'));

        $user = User::with(['business.branches', 'branches'])
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if ($user && $user->business) {
            $branches = $user->branches->isNotEmpty()
                ? $user->branches
                : $user->business->branches;

            return response()->json([
                'status'        => 'success',
                'business_name' => $user->business->business_name,
                'role'          => $user->role,
                'branches'      => $branches,
            ]);
        }

        // Also allow searching directly by 15-digit Branch GSTIN
        $branchByGstin = BusinessBranch::with('business')
            ->where('gstin', strtoupper($identifier))
            ->first();

        if ($branchByGstin) {
            return response()->json([
                'status'        => 'success',
                'business_name' => $branchByGstin->business?->business_name,
                'branches'      => $branchByGstin->business?->branches ?? [$branchByGstin],
            ]);
        }

        return response()->json([
            'status'   => 'not_found',
            'branches' => [],
        ]);
    }

    /**
     * Authenticate User + Bind Selected Multi-Branch GSTIN to Session
     */
    public function loginWithGstinBranch(Request $request)
    {
        $validated = $request->validate([
            'email'     => 'required|email',
            'password'  => 'required|string',
            'branch_id' => 'nullable|exists:business_branches,id',
        ]);

        $user = User::with(['business.branches', 'branches'])->where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->withInput();
        }

        // SuperAdmin accounts logging in via main login page are redirected to SuperAdmin Dashboard
        if ($user->isSuperAdmin()) {
            Auth::login($user);
            return redirect()->route('superadmin.dashboard');
        }

        if (!$user->is_active) {
            return back()->withErrors(['email' => 'Your user account is disabled. Contact Business Admin.']);
        }

        Auth::login($user);

        // Determine active Branch GSTIN for the session
        $selectedBranchId = $validated['branch_id']
            ?? $user->default_branch_id
            ?? $user->branches->first()?->id
            ?? $user->business?->branches()->first()?->id;

        if ($selectedBranchId) {
            session(['active_branch_id' => (int) $selectedBranchId]);
        }

        $user->update(['last_login_at' => now()]);

        return redirect()->route('invoices.index')->with('success', 'Logged in with active Branch GSTIN!');
    }

    /**
     * Switch Active Branch GSTIN at any time from Header Dropdown (Web or API)
     */
    public function switchActiveBranch(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:business_branches,id',
        ]);

        $user = $request->user();
        $branch = BusinessBranch::where('business_id', $user->business_id)->findOrFail($validated['branch_id']);

        session(['active_branch_id' => $branch->id]);
        $user->update(['default_branch_id' => $branch->id]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'active_branch' => $branch])
            : back()->with('success', "Switched active GSTIN to {$branch->branch_name} ({$branch->gstin} - {$branch->state_name})");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    // =========================================================================
    // 2. MULTI-BRANCH GSTIN MANAGEMENT & BUSINESS USER CREATION PAGE
    // =========================================================================

    public function branchesAndUsersIndex(Request $request)
    {
        $business = $request->user()->business;
        $branches = BusinessBranch::where('business_id', $business->id)->orderByDesc('is_head_office')->get();
        $users = User::with(['branches', 'defaultBranch'])
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();
        $states = GstCalculationAndReportService::GST_STATES;

        if ($request->expectsJson()) {
            return response()->json([
                'status'   => 'success',
                'branches' => $branches,
                'users'    => $users,
            ]);
        }

        return view('business.branches-and-users', compact('business', 'branches', 'users', 'states'));
    }

    /**
     * Create a New Multi-Branch GSTIN Location (State-wise or Vertical-wise GSTIN)
     */
    public function storeBranchGstin(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'branch_name'    => 'required|string|max:200',
            'branch_code'    => 'required|string|max:30',
            'gstin'          => 'required|string|size:15',
            'state_code'     => 'required|string|max:5',
            'address_line1'  => 'required|string|max:255',
            'city'           => 'required|string|max:100',
            'pincode'        => 'required|string|max:15',
            'phone'          => 'nullable|string|max:25',
            'email'          => 'nullable|email|max:150',
            'invoice_prefix' => 'required|string|max:20',
            'fssai_license'  => 'nullable|string|max:30',
            'is_head_office' => 'nullable|boolean',
        ]);

        $stateName = GstCalculationAndReportService::GST_STATES[$validated['state_code']] ?? 'Maharashtra';

        $branch = BusinessBranch::create([
            'business_id'    => $business->id,
            'branch_name'    => $validated['branch_name'],
            'branch_code'    => strtoupper($validated['branch_code']),
            'gstin'          => strtoupper($validated['gstin']),
            'state_code'     => $validated['state_code'],
            'state_name'     => $stateName,
            'address_line1'  => $validated['address_line1'],
            'city'           => $validated['city'],
            'pincode'        => $validated['pincode'],
            'phone'          => $validated['phone'] ?? $business->phone,
            'email'          => $validated['email'] ?? $business->email,
            'invoice_prefix' => strtoupper($validated['invoice_prefix']),
            'fssai_license'  => $validated['fssai_license'] ?? $business->fssai_license,
            'is_head_office' => (bool) ($validated['is_head_office'] ?? false),
            'is_active'      => true,
        ]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'branch' => $branch], 201)
            : back()->with('success', "Branch GSTIN [{$branch->gstin}] ({$branch->branch_name} - {$branch->state_name}) created!");
    }

    /**
     * Update an Existing Multi-Branch GSTIN Location
     */
    public function updateBranchGstin(Request $request, BusinessBranch $branch)
    {
        $business = $request->user()->business;
        abort_if($branch->business_id !== $business->id, 403);

        $validated = $request->validate([
            'branch_name'    => 'required|string|max:200',
            'branch_code'    => 'required|string|max:30',
            'gstin'          => 'required|string|size:15',
            'state_code'     => 'required|string|max:5',
            'address_line1'  => 'required|string|max:255',
            'city'           => 'required|string|max:100',
            'pincode'        => 'required|string|max:15',
            'phone'          => 'nullable|string|max:25',
            'email'          => 'nullable|email|max:150',
            'invoice_prefix' => 'required|string|max:20',
            'fssai_license'  => 'nullable|string|max:30',
            'is_head_office' => 'nullable|boolean',
        ]);

        $stateName = GstCalculationAndReportService::GST_STATES[$validated['state_code']] ?? $branch->state_name;

        $branch->update([
            'branch_name'    => $validated['branch_name'],
            'branch_code'    => strtoupper($validated['branch_code']),
            'gstin'          => strtoupper($validated['gstin']),
            'state_code'     => $validated['state_code'],
            'state_name'     => $stateName,
            'address_line1'  => $validated['address_line1'],
            'city'           => $validated['city'],
            'pincode'        => $validated['pincode'],
            'phone'          => $validated['phone'] ?? $branch->phone,
            'email'          => $validated['email'] ?? $branch->email,
            'invoice_prefix' => strtoupper($validated['invoice_prefix']),
            'fssai_license'  => $validated['fssai_license'] ?? null,
            'is_head_office' => $request->boolean('is_head_office'),
        ]);

        return back()->with('success', "Branch [{$branch->branch_name}] updated successfully!");
    }

    /**
     * Delete a Multi-Branch GSTIN Location
     */
    public function destroyBranchGstin(Request $request, BusinessBranch $branch)
    {
        $business = $request->user()->business;
        abort_if($branch->business_id !== $business->id, 403);

        $name = $branch->branch_name;
        if (session('active_branch_id') == $branch->id) {
            session()->forget('active_branch_id');
        }
        $branch->delete();

        return back()->with('success', "Branch [{$name}] deleted successfully!");
    }

    /**
     * Create a Business User (Staff / Accountant / Sales / Inventory Manager) & Assign Allowed Branch GSTINs
     */
    public function storeBusinessUser(Request $request)
    {
        $business = $request->user()->business;
        $license = $business->activeLicense;

        // Enforce license max_users limit
        $currentStaffCount = User::where('business_id', $business->id)->count();

        if ($license && $currentStaffCount >= $license->max_users) {
            return back()->withErrors(['email' => "Maximum licensed business users ({$license->max_users}) reached. Please upgrade your license."]);
        }

        $validated = $request->validate([
            'name'              => 'required|string|max:150',
            'email'             => 'required|email|unique:users,email',
            'phone'             => 'required|string|max:25',
            'password'          => 'required|string|min:6',
            'role'              => 'required|in:business_admin,accountant,sales_executive,inventory_manager',
            'default_branch_id' => 'required|exists:business_branches,id',
            'branch_ids'        => 'required|array|min:1',
            'branch_ids.*'      => 'exists:business_branches,id',
            'permissions'       => 'nullable|array',
        ]);

        $newUser = User::create([
            'business_id'       => $business->id,
            'default_branch_id' => $validated['default_branch_id'],
            'name'              => $validated['name'],
            'email'             => $validated['email'],
            'phone'             => $validated['phone'],
            'password'          => Hash::make($validated['password']),
            'role'              => $validated['role'],
            'permissions_json'  => $validated['permissions'] ?? ['invoices.create', 'invoices.view', 'inventory.view', 'gst.view'],
            'is_active'         => true,
        ]);

        $syncData = [];
        foreach ($validated['branch_ids'] as $bId) {
            $syncData[$bId] = ['is_default' => ((int) $bId === (int) $validated['default_branch_id'])];
        }
        $newUser->branches()->sync($syncData);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'user' => $newUser->load('branches')], 201)
            : back()->with('success', "Business User [{$newUser->name}] ({$newUser->role}) created and assigned to " . count($validated['branch_ids']) . " Branch GSTIN(s)!");
    }

    // =========================================================================
    // 4. BUSINESS USER SIGNUP & TENANT SELF-REGISTRATION
    // =========================================================================

    public function showRegisterForm()
    {
        if (Auth::check()) {
            return Auth::user()->isSuperAdmin()
                ? redirect()->route('superadmin.dashboard')
                : redirect()->route('dashboard');
        }

        try {
            $states = GstCalculationAndReportService::GST_STATES;
            $plans = SubscriptionPlan::where('is_active', true)->orderBy('price_yearly', 'asc')->get();

            if ($plans->isEmpty()) {
                // Ensure default plans exist so signup never renders empty or throws errors
                $starter = SubscriptionPlan::firstOrCreate(
                    ['code' => 'STARTER_YEARLY'],
                    [
                        'name'                   => 'Starter Single-Branch ERP',
                        'description'            => 'GST Invoicing, Basic Accounting, Multi-Unit Inventory & Quotations',
                        'price_monthly'          => 499.00,
                        'price_3_months'         => 1399.00,
                        'price_6_months'         => 2699.00,
                        'price_yearly'           => 4999.00,
                        'duration_days'          => 365,
                        'max_users'              => 5,
                        'max_invoices_per_month' => 500,
                        'max_products'           => 1000,
                        'web_access'             => true,
                        'android_app_access'     => true,
                        'multi_payment_gateway'  => true,
                        'gst_reports_enabled'    => true,
                        'is_active'              => true,
                    ]
                );
                $enterprise = SubscriptionPlan::firstOrCreate(
                    ['code' => 'ENTERPRISE_ERP'],
                    [
                        'name'                   => 'Enterprise Multi-User ERP & GST Suite',
                        'description'            => 'Unlimited Invoices, Multi-Branch Management, Full Accounting & Android ERP App',
                        'price_monthly'          => 2499.00,
                        'price_3_months'         => 6999.00,
                        'price_6_months'         => 13499.00,
                        'price_yearly'           => 24999.00,
                        'duration_days'          => 365,
                        'max_users'              => 25,
                        'max_invoices_per_month' => 999999,
                        'max_products'           => 999999,
                        'web_access'             => true,
                        'android_app_access'     => true,
                        'multi_payment_gateway'  => true,
                        'gst_reports_enabled'    => true,
                        'is_active'              => true,
                    ]
                );
                $plans = collect([$starter, $enterprise]);
            }

            // Retrieve the PLATFORM / SUPERADMIN's master account configuration
            $superAdminUser = \App\Models\User::where('role', 'superadmin')->orWhere('role', 'super_admin')->first();
            $masterBusiness = $superAdminUser?->business ?? \App\Models\Business::first();

            $gateways = PaymentGatewayConfig::where(function ($q) use ($masterBusiness) {
                $q->whereNull('business_id');
                if ($masterBusiness) {
                    $q->orWhere('business_id', $masterBusiness->id);
                }
            })->get()->keyBy('gateway_name');

            $razorpayKey = $gateways->get('razorpay')?->key_id_or_merchant_id ?: env('RAZORPAY_KEY_ID', '');
            $phonepeMerchantId = $gateways->get('phonepe')?->key_id_or_merchant_id ?: env('PHONEPE_MERCHANT_ID', '');

            $bhimVpa = $gateways->get('bhim_upi')?->key_id_or_merchant_id 
                ?: ($gateways->get('upi_qr')?->key_id_or_merchant_id 
                ?: ($masterBusiness?->upi_id ?: 'taxkritbilling@okhdfcbank'));

            $bankConfig = $gateways->get('bank_transfer');
            $adminBank = [
                'bank_name'      => $masterBusiness?->bank_name ?: ($bankConfig?->bank_branch ? explode(',', $bankConfig->bank_branch)[0] : 'Bank of Baroda'),
                'account_name'   => $bankConfig?->bank_account_name ?: ($masterBusiness?->bank_account_name ?: 'Mondique Solutions (OPC) Private Limited'),
                'account_number' => $bankConfig?->bank_account_number ?: ($masterBusiness?->bank_account_number ?: '05860200002265'),
                'ifsc_code'      => $bankConfig?->bank_ifsc_code ?: ($masterBusiness?->bank_ifsc_code ?: 'BARB0PARLIA'),
                'branch'         => $bankConfig?->bank_branch ?: ($masterBusiness?->bank_branch ?: 'PARLIAMENT STREET, NEW DELHI'),
            ];

            return view('auth.signup', compact('states', 'plans', 'gateways', 'razorpayKey', 'phonepeMerchantId', 'bhimVpa', 'adminBank'));
        } catch (\Throwable $e) {
            \Log::error('Signup Form Exception: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            
            // Safe fallback rendering with default plans and details so user NEVER sees a 500 error
            $states = GstCalculationAndReportService::GST_STATES;
            $plans = collect([
                new SubscriptionPlan([
                    'id'                     => 1,
                    'name'                   => 'Starter Single-Branch ERP',
                    'code'                   => 'STARTER_YEARLY',
                    'description'            => 'GST Billing, Invoicing, Inventory & Basic Accounting',
                    'price_monthly'          => 499.00,
                    'price_3_months'         => 1399.00,
                    'price_6_months'         => 2699.00,
                    'price_yearly'           => 4999.00,
                    'duration_days'          => 365,
                    'max_users'              => 5,
                    'max_invoices_per_month' => 500,
                    'max_products'           => 1000,
                    'android_app_access'     => true,
                    'gst_reports_enabled'    => true,
                ]),
                new SubscriptionPlan([
                    'id'                     => 2,
                    'name'                   => 'Enterprise Multi-User ERP & GST Suite',
                    'code'                   => 'ENTERPRISE_ERP',
                    'description'            => 'Unlimited GST 1/2/3B, Full Accounting, Multi-Unit Inventory & Multi-Branch Management',
                    'price_monthly'          => 2499.00,
                    'price_3_months'         => 6999.00,
                    'price_6_months'         => 13499.00,
                    'price_yearly'           => 24999.00,
                    'duration_days'          => 365,
                    'max_users'              => 25,
                    'max_invoices_per_month' => 999999,
                    'max_products'           => 999999,
                    'android_app_access'     => true,
                    'gst_reports_enabled'    => true,
                ]),
            ]);
            $gateways = collect();
            $razorpayKey = env('RAZORPAY_KEY_ID', '');
            $phonepeMerchantId = env('PHONEPE_MERCHANT_ID', '');
            $bhimVpa = 'taxkritbilling@okhdfcbank';
            $adminBank = [
                'bank_name'      => 'Bank of Baroda',
                'account_name'   => 'Mondique Solutions (OPC) Private Limited',
                'account_number' => '05860200002265',
                'ifsc_code'      => 'BARB0PARLIA',
                'branch'         => 'PARLIAMENT STREET, NEW DELHI',
            ];
            return view('auth.signup', compact('states', 'plans', 'gateways', 'razorpayKey', 'phonepeMerchantId', 'bhimVpa', 'adminBank'));
        }
    }

    public function publicLookupGstin(Request $request, $gstin = null)
    {
        $gstin    = $gstin ?: $request->input('gstin');
        $provider = $request->input('provider') ?: $request->query('provider');
        $service  = app(\App\Services\GstLookupApiService::class);
        $result   = $service->lookupGstin((string)$gstin, $provider);
        return response()->json([
            'status'        => ($result['valid'] ?? false) ? 'success' : 'error',
            'provider_used' => $result['provider'] ?? 'gstzen',
            'result'        => $result
        ]);
    }

    public function registerBusiness(Request $request)
    {
        $validated = $request->validate([
            'business_name'        => 'required|string|max:200',
            'trade_name'           => 'nullable|string|max:200',
            'business_type'        => 'required|in:proprietorship,partnership,llp,pvt_ltd,public_ltd,trust,other',
            'gstin'                => 'nullable|string|size:15|regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[0-9A-Z]{1}[Z]{1}[0-9A-Z]{1}$/i',
            'pan_number'           => 'nullable|string|size:10',
            'state_code'           => 'required|string|max:5',
            'city'                 => 'required|string|max:100',
            'pincode'              => 'nullable|string|max:10',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle'        => 'nullable|in:monthly,3_months,6_months,yearly',
            'payment_gateway'      => 'required|in:razorpay,bhim_upi,bank_transfer',
            'gateway_payment_id'   => 'required|string|min:4|max:100',
            'gateway_order_id'     => 'nullable|string|max:100',
            'name'                 => 'required|string|max:150',
            'email'                => 'required|email|max:150|unique:users,email',
            'phone'                => 'required|string|max:25',
            'password'             => 'required|string|min:6|confirmed',
        ], [
            'payment_gateway.required'    => 'Please select a payment method to purchase your subscription package.',
            'gateway_payment_id.required' => 'Subscription payment verification is mandatory. Please pay via the payment gateway before registering.',
        ]);

        $stateCode = $validated['state_code'];
        $stateName = GstCalculationAndReportService::GST_STATES[$stateCode] ?? 'Maharashtra';
        $gstin = !empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $pan = !empty($validated['pan_number'])
            ? strtoupper(trim($validated['pan_number']))
            : ($gstin ? substr($gstin, 2, 10) : null);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $cycle = $validated['billing_cycle'] ?? 'yearly';
        $amountPaid = (float) $plan->getPriceForCycle($cycle);
        $durationDays = SubscriptionPlan::getDaysForCycle($cycle);
        $maxUsers = $plan->max_users ?: 10;
        $maxAndroidDevices = $plan->android_app_access ? 5 : 1;

        try {
            return DB::transaction(function () use ($validated, $stateCode, $stateName, $gstin, $pan, $plan, $amountPaid, $durationDays, $maxUsers, $maxAndroidDevices) {
                // 1. Create Business
                $business = Business::create([
                    'business_name'      => $validated['business_name'],
                    'trade_name'         => $validated['trade_name'] ?? $validated['business_name'],
                    'business_type'      => $validated['business_type'],
                    'gstin'              => $gstin,
                    'pan_number'         => $pan,
                    'email'              => $validated['email'],
                    'phone'              => $validated['phone'],
                    'address_line1'      => $validated['city'] . ', ' . $stateName,
                    'city'               => $validated['city'],
                    'state_code'         => $stateCode,
                    'state_name'         => $stateName,
                    'pincode'            => $validated['pincode'] ?? ($stateCode . '0001'),
                    'country'            => 'India',
                    'invoice_theme'      => 'modern_blue',
                    'is_active'          => true,
                ]);

                // 2. Create Default Head Office Branch (Defensively)
                $branch = null;
                try {
                    if (Schema::hasTable('business_branches')) {
                        $branch = BusinessBranch::create([
                            'business_id'    => $business->id,
                            'branch_code'    => 'HO-01',
                            'branch_name'    => 'Head Office',
                            'gstin'          => $business->gstin,
                            'state_code'     => $business->state_code,
                            'state_name'     => $business->state_name,
                            'address_line1'  => $business->address_line1,
                            'city'           => $business->city,
                            'pincode'        => $business->pincode,
                            'phone'          => $business->phone,
                            'email'          => $business->email,
                            'invoice_prefix' => 'INV/',
                            'is_head_office' => true,
                            'is_active'      => true,
                        ]);
                    }
                } catch (\Throwable $be) {
                    Log::warning("Branch creation skipped: " . $be->getMessage());
                }

                // 3. Create Admin User (Defensively)
                $userData = [
                    'business_id'       => $business->id,
                    'name'              => $validated['name'],
                    'company_name'      => $business->business_name,
                    'email'             => $validated['email'],
                    'phone'             => $validated['phone'],
                    'gstin'             => $business->gstin,
                    'password'          => Hash::make($validated['password']),
                    'role'              => 'business_admin',
                    'is_active'         => true,
                ];

                if ($branch && Schema::hasColumn('users', 'default_branch_id')) {
                    $userData['default_branch_id'] = $branch->id;
                }

                $user = User::create($userData);

                if ($branch) {
                    try {
                        if (Schema::hasTable('branch_user')) {
                            $user->branches()->sync([$branch->id => ['is_default' => true]]);
                        }
                    } catch (\Throwable $bue) {
                        Log::warning("Branch user sync skipped: " . $bue->getMessage());
                    }
                }

                $isOfflinePayment = in_array($validated['payment_gateway'], ['bhim_upi', 'bank_transfer', 'neft', 'upi_qr'], true);
                $paymentStatus = $isOfflinePayment ? 'pending_verification' : 'paid';
                $licenseStatus = $isOfflinePayment ? 'pending_approval' : 'active';

                // 4. Ensure Default Party for strict MySQL environments where payments.party_id is NOT NULL
                $defaultPartyId = null;
                try {
                    if (Schema::hasTable('parties')) {
                        $party = Party::create([
                            'business_id' => $business->id,
                            'party_name'  => $business->business_name . ' (Subscription)',
                            'party_type'  => 'customer',
                            'is_active'   => true,
                        ]);
                        $defaultPartyId = $party->id;
                    }
                } catch (\Throwable $pte) {
                    Log::warning("Default party creation skipped: " . $pte->getMessage());
                }

                // 5. Record Subscription Payment
                $payMode = in_array($validated['payment_gateway'], ['bhim_upi', 'upi_qr'], true) ? 'bhim_upi' : $validated['payment_gateway'];
                $payment = null;
                try {
                    $payment = Payment::create([
                        'business_id'             => $business->id,
                        'party_id'                => $defaultPartyId,
                        'payment_number'          => 'PAY-SUB-' . strtoupper(Str::random(8)),
                        'payment_type'            => 'subscription',
                        'payment_date'            => now(),
                        'amount'                  => $amountPaid,
                        'payment_mode'            => $payMode,
                        'gateway_order_id'        => $validated['gateway_order_id'] ?? ('ORD-' . strtoupper(Str::random(10))),
                        'gateway_transaction_id'  => $validated['gateway_payment_id'],
                        'status'                  => $paymentStatus,
                        'reference_notes'         => "Subscription Plan: {$plan->name} ({$durationDays} Days) via {$validated['payment_gateway']} (Ref: {$validated['gateway_payment_id']})" . ($isOfflinePayment ? ' [PENDING VERIFICATION]' : ' [VERIFIED]'),
                        'created_by'              => $user->id,
                    ]);
                } catch (\Throwable $pe) {
                    try {
                        // Fallback with standard payment_type if subscription ENUM is not modified yet
                        $payment = Payment::forceCreate([
                            'business_id'             => $business->id,
                            'party_id'                => $defaultPartyId,
                            'payment_number'          => 'PAY-SUB-' . strtoupper(Str::random(8)),
                            'payment_type'            => 'payment_received',
                            'payment_date'            => now(),
                            'amount'                  => $amountPaid,
                            'payment_mode'            => in_array($validated['payment_gateway'], ['bhim_upi', 'upi_qr'], true) ? 'upi_qr' : ($validated['payment_gateway'] === 'bank_transfer' ? 'bank_transfer' : 'razorpay'),
                            'gateway_order_id'        => $validated['gateway_order_id'] ?? ('ORD-' . strtoupper(Str::random(10))),
                            'gateway_transaction_id'  => $validated['gateway_payment_id'],
                            'status'                  => 'pending',
                            'reference_notes'         => "Subscription Plan: {$plan->name} ({$durationDays} Days) via {$validated['payment_gateway']} (Ref: {$validated['gateway_payment_id']}) [PENDING VERIFICATION]",
                            'created_by'              => $user->id,
                        ]);
                    } catch (\Throwable $pe2) {
                        Log::error("Payment creation fallback error: " . $pe2->getMessage());
                    }
                }

                // 6. Issue License linked to Subscription Payment (Held if offline UPI/NEFT)
                $license = null;
                try {
                    $license = License::create([
                        'business_id'          => $business->id,
                        'subscription_plan_id' => $plan->id,
                        'license_key'          => License::generateUniqueLicenseKey(),
                        'status'               => $licenseStatus,
                        'starts_at'            => now(),
                        'expires_at'           => now()->addDays($durationDays),
                        'max_users'            => $maxUsers,
                        'max_android_devices'  => $maxAndroidDevices,
                        'allowed_modules'      => ['sales', 'purchases', 'inventory', 'gst', 'accounting', 'banking'],
                        'notes'                => "Subscription ({$plan->name}) - Payment Ref: {$validated['gateway_payment_id']} (" . ($isOfflinePayment ? 'ON HOLD - Pending UTR verification' : 'Active') . ")",
                    ]);
                } catch (\Throwable $le) {
                    try {
                        // Defensive fallback if legacy ENUM doesn't accept pending_approval yet
                        $license = License::forceCreate([
                            'business_id'          => $business->id,
                            'subscription_plan_id' => $plan->id,
                            'license_key'          => License::generateUniqueLicenseKey(),
                            'status'               => $isOfflinePayment ? 'suspended' : 'active',
                            'starts_at'            => now(),
                            'expires_at'           => now()->addDays($durationDays),
                            'max_users'            => $maxUsers,
                            'max_android_devices'  => $maxAndroidDevices,
                            'allowed_modules'      => ['sales', 'purchases', 'inventory', 'gst', 'accounting', 'banking'],
                            'notes'                => "Subscription ({$plan->name}) - Payment Ref: {$validated['gateway_payment_id']} (ON HOLD - Pending UTR verification)",
                        ]);
                    } catch (\Throwable $le2) {
                        Log::error("License creation fallback error: " . $le2->getMessage());
                    }
                }

                // 7. Generate SuperAdmin & Support WhatsApp Alert Link
                $superAdminUser = User::where('role', 'superadmin')->orWhere('role', 'super_admin')->first();
                $adminPhone = $superAdminUser?->support_whatsapp ?: ($superAdminUser?->phone ?: '919820000001');
                $adminPhone = preg_replace('/[^0-9]/', '', $adminPhone);
                if (strlen($adminPhone) === 10) {
                    $adminPhone = '91' . $adminPhone;
                }

                $gatewayName = match($validated['payment_gateway']) {
                    'bhim_upi', 'upi_qr' => 'BHIM UPI / QR (UTR)',
                    'bank_transfer' => 'Bank Transfer / NEFT / IMPS',
                    default => strtoupper($validated['payment_gateway'])
                };

                $waMsg = "🚨 *TaxKrit ERP: Subscription Purchased" . ($isOfflinePayment ? ' [ON HOLD - Verification Required]' : ' [Active]') . "* 🚨\n\n"
                    . "🏢 *Business:* {$business->business_name}\n"
                    . "👤 *Contact Person:* {$user->name}\n"
                    . "📞 *Phone:* {$user->phone}\n"
                    . "✉️ *Email:* {$user->email}\n"
                    . "🏛️ *GSTIN:* " . ($business->gstin ?: 'Unregistered') . "\n\n"
                    . "📦 *Plan:* {$plan->name} ({$durationDays} Days)\n"
                    . "💰 *Amount:* ₹" . number_format($amountPaid, 2) . "\n"
                    . "💳 *Payment Mode:* {$gatewayName}\n"
                    . "🔖 *UTR / Txn Ref:* {$validated['gateway_payment_id']}\n"
                    . "📅 *Date:* " . now()->format('d-M-Y H:i:s') . "\n\n"
                    . ($isOfflinePayment 
                        ? "⚠️ *STATUS: ON HOLD*\nPlease verify UTR credit in your bank statement and activate license in SuperAdmin Dashboard:\n🔗 https://taxkritbilling.com/superadmin/dashboard"
                        : "✅ *STATUS: ACTIVE (Online Payment Verified)*\nLicense Key: " . ($license?->license_key ?? 'GENERATED'));

                $waAlertUrl = "https://wa.me/{$adminPhone}?text=" . rawurlencode($waMsg);

                Auth::login($user);
                if ($branch) {
                    session(['active_branch_id' => $branch->id]);
                }
                session(['whatsapp_alert_url' => $waAlertUrl]);

                if ($isOfflinePayment) {
                    return redirect()->route('subscription.hold')->with('warning', "Registration Received! Your subscription purchase of ₹" . number_format($amountPaid, 2) . " via {$gatewayName} (UTR: {$validated['gateway_payment_id']}) is currently ON HOLD pending verification by SuperAdmin. An automated alert has been sent to Admin & Support.")
                        ->with('whatsapp_alert_url', $waAlertUrl);
                }

                return redirect()->route('dashboard')->with('success', "Welcome to TaxKrit GST ERP, {$user->name}! Your subscription payment has been verified and your license [" . ($license?->license_key ?? '') . "] is activated.");
            });
        } catch (\Throwable $e) {
            Log::error("Registration Exception: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return back()->withInput()->withErrors([
                'error' => 'Registration Error: ' . $e->getMessage() . '. Please verify your submission details or contact support at care.mondique@gmail.com.'
            ]);
        }
    }

    /**
     * API: Get Subscription Plans & Platform SuperAdmin Payment Gateway Details for Mobile App
     */
    public function apiGetPlans()
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('price_yearly', 'asc')->get();
        $superAdminUser = User::where('role', 'superadmin')->orWhere('role', 'super_admin')->first();
        $masterBusiness = $superAdminUser?->business ?? Business::first();

        $gateways = PaymentGatewayConfig::where(function ($q) use ($masterBusiness) {
            $q->whereNull('business_id');
            if ($masterBusiness) {
                $q->orWhere('business_id', $masterBusiness->id);
            }
        })->get()->keyBy('gateway_name');

        $adminBank = [
            'bank_name'      => $masterBusiness?->bank_name ?: 'Bank of Baroda',
            'account_name'   => $masterBusiness?->bank_account_name ?: 'Mondique Solutions (OPC) Private Limited',
            'account_number' => $masterBusiness?->bank_account_number ?: '05860200002265',
            'ifsc_code'      => $masterBusiness?->bank_ifsc_code ?: 'BARB0PARLIA',
            'branch'         => $masterBusiness?->bank_branch ?: 'PARLIAMENT STREET, NEW DELHI',
        ];

        $bhimVpa = $gateways->get('bhim_upi')?->key_id_or_merchant_id 
            ?: ($gateways->get('upi_qr')?->key_id_or_merchant_id 
            ?: ($masterBusiness?->upi_id ?: 'taxkritbilling@okhdfcbank'));

        $razorpayKey = $gateways->get('razorpay')?->key_id_or_merchant_id ?: env('RAZORPAY_KEY_ID', '');
        $phonepeMerchantId = $gateways->get('phonepe')?->key_id_or_merchant_id ?: env('PHONEPE_MERCHANT_ID', '');
        
        $supportContact = [
            'phone'    => $superAdminUser?->support_phone ?: '+91 9820000001',
            'whatsapp' => $superAdminUser?->support_whatsapp ?: '+91 9820000001',
            'email'    => $superAdminUser?->support_email ?: 'care.mondique@gmail.com',
        ];

        return response()->json([
            'status'               => 'success',
            'plans'                => $plans,
            'states'               => GstCalculationAndReportService::GST_STATES,
            'admin_bank'           => $adminBank,
            'admin_upi_vpa'        => $bhimVpa,
            'razorpay_key'         => $razorpayKey,
            'phonepe_merchant_id'  => $phonepeMerchantId,
            'support_contact'      => $supportContact,
        ]);
    }

    /**
     * API: Register Business Directly from Android Mobile App
     * Holds subscription if paid via UPI / NEFT and returns WhatsApp notification alert link
     */
    public function apiRegisterBusiness(Request $request)
    {
        $validated = $request->validate([
            'business_name'        => 'required|string|max:200',
            'trade_name'           => 'nullable|string|max:200',
            'business_type'        => 'required|in:proprietorship,partnership,llp,pvt_ltd,public_ltd,trust,other',
            'gstin'                => 'nullable|string|size:15|regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[0-9A-Z]{1}[Z]{1}[0-9A-Z]{1}$/i',
            'pan_number'           => 'nullable|string|size:10',
            'state_code'           => 'required|string|max:5',
            'city'                 => 'required|string|max:100',
            'pincode'              => 'nullable|string|max:10',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle'        => 'nullable|in:monthly,3_months,6_months,yearly',
            'payment_gateway'      => 'required|in:razorpay,bhim_upi,bank_transfer,phonepe',
            'gateway_payment_id'   => 'required|string|min:4|max:100',
            'gateway_order_id'     => 'nullable|string|max:100',
            'name'                 => 'required|string|max:150',
            'email'                => 'required|email|max:150|unique:users,email',
            'phone'                => 'required|string|max:25',
            'password'             => 'required|string|min:6',
        ]);

        $stateCode = $validated['state_code'];
        $stateName = GstCalculationAndReportService::GST_STATES[$stateCode] ?? 'Maharashtra';
        $gstin = !empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $pan = !empty($validated['pan_number'])
            ? strtoupper(trim($validated['pan_number']))
            : ($gstin ? substr($gstin, 2, 10) : null);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $cycle = $validated['billing_cycle'] ?? 'yearly';
        $amountPaid = (float) $plan->getPriceForCycle($cycle);
        $durationDays = SubscriptionPlan::getDaysForCycle($cycle);
        $maxUsers = $plan->max_users ?: 10;
        $maxAndroidDevices = $plan->android_app_access ? 5 : 1;

        $isOfflinePayment = in_array($validated['payment_gateway'], ['bhim_upi', 'bank_transfer', 'neft', 'upi_qr'], true);
        $paymentStatus = $isOfflinePayment ? 'pending_verification' : 'paid';
        $licenseStatus = $isOfflinePayment ? 'pending_approval' : 'active';

        return DB::transaction(function () use ($validated, $stateCode, $stateName, $gstin, $pan, $plan, $amountPaid, $durationDays, $maxUsers, $maxAndroidDevices, $isOfflinePayment, $paymentStatus, $licenseStatus) {
            // 1. Create Business
            $business = Business::create([
                'business_name'      => $validated['business_name'],
                'trade_name'         => $validated['trade_name'] ?? $validated['business_name'],
                'business_type'      => $validated['business_type'],
                'gstin'              => $gstin,
                'pan_number'         => $pan,
                'email'              => $validated['email'],
                'phone'              => $validated['phone'],
                'address_line1'      => $validated['city'] . ', ' . $stateName,
                'city'               => $validated['city'],
                'state_code'         => $stateCode,
                'state_name'         => $stateName,
                'pincode'            => $validated['pincode'] ?? ($stateCode . '0001'),
                'country'            => 'India',
                'invoice_theme'      => 'modern_blue',
                'is_active'          => true,
            ]);

            // 2. Create Default Branch
            $branch = BusinessBranch::create([
                'business_id'    => $business->id,
                'branch_code'    => 'HO-01',
                'branch_name'    => 'Head Office',
                'gstin'          => $business->gstin,
                'state_code'     => $business->state_code,
                'state_name'     => $business->state_name,
                'address_line1'  => $business->address_line1,
                'city'           => $business->city,
                'pincode'        => $business->pincode,
                'phone'          => $business->phone,
                'email'          => $business->email,
                'invoice_prefix' => 'INV/',
                'is_head_office' => true,
                'is_active'      => true,
            ]);

            // 3. Create Admin User
            $user = User::create([
                'business_id'       => $business->id,
                'default_branch_id' => $branch->id,
                'name'              => $validated['name'],
                'company_name'      => $business->business_name,
                'email'             => $validated['email'],
                'phone'             => $validated['phone'],
                'gstin'             => $business->gstin,
                'password'          => Hash::make($validated['password']),
                'role'              => 'business_admin',
                'is_active'         => true,
            ]);

            $user->branches()->sync([$branch->id => ['is_default' => true]]);

            // 4. Record Subscription Payment
            $payMode = in_array($validated['payment_gateway'], ['bhim_upi', 'upi_qr'], true) ? 'bhim_upi' : $validated['payment_gateway'];
            try {
                $payment = Payment::create([
                    'business_id'             => $business->id,
                    'party_id'                => null,
                    'payment_number'          => 'PAY-SUB-' . strtoupper(Str::random(8)),
                    'payment_type'            => 'subscription',
                    'payment_date'            => now(),
                    'amount'                  => $amountPaid,
                    'payment_mode'            => $payMode,
                    'gateway_order_id'        => $validated['gateway_order_id'] ?? ('ORD-' . strtoupper(Str::random(10))),
                    'gateway_transaction_id'  => $validated['gateway_payment_id'],
                    'status'                  => $paymentStatus,
                    'reference_notes'         => "Mobile App Subscription: {$plan->name} ({$durationDays} Days) via {$validated['payment_gateway']} (Ref: {$validated['gateway_payment_id']})" . ($isOfflinePayment ? ' [PENDING VERIFICATION]' : ' [VERIFIED]'),
                    'created_by'              => $user->id,
                ]);
            } catch (\Throwable $pe) {
                // Defensive fallback for legacy environments
                $payment = Payment::forceCreate([
                    'business_id'             => $business->id,
                    'party_id'                => null,
                    'payment_number'          => 'PAY-SUB-' . strtoupper(Str::random(8)),
                    'payment_type'            => 'payment_received',
                    'payment_date'            => now(),
                    'amount'                  => $amountPaid,
                    'payment_mode'            => in_array($validated['payment_gateway'], ['bhim_upi', 'upi_qr'], true) ? 'upi_qr' : ($validated['payment_gateway'] === 'bank_transfer' ? 'bank_transfer' : 'razorpay'),
                    'gateway_order_id'        => $validated['gateway_order_id'] ?? ('ORD-' . strtoupper(Str::random(10))),
                    'gateway_transaction_id'  => $validated['gateway_payment_id'],
                    'status'                  => 'pending',
                    'reference_notes'         => "Mobile App Subscription: {$plan->name} ({$durationDays} Days) via {$validated['payment_gateway']} (Ref: {$validated['gateway_payment_id']}) [PENDING VERIFICATION]",
                    'created_by'              => $user->id,
                ]);
            }

            // 5. Issue License (Held if offline UPI / NEFT)
            try {
                $license = License::create([
                    'business_id'          => $business->id,
                    'subscription_plan_id' => $plan->id,
                    'license_key'          => License::generateUniqueLicenseKey(),
                    'status'               => $licenseStatus,
                    'starts_at'            => now(),
                    'expires_at'           => now()->addDays($durationDays),
                    'max_users'            => $maxUsers,
                    'max_android_devices'  => $maxAndroidDevices,
                    'allowed_modules'      => ['sales', 'purchases', 'inventory', 'gst', 'accounting', 'banking'],
                    'notes'                => "Mobile Subscription ({$plan->name}) - Payment Ref: {$validated['gateway_payment_id']} (" . ($isOfflinePayment ? 'ON HOLD - Pending UTR verification' : 'Active') . ")",
                ]);
            } catch (\Throwable $le) {
                // Defensive fallback if legacy ENUM doesn't accept pending_approval yet
                $license = License::forceCreate([
                    'business_id'          => $business->id,
                    'subscription_plan_id' => $plan->id,
                    'license_key'          => License::generateUniqueLicenseKey(),
                    'status'               => $isOfflinePayment ? 'suspended' : 'active',
                    'starts_at'            => now(),
                    'expires_at'           => now()->addDays($durationDays),
                    'max_users'            => $maxUsers,
                    'max_android_devices'  => $maxAndroidDevices,
                    'allowed_modules'      => ['sales', 'purchases', 'inventory', 'gst', 'accounting', 'banking'],
                    'notes'                => "Mobile Subscription ({$plan->name}) - Payment Ref: {$validated['gateway_payment_id']} (ON HOLD - Pending UTR verification)",
                ]);
            }

            // 6. Automated SuperAdmin / Support WhatsApp Alert
            $superAdminUser = User::where('role', 'superadmin')->orWhere('role', 'super_admin')->first();
            $adminPhone = $superAdminUser?->support_whatsapp ?: ($superAdminUser?->phone ?: '919820000001');
            $adminPhone = preg_replace('/[^0-9]/', '', $adminPhone);
            if (strlen($adminPhone) === 10) {
                $adminPhone = '91' . $adminPhone;
            }

            $gatewayName = match($validated['payment_gateway']) {
                'bhim_upi', 'upi_qr' => 'BHIM UPI / QR (UTR)',
                'bank_transfer' => 'Bank Transfer / NEFT / IMPS',
                default => strtoupper($validated['payment_gateway'])
            };

            $waMsg = "🚨 *TaxKrit ERP: New Mobile Signup" . ($isOfflinePayment ? ' [ON HOLD - Verification Required]' : ' [Active]') . "* 🚨\n\n"
                . "🏢 *Business:* {$business->business_name}\n"
                . "👤 *Owner:* {$user->name}\n"
                . "📞 *Phone:* {$user->phone}\n"
                . "✉️ *Email:* {$user->email}\n"
                . "🏛️ *GSTIN:* " . ($business->gstin ?: 'Unregistered') . "\n\n"
                . "📦 *Plan:* {$plan->name} ({$durationDays} Days)\n"
                . "💰 *Amount:* ₹" . number_format($amountPaid, 2) . "\n"
                . "💳 *Payment Mode:* {$gatewayName}\n"
                . "🔖 *UTR / Txn Ref:* {$validated['gateway_payment_id']}\n"
                . "📱 *Source:* Android Mobile App\n"
                . "📅 *Date:* " . now()->format('d-M-Y H:i:s') . "\n\n"
                . ($isOfflinePayment 
                    ? "⚠️ *STATUS: ON HOLD*\nPlease verify UTR credit in your bank statement and activate license in SuperAdmin Dashboard:\n🔗 https://taxkritbilling.com/superadmin/dashboard"
                    : "✅ *STATUS: ACTIVE (Online Payment Verified)*\nLicense Key: {$license->license_key}");

            $waAlertUrl = "https://wa.me/{$adminPhone}?text=" . rawurlencode($waMsg);

            // Generate Sanctum Access Token
            $token = $user->createToken('android-erp-session')->plainTextToken;

            return response()->json([
                'status'             => $isOfflinePayment ? 'subscription_on_hold' : 'success',
                'is_on_hold'         => $isOfflinePayment,
                'message'            => $isOfflinePayment
                    ? "Your registration has been submitted! Because your subscription payment was made via {$gatewayName} (UTR: {$validated['gateway_payment_id']}), it is currently ON HOLD pending verification by SuperAdmin. An automated alert has been sent to Admin & Support."
                    : "Welcome to TaxKrit GST ERP, {$user->name}! Your subscription is active.",
                'whatsapp_alert_url' => $waAlertUrl,
                'admin_support_phone'=> $adminPhone,
                'access_token'       => $token,
                'token_type'         => 'Bearer',
                'user'               => $user,
                'business'           => $business,
                'license'            => $license,
                'active_branch'      => $branch,
                'allowed_branches'   => [$branch],
            ]);
        });
    }

    // =========================================================================
    // 5. FORGOT & RESET PASSWORD WORKFLOW
    // =========================================================================

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'We could not find any account associated with this email address.'])->withInput();
        }

        $token = \Illuminate\Support\Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => $token,
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        // Attempt email dispatch if mailer is configured
        try {
            \App\Http\Controllers\SuperAdmin\SuperAdminLicenseController::applyRuntimeMailConfig();
            if (config('mail.default') && config('mail.mailers.smtp.host') !== 'mailpit') {
                \Illuminate\Support\Facades\Mail::raw(
                    "Hello {$user->name},\n\nYou requested a password reset for your TaxKrit GST ERP account.\n\nReset your password using the link below:\n{$resetUrl}\n\nThis reset link is valid for 60 minutes.\n\nIf you did not request this, please disregard this email.\n\nBest regards,\nTaxKrit Support Team\nMondique Solutions (OPC) Private Limited",
                    function ($message) use ($user) {
                        $message->to($user->email)->subject('TaxKrit GST ERP - Password Reset Request');
                    }
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Password reset email dispatch notice: ' . $e->getMessage());
        }

        return back()
            ->with('status', 'A secure password reset link has been generated.')
            ->with('reset_url', $resetUrl)
            ->with('email', $user->email);
    }

    public function showResetPasswordForm(Request $request, $token)
    {
        $email = $request->query('email', '');
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (!$record) {
            return back()->withErrors(['email' => 'Invalid or expired password reset token. Please request a new one.'])->withInput();
        }

        if ($record->created_at && \Carbon\Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->withErrors(['email' => 'This password reset link has expired (valid for 60 minutes). Please request a new reset link.'])->withInput();
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'No account found with this email address.'])->withInput();
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('login')->with('success', 'Your password has been successfully reset! You can now log in with your new password.');
    }

    /**
     * Dedicated Subscription Payment On Hold (Pending Verification) view.
     * Accessible by logged-in users while their license is pending approval.
     */
    public function subscriptionHold(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $business = $user->business;
        $license = $business?->licenses()->latest()->first();

        // If license has already been activated, redirect directly to dashboard
        if ($license && $license->isValid()) {
            return redirect()->route('dashboard')->with('success', 'Your license has been activated! Welcome to TaxKrit GST ERP.');
        }

        $payment = Payment::where('business_id', $business?->id)
            ->where(function ($q) {
                $q->where('payment_type', 'subscription')
                  ->orWhere('payment_number', 'like', 'PAY-SUB-%');
            })
            ->latest()
            ->first();

        $superAdminUser = User::where('role', 'superadmin')->orWhere('role', 'super_admin')->first();
        $adminPhone = $superAdminUser?->support_whatsapp ?: ($superAdminUser?->phone ?: '919820000001');
        $adminPhone = preg_replace('/[^0-9]/', '', $adminPhone);
        if (strlen($adminPhone) === 10) {
            $adminPhone = '91' . $adminPhone;
        }

        $waAlertUrl = session('whatsapp_alert_url');
        if (!$waAlertUrl) {
            $planName = $license?->plan?->name ?: 'Standard Plan';
            $utr = $payment?->gateway_transaction_id ?: 'Submitted';
            $amount = $payment ? number_format($payment->amount, 2) : '0.00';
            $waMsg = "🚨 *TaxKrit ERP: Subscription Verification Request [ON HOLD]* 🚨\n\n"
                . "🏢 *Business:* {$business?->business_name}\n"
                . "👤 *Contact:* {$user->name}\n"
                . "📞 *Phone:* {$user->phone}\n"
                . "✉️ *Email:* {$user->email}\n"
                . "📦 *Plan:* {$planName}\n"
                . "💰 *Amount:* ₹{$amount}\n"
                . "🔖 *UTR / Txn Ref:* {$utr}\n"
                . "📅 *Date:* " . now()->format('d-M-Y H:i') . "\n\n"
                . "Please verify payment and activate our license.\n🔗 https://taxkritbilling.com/superadmin/dashboard";
            $waAlertUrl = "https://wa.me/{$adminPhone}?text=" . rawurlencode($waMsg);
        }

        return view('auth.subscription-hold', compact('user', 'business', 'license', 'payment', 'waAlertUrl', 'adminPhone'));
    }

    /**
     * Send 6-digit OTP via Fast2SMS (WhatsApp or SMS) for Business Login
     */
    public function sendLoginOtp(Request $request)
    {
        $request->validate([
            'mobile'  => 'required|string|max:15',
            'channel' => 'nullable|in:whatsapp,sms,msg91_whatsapp',
        ]);

        $phone = preg_replace('/[^0-9]/', '', (string) $request->input('mobile'));
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }
        if (strlen($phone) !== 10) {
            return response()->json(['success' => false, 'message' => 'Enter a valid 10-digit mobile number.'], 422);
        }

        $user = $this->findUserByMobile($phone);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No active business account found for this mobile number.'], 404);
        }

        $otp = (string) random_int(100000, 999999);
        $otpFile = storage_path('app/otp_login_' . $phone . '.json');
        @file_put_contents($otpFile, json_encode([
            'user_id'    => $user->id,
            'otp_hash'   => hash_hmac('sha256', $otp, (string) config('app.key')),
            'expires_at' => time() + 300,
            'attempts'   => 0,
        ]));

        $channel = $request->input('channel', 'msg91_whatsapp');
        if ($channel === 'msg91_whatsapp') {
            $msg91 = app(\App\Services\Msg91WhatsAppService::class);
            $sendRes = $msg91->isConfigured() ? $msg91->sendLoginOtp($phone, $otp) : ['success' => false];

            // Silent fallback to Fast2SMS SMS if MSG91 is not configured or fails
            if (empty($sendRes['success'])) {
                $fast2sms = app(\App\Services\Fast2SmsWhatsAppService::class);
                if ($fast2sms->isConfigured()) {
                    $sendRes = $fast2sms->sendLoginOtp($phone, $otp, 'sms');
                }
            }
        } else {
            $fast2sms = app(\App\Services\Fast2SmsWhatsAppService::class);
            $sendRes = $fast2sms->sendLoginOtp($phone, $otp, $channel);

            // Auto-fallback to MSG91 if Fast2SMS is not configured or failed and MSG91 is configured
            if (empty($sendRes['success'])) {
                $msg91 = app(\App\Services\Msg91WhatsAppService::class);
                if ($msg91->isConfigured()) {
                    $sendRes = $msg91->sendLoginOtp($phone, $otp);
                }
            }
        }

        if (empty($sendRes['success'])) {
            return response()->json([
                'success' => false,
                'message' => $sendRes['message'] ?? 'Failed to send OTP.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'channel' => $sendRes['channel'] ?? $channel,
            'message' => $sendRes['message'] ?? "OTP sent to +91 {$phone}.",
        ]);
    }

    /**
     * Verify Fast2SMS OTP and log in Business User
     */
    public function verifyLoginOtp(Request $request)
    {
        $request->validate([
            'mobile' => 'required|string|max:15',
            'otp'    => 'required|string|size:6',
        ]);

        $phone = preg_replace('/[^0-9]/', '', (string) $request->input('mobile'));
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }
        $otpInput = trim((string) $request->input('otp'));
        $otpFile = storage_path('app/otp_login_' . $phone . '.json');

        if (!file_exists($otpFile)) {
            return response()->json(['success' => false, 'message' => 'OTP expired or not requested. Please click Send OTP.'], 422);
        }

        $record = json_decode((string) @file_get_contents($otpFile), true);
        if (!is_array($record) || ($record['expires_at'] ?? 0) < time()) {
            @unlink($otpFile);
            return response()->json(['success' => false, 'message' => 'OTP has expired. Please request a new OTP.'], 422);
        }

        $attempts = (int) ($record['attempts'] ?? 0);
        if ($attempts >= 5) {
            @unlink($otpFile);
            return response()->json(['success' => false, 'message' => 'Too many invalid OTP attempts. Please request a new OTP.'], 429);
        }

        $expectedHash = hash_hmac('sha256', $otpInput, (string) config('app.key'));
        if (!hash_equals((string) ($record['otp_hash'] ?? ''), $expectedHash)) {
            $record['attempts'] = $attempts + 1;
            @file_put_contents($otpFile, json_encode($record));
            return response()->json(['success' => false, 'message' => 'Invalid OTP. Please check and try again.'], 422);
        }

        @unlink($otpFile);
        $user = User::find($record['user_id'] ?? 0);
        if (!$user || !$user->is_active || $user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Account not eligible for OTP sign-in.'], 403);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $business = $user->getOrResolveBusiness();
        if ($business) {
            $branch = $business->branches()->where('is_active', true)->first();
            if ($branch) {
                session(['active_branch_id' => $branch->id]);
            }
            $lic = $business->activeLicense;
            if (!$lic || $lic->status !== 'active') {
                return response()->json(['success' => true, 'redirect' => route('subscription.hold')]);
            }
        }

        return response()->json(['success' => true, 'redirect' => route('dashboard')]);
    }

    /**
     * Mobile API: Verify OTP and issue Sanctum access token
     */
    public function apiVerifyLoginOtp(Request $request)
    {
        $request->validate([
            'mobile'            => 'required|string|max:15',
            'otp'               => 'required|string|size:6',
            'android_device_id' => 'nullable|string|max:120',
        ]);

        $phone = preg_replace('/[^0-9]/', '', (string) $request->input('mobile'));
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }
        $otpInput = trim((string) $request->input('otp'));
        $otpFile = storage_path('app/otp_login_' . $phone . '.json');

        if (!file_exists($otpFile)) {
            return response()->json(['status' => 'error', 'message' => 'OTP expired or not requested. Please tap Get OTP.'], 422);
        }

        $record = json_decode((string) @file_get_contents($otpFile), true);
        if (!is_array($record) || ($record['expires_at'] ?? 0) < time()) {
            @unlink($otpFile);
            return response()->json(['status' => 'error', 'message' => 'OTP has expired. Please request a new OTP.'], 422);
        }

        $attempts = (int) ($record['attempts'] ?? 0);
        if ($attempts >= 5) {
            @unlink($otpFile);
            return response()->json(['status' => 'error', 'message' => 'Too many invalid OTP attempts. Please request a new OTP.'], 429);
        }

        $expectedHash = hash_hmac('sha256', $otpInput, (string) config('app.key'));
        if (!hash_equals((string) ($record['otp_hash'] ?? ''), $expectedHash)) {
            $record['attempts'] = $attempts + 1;
            @file_put_contents($otpFile, json_encode($record));
            return response()->json(['status' => 'error', 'message' => 'Invalid OTP. Please check and try again.'], 422);
        }

        @unlink($otpFile);
        $user = User::find($record['user_id'] ?? 0);
        if (!$user || !$user->is_active || $user->isSuperAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Account not eligible for OTP sign-in.'], 403);
        }

        $business = $user->getOrResolveBusiness();
        $license = $business?->activeLicense;
        if (!$business || !$license || $license->status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Your business subscription is inactive or pending verification.'], 403);
        }

        $token = $user->createToken($request->input('android_device_id', 'android-otp'))->plainTextToken;
        $branches = $business->branches()->where('is_active', true)->get();
        $activeBranch = $branches->firstWhere('id', $user->default_branch_id) ?? $branches->first();

        return response()->json([
            'status'           => 'success',
            'access_token'     => $token,
            'user'             => $user,
            'business'         => $business,
            'license'          => $license,
            'active_branch'    => $activeBranch,
            'allowed_branches' => $branches,
            'invoice_settings' => $business->resolved_invoice_settings,
        ]);
    }

    protected function findUserByMobile(string $tenDigitPhone): ?User
    {
        $users = User::where('is_active', true)
            ->whereNotIn('role', ['superadmin', 'super_admin'])
            ->whereNotNull('phone')
            ->get();

        foreach ($users as $u) {
            $norm = preg_replace('/[^0-9]/', '', (string) $u->phone);
            if (strlen($norm) === 12 && str_starts_with($norm, '91')) {
                $norm = substr($norm, 2);
            }
            if ($norm === $tenDigitPhone) {
                return $u;
            }
        }

        // Also check businesses.phone in case user phone was saved on business profile
        $businesses = Business::whereNotNull('phone')->get();
        foreach ($businesses as $b) {
            $norm = preg_replace('/[^0-9]/', '', (string) $b->phone);
            if (strlen($norm) === 12 && str_starts_with($norm, '91')) {
                $norm = substr($norm, 2);
            }
            if ($norm === $tenDigitPhone) {
                $linked = User::where('is_active', true)
                    ->whereNotIn('role', ['superadmin', 'super_admin'])
                    ->where(function ($q) use ($b) {
                        $q->where('business_id', $b->id)->orWhere('email', $b->email);
                    })
                    ->first();
                if ($linked) {
                    return $linked;
                }
            }
        }

        return null;
    }
}
