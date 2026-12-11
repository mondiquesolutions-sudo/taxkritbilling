<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\CaClient;
use App\Models\CaDocument;
use App\Models\CaCmaReport;
use App\Models\CaTask;
use App\Models\CaUdin;
use App\Models\CaInvoice;
use App\Models\License;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\CaAiDocumentAnalyzerService;
use App\Services\CaCmaAnalyzerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CaPortalController extends Controller
{
    /**
     * Show CA Login Form
     */
    public function loginForm()
    {
        if (Auth::check()) {
            return redirect()->route('ca.dashboard');
        }
        return view('ca.auth.login');
    }

    /**
     * Handle CA Login Authentication
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            // Set CA role display if not set
            if (empty($user->permissions_json['display_role'])) {
                $pj = $user->permissions_json ?? [];
                $pj['display_role'] = 'ca';
                $user->update(['permissions_json' => $pj]);
            }

            return redirect()->intended(route('ca.dashboard'))
                ->with('success', "Welcome back, CA {$user->name}!");
        }

        return back()->withErrors([
            'email' => 'Invalid credentials. Please verify your email and password.',
        ])->onlyInput('email');
    }

    /**
     * Show CA Registration / Signup with Subscription Plans
     */
    public function signupForm()
    {
        if (Auth::check()) {
            return redirect()->route('ca.dashboard');
        }

        $plans = SubscriptionPlan::where('code', 'LIKE', 'CA_%')
            ->where('is_active', true)
            ->orderBy('price_monthly', 'asc')
            ->get();

        if ($plans->isEmpty()) {
            $plans = SubscriptionPlan::where('is_active', true)->take(3)->get();
        }

        return view('ca.auth.signup', compact('plans'));
    }

    /**
     * Handle CA Registration + Instant Subscription & Firm Creation
     */
    public function signup(Request $request)
    {
        $validated = $request->validate([
            'name'                 => 'required|string|max:150',
            'ca_firm_name'         => 'required|string|max:200',
            'icai_reg_no'          => 'nullable|string|max:30',
            'email'                => 'required|email|max:150|unique:users,email',
            'phone'                => 'required|string|max:25',
            'password'             => 'required|string|min:6|confirmed',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle'        => 'required|in:monthly,3_months,6_months,yearly',
            'payment_method'       => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // 1. Create CA Firm Business Profile
            $business = Business::create([
                'business_name'  => $validated['ca_firm_name'],
                'trade_name'     => $validated['name'] . ' & Associates',
                'business_type'  => 'partnership',
                'email'          => $validated['email'],
                'phone'          => $validated['phone'],
                'state_code'     => '27',
                'state_name'     => 'Maharashtra',
                'city'           => 'Mumbai',
                'pincode'        => '400001',
                'address_line1'  => 'CA Firm Headquarters',
                'invoice_prefix' => 'CA-INV/',
                'is_active'      => true,
            ]);

            // 2. Create CA User
            $user = User::create([
                'business_id'      => $business->id,
                'name'             => $validated['name'],
                'email'            => $validated['email'],
                'phone'            => $validated['phone'],
                'password'         => Hash::make($validated['password']),
                'role'             => 'accountant',
                'is_active'        => true,
                'permissions_json' => [
                    'display_role'  => 'ca',
                    'icai_reg_no'   => $validated['icai_reg_no'] ?? null,
                    'ca_firm_name'  => $validated['ca_firm_name'],
                    'access_level'  => 'full_erp',
                    'ca_ai_settings'=> [
                        'gemini_api_key' => null,
                        'auto_audit'     => true,
                    ],
                ],
            ]);

            // 3. Create Subscription License
            $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
            $days = match ($validated['billing_cycle']) {
                'monthly'  => 30,
                '3_months' => 90,
                '6_months' => 180,
                'yearly'   => 365,
                default    => 365,
            };

            License::create([
                'business_id'          => $business->id,
                'subscription_plan_id' => $plan->id,
                'license_key'          => License::generateUniqueLicenseKey(),
                'status'               => 'active',
                'starts_at'            => now(),
                'expires_at'           => now()->addDays($days),
                'max_users'            => $plan->max_users ?? 5,
                'max_android_devices'  => 5,
                'allowed_modules'      => ['ca_portal', 'clients', 'ai_analyser', 'gst_reports', 'audit'],
                'last_verified_at'     => now(),
                'notes'                => "CA Portal onboarded with {$plan->name} ({$validated['billing_cycle']}).",
                'created_by'           => $user->id,
            ]);

            // 4. Seed 2 Demo Clients to give instant value
            CaClient::create([
                'ca_user_id'         => $user->id,
                'client_name'        => 'Apex Global Technologies Pvt Ltd',
                'trade_name'         => 'Apex Tech',
                'contact_person'     => 'Rajesh Sharma',
                'email'              => 'accounts@apextechnologies.in',
                'phone'              => '9820011223',
                'gstin'              => '27AABCA1234F1Z5',
                'pan_number'         => 'AABCA1234F',
                'business_type'      => 'pvt_ltd',
                'annual_turnover'    => 14500000.00,
                'state_code'         => '27',
                'state_name'         => 'Maharashtra',
                'city'               => 'Mumbai',
                'filing_frequency'   => 'monthly',
                'gstr1_status'       => 'filed',
                'gstr3b_status'      => 'pending',
                'tax_audit_required' => true,
                'status'             => 'active',
                'notes'              => 'Tax Audit 44AB applicable. GSTR-3B due this 20th.',
            ]);

            CaClient::create([
                'ca_user_id'         => $user->id,
                'client_name'        => 'Shree Krishna Logistics & Warehousing',
                'trade_name'         => 'Krishna Logistics',
                'contact_person'     => 'Mahesh Patel',
                'email'              => 'mahesh@krishnalogistics.com',
                'phone'              => '9898012345',
                'gstin'              => '24AAGCK5678B1Z2',
                'pan_number'         => 'AAGCK5678B',
                'business_type'      => 'partnership',
                'annual_turnover'    => 8200000.00,
                'state_code'         => '24',
                'state_name'         => 'Gujarat',
                'city'               => 'Ahmedabad',
                'filing_frequency'   => 'monthly',
                'gstr1_status'       => 'pending',
                'gstr3b_status'      => 'pending',
                'tax_audit_required' => false,
                'status'             => 'active',
                'notes'              => 'Inter-state goods transport. Verify RCM (Reverse Charge).',
            ]);

            DB::commit();

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('ca.dashboard')
                ->with('success', "Congratulations CA {$user->name}! Your CA Portal & {$plan->name} subscription is active.");

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Registration failed: ' . $e->getMessage());
        }
    }

    /**
     * CA Executive Dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $clientsCount = CaClient::where('ca_user_id', $user->id)->count();
        $activeClients = CaClient::where('ca_user_id', $user->id)->where('status', 'active')->count();

        $documentsCount = CaDocument::where('ca_user_id', $user->id)->count();
        $discrepanciesCount = CaDocument::where('ca_user_id', $user->id)
            ->whereIn('risk_level', ['medium', 'high'])
            ->count();

        $pendingGstr1 = CaClient::where('ca_user_id', $user->id)->where('gstr1_status', 'pending')->count();
        $pendingGstr3b = CaClient::where('ca_user_id', $user->id)->where('gstr3b_status', 'pending')->count();

        $recentDocuments = CaDocument::with('client')
            ->where('ca_user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $recentClients = CaClient::where('ca_user_id', $user->id)
            ->latest()
            ->take(6)
            ->get();

        // Subscription info
        $license = License::where('business_id', $user->business_id)
            ->where('status', 'active')
            ->latest()
            ->first();

        $plan = $license ? $license->subscriptionPlan : null;

        return view('ca.dashboard', compact(
            'user', 'clientsCount', 'activeClients', 'documentsCount',
            'discrepanciesCount', 'pendingGstr1', 'pendingGstr3b',
            'recentDocuments', 'recentClients', 'license', 'plan'
        ));
    }

    /**
     * Clients Directory
     */
    public function clientsIndex(Request $request)
    {
        $user = Auth::user();
        $query = CaClient::where('ca_user_id', $user->id);

        if ($request->filled('search')) {
            $term = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('client_name', 'LIKE', $term)
                  ->orWhere('trade_name', 'LIKE', $term)
                  ->orWhere('gstin', 'LIKE', $term)
                  ->orWhere('pan_number', 'LIKE', $term)
                  ->orWhere('city', 'LIKE', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('filing_frequency')) {
            $query->where('filing_frequency', $request->input('filing_frequency'));
        }

        $clients = $query->latest()->paginate(15)->withQueryString();

        return view('ca.clients.index', compact('clients', 'user'));
    }

    /**
     * Store New Client
     */
    public function clientsStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'client_name'        => 'required|string|max:150',
            'trade_name'         => 'nullable|string|max:150',
            'contact_person'     => 'nullable|string|max:100',
            'email'              => 'nullable|email|max:150',
            'phone'              => 'nullable|string|max:25',
            'gstin'              => 'nullable|string|size:15',
            'pan_number'         => 'nullable|string|size:10',
            'business_type'      => 'required|string',
            'annual_turnover'    => 'nullable|numeric|min:0',
            'state_code'         => 'nullable|string|max:5',
            'state_name'         => 'nullable|string|max:100',
            'city'               => 'nullable|string|max:100',
            'address'            => 'nullable|string',
            'filing_frequency'   => 'required|in:monthly,quarterly,yearly',
            'tax_audit_required' => 'nullable|boolean',
            'notes'              => 'nullable|string',
        ]);

        // Auto-extract PAN from GSTIN if not supplied
        if (empty($validated['pan_number']) && !empty($validated['gstin']) && strlen($validated['gstin']) === 15) {
            $validated['pan_number'] = strtoupper(substr($validated['gstin'], 2, 10));
        }

        // Auto-extract State from GSTIN
        if (empty($validated['state_code']) && !empty($validated['gstin'])) {
            $code = substr($validated['gstin'], 0, 2);
            $validated['state_code'] = $code;
            $validated['state_name'] = CaAiDocumentAnalyzerService::GST_STATE_CODES[$code] ?? null;
        }

        $validated['ca_user_id'] = $user->id;
        $validated['status'] = 'active';
        $validated['gstr1_status'] = 'pending';
        $validated['gstr3b_status'] = 'pending';

        $client = CaClient::create($validated);

        return redirect()->route('ca.clients.show', $client->id)
            ->with('success', "Client '{$client->client_name}' created successfully!");
    }

    /**
     * View Client 360 Detail
     */
    public function clientsShow($id)
    {
        $user = Auth::user();
        $client = CaClient::where('ca_user_id', $user->id)
            ->with('documents')
            ->findOrFail($id);

        return view('ca.clients.show', compact('client', 'user'));
    }

    /**
     * Update Client Details
     */
    public function clientsUpdate(Request $request, $id)
    {
        $user = Auth::user();
        $client = CaClient::where('ca_user_id', $user->id)->findOrFail($id);

        $validated = $request->validate([
            'client_name'        => 'required|string|max:150',
            'trade_name'         => 'nullable|string|max:150',
            'contact_person'     => 'nullable|string|max:100',
            'email'              => 'nullable|email|max:150',
            'phone'              => 'nullable|string|max:25',
            'gstin'              => 'nullable|string|size:15',
            'pan_number'         => 'nullable|string|size:10',
            'business_type'      => 'required|string',
            'annual_turnover'    => 'nullable|numeric|min:0',
            'filing_frequency'   => 'required|in:monthly,quarterly,yearly',
            'gstr1_status'       => 'required|in:pending,filed,overdue',
            'gstr3b_status'      => 'required|in:pending,filed,overdue',
            'tax_audit_required' => 'nullable|boolean',
            'status'             => 'required|in:active,inactive,on_hold',
            'notes'              => 'nullable|string',
        ]);

        $client->update($validated);

        return back()->with('success', "Client details updated successfully.");
    }

    /**
     * Delete Client
     */
    public function clientsDestroy($id)
    {
        $user = Auth::user();
        $client = CaClient::where('ca_user_id', $user->id)->findOrFail($id);
        $name = $client->client_name;
        $client->delete();

        return redirect()->route('ca.clients.index')->with('success', "Client '{$name}' removed.");
    }

    /**
     * AI Document Analyser Studio
     */
    public function analyserIndex()
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();
        $recentDocs = CaDocument::with('client')
            ->where('ca_user_id', $user->id)
            ->latest()
            ->take(8)
            ->get();

        return view('ca.analyser.index', compact('user', 'clients', 'recentDocs'));
    }

    /**
     * Process Document Upload & Execute AI Audit
     */
    public function analyserUpload(Request $request, CaAiDocumentAnalyzerService $analyzerService)
    {
        $user = Auth::user();

        $request->validate([
            'document_file' => 'nullable|file|max:10240', // 10MB
            'document_text' => 'nullable|string',
            'document_type' => 'required|string',
            'ca_client_id'  => 'nullable|exists:ca_clients,id',
            'use_gemini'    => 'nullable|boolean',
        ]);

        $rawContent = '';
        $fileName = 'Direct-Input-' . date('Ymd-His') . '.txt';
        $fileSize = 0;
        $mimeType = 'text/plain';
        $filePath = null;

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $mimeType = $file->getClientMimeType();
            $rawContent = file_get_contents($file->getRealPath());

            // Save file in storage/app/public/ca_documents
            $filePath = $file->store('ca_documents', 'public');
        } elseif ($request->filled('document_text')) {
            $rawContent = $request->input('document_text');
            $fileSize = strlen($rawContent);
        } else {
            return back()->with('error', 'Please upload a document file or paste document text.');
        }

        // Check if Gemini key is available from user settings or env
        $geminiApiKey = null;
        if ($request->boolean('use_gemini', true)) {
            $geminiApiKey = $user->permissions_json['ca_ai_settings']['gemini_api_key']
                ?? config('services.gemini.key', env('GEMINI_API_KEY'));
        }

        // Run Analysis
        $analysis = $analyzerService->analyze(
            $rawContent,
            $fileName,
            $request->input('document_type'),
            $geminiApiKey
        );

        // Store Document Record
        $doc = CaDocument::create([
            'ca_user_id'       => $user->id,
            'ca_client_id'     => $request->input('ca_client_id'),
            'document_name'    => $fileName,
            'document_type'    => $request->input('document_type'),
            'file_path'        => $filePath,
            'file_size'        => $fileSize,
            'mime_type'        => $mimeType,
            'extracted_data'   => $analysis['extracted'],
            'analysis_result'  => $analysis['analysis'],
            'risk_level'       => $analysis['risk_level'],
            'ai_provider_used' => $analysis['provider'],
            'status'           => 'processed',
        ]);

        return redirect()->route('ca.analyser.show', $doc->id)
            ->with('success', "Document analyzed successfully via {$analysis['provider']}!");
    }

    /**
     * Show Detailed Document Analysis & Audit Report
     */
    public function analyserShow($id)
    {
        $user = Auth::user();
        $doc = CaDocument::where('ca_user_id', $user->id)
            ->with('client')
            ->findOrFail($id);

        return view('ca.analyser.show', compact('doc', 'user'));
    }

    /**
     * CA Subscription & Billing Management
     */
    public function subscription()
    {
        $user = Auth::user();
        $license = License::where('business_id', $user->business_id)
            ->where('status', 'active')
            ->latest()
            ->first();

        $currentPlan = $license ? $license->subscriptionPlan : null;

        $plans = SubscriptionPlan::where('code', 'LIKE', 'CA_%')
            ->where('is_active', true)
            ->orderBy('price_monthly', 'asc')
            ->get();

        $scansCount = CaDocument::where('ca_user_id', $user->id)
            ->whereMonth('created_at', now()->month)
            ->count();

        $clientsCount = CaClient::where('ca_user_id', $user->id)->count();

        return view('ca.subscription.index', compact(
            'user', 'license', 'currentPlan', 'plans', 'scansCount', 'clientsCount'
        ));
    }

    /**
     * Handle Subscription Upgrade / Renewal
     */
    public function subscriptionUpgrade(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle'        => 'required|in:monthly,3_months,6_months,yearly',
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $days = match ($validated['billing_cycle']) {
            'monthly'  => 30,
            '3_months' => 90,
            '6_months' => 180,
            'yearly'   => 365,
            default    => 365,
        };

        // Create or Update Active License
        License::create([
            'business_id'          => $user->business_id,
            'subscription_plan_id' => $plan->id,
            'license_key'          => License::generateUniqueLicenseKey(),
            'status'               => 'active',
            'starts_at'            => now(),
            'expires_at'           => now()->addDays($days),
            'max_users'            => $plan->max_users ?? 5,
            'max_android_devices'  => 5,
            'allowed_modules'      => ['ca_portal', 'clients', 'ai_analyser', 'gst_reports', 'audit'],
            'last_verified_at'     => now(),
            'notes'                => "Plan upgraded to {$plan->name} ({$validated['billing_cycle']}).",
            'created_by'           => $user->id,
        ]);

        return redirect()->route('ca.subscription')
            ->with('success', "Your subscription has been successfully upgraded to {$plan->name}!");
    }

    /**
     * CA Practice Profile & AI Settings
     */
    public function settings()
    {
        $user = Auth::user();
        $business = $user->business;
        return view('ca.settings.index', compact('user', 'business'));
    }

    /**
     * Update CA Settings & Gemini API Key
     */
    public function settingsUpdate(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'           => 'required|string|max:150',
            'phone'          => 'required|string|max:25',
            'ca_firm_name'   => 'required|string|max:200',
            'icai_reg_no'    => 'nullable|string|max:30',
            'gemini_api_key' => 'nullable|string|max:150',
        ]);

        $pj = $user->permissions_json ?? [];
        $pj['display_role'] = 'ca';
        $pj['ca_firm_name'] = $validated['ca_firm_name'];
        $pj['icai_reg_no'] = $validated['icai_reg_no'];
        $pj['ca_ai_settings'] = [
            'gemini_api_key' => $validated['gemini_api_key'] ?? ($pj['ca_ai_settings']['gemini_api_key'] ?? null),
            'auto_audit'     => true,
        ];

        $user->update([
            'name'             => $validated['name'],
            'phone'            => $validated['phone'],
            'permissions_json' => $pj,
        ]);

        if ($user->business) {
            $user->business->update([
                'business_name' => $validated['ca_firm_name'],
            ]);
        }

        return back()->with('success', 'CA profile and AI settings saved successfully.');
    }

    /**
     * CMA Data Studio & Reports Directory
     */
    public function cmaIndex(Request $request)
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();

        // Check if user has an uploaded/analyzed CMA report in session or query
        $reportId = $request->query('report_id');
        $abcFoodsData = null;

        if ($reportId) {
            $rep = CaCmaReport::where('ca_user_id', $user->id)->find($reportId);
            if ($rep && !empty($rep->data_json)) {
                $abcFoodsData = $rep->data_json;
            }
        }

        if (!$abcFoodsData && $request->session()->has('active_cma_data')) {
            $abcFoodsData = $request->session()->get('active_cma_data');
        }

        if (!$abcFoodsData) {
            $abcFoodsData = $this->getAbcFoodsCmaData();
        }

        $cmaReports = collect([]);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('ca_cma_reports')) {
                $cmaReports = CaCmaReport::where('ca_user_id', $user->id)
                    ->with('client')
                    ->latest()
                    ->get();
            }
        } catch (\Throwable $e) {}

        return view('ca.cma.index', compact('user', 'clients', 'abcFoodsData', 'cmaReports'));
    }

    /**
     * Upload CMA / Balance Sheet Document, AI Analyze & Auto-Fill Tables
     */
    public function cmaUpload(Request $request, CaCmaAnalyzerService $cmaService)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'cma_file'          => 'required|file|max:15360', // 15MB
            'company_name'      => 'required|string|max:200',
            'constitution'      => 'required|string|max:100',
            'proposed_wc_limit' => 'nullable|numeric|min:0',
            'ca_client_id'      => 'nullable|exists:ca_clients,id',
            'notes'             => 'nullable|string',
        ]);

        $file = $request->file('cma_file');
        $rawContent = file_get_contents($file->getRealPath());
        $filePath = $file->store('ca_cma_reports', 'public');

        // Check for Gemini API Key if configured
        $geminiApiKey = $user->permissions_json['ca_ai_settings']['gemini_api_key']
            ?? config('services.gemini.key', env('GEMINI_API_KEY'));

        // AI Analyze the Balance Sheet / Financial Statement & Auto-Fill CMA Tables
        $analyzedCmaData = $cmaService->analyzeFinancialDocument(
            $rawContent,
            $file->getClientOriginalName(),
            (float)($validated['proposed_wc_limit'] ?? 60000000.00),
            $geminiApiKey
        );

        $analyzedCmaData['company_name'] = $validated['company_name'];
        $analyzedCmaData['constitution'] = $validated['constitution'];

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('ca_cma_reports')) {
                $report = CaCmaReport::create([
                    'ca_user_id'        => $user->id,
                    'ca_client_id'      => $validated['ca_client_id'] ?? null,
                    'company_name'      => $validated['company_name'],
                    'constitution'      => $validated['constitution'],
                    'proposed_wc_limit' => $validated['proposed_wc_limit'] ?? 60000000,
                    'currency_unit'     => 'Rs. in Lacs',
                    'years_json'        => array_keys($analyzedCmaData['years'] ?? []),
                    'data_json'         => $analyzedCmaData,
                    'file_path'         => $filePath,
                    'status'            => 'active',
                    'notes'             => $validated['notes'] ?? 'Auto-extracted from Balance Sheet via AI.',
                ]);
            }
        } catch (\Throwable $e) {}

        // Save active analyzed CMA data into session so tables immediately populate
        $request->session()->put('active_cma_data', $analyzedCmaData);

        return redirect()->route('ca.cma.index')
            ->with('success', "Balance Sheet analyzed successfully by AI! CMA tables (Form II, III, IV, V MPBF & Ratios) populated for '{$validated['company_name']}'.");
    }

    /**
     * Download Full Bank CMA Report in PDF
     */
    public function cmaDownloadPdf(Request $request)
    {
        $user = Auth::user();
        $reportId = $request->query('report_id');
        $cmaData = null;

        if ($reportId) {
            $rep = CaCmaReport::where('ca_user_id', $user->id)->find($reportId);
            if ($rep && !empty($rep->data_json)) {
                $cmaData = $rep->data_json;
            }
        }

        if (!$cmaData && $request->session()->has('active_cma_data')) {
            $cmaData = $request->session()->get('active_cma_data');
        }

        if (!$cmaData) {
            $cmaData = $this->getAbcFoodsCmaData();
        }

        $filename = 'CMA_Report_' . Str::slug($cmaData['company_name'] ?? 'ABC_Foods') . '.pdf';

        $pdf = Pdf::loadView('ca.cma.pdf', compact('cmaData'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans');

        if ($request->query('mode') === 'stream' || $request->query('preview')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Pre-analyzed CMA Data for ABC Foods Pvt Ltd from Bank CMA Document (7 Years)
     */
    public function getAbcFoodsCmaData(): array
    {
        return [
            'company_name'      => 'ABC Foods Pvt Ltd',
            'location'          => '21, 2nd Floor, DEF Building, 27th Street, Mumbai',
            'phone'             => '98xxxxxxxx',
            'constitution'      => 'Company (Pvt Ltd)',
            'proposed_wc_limit' => '₹ 6,00,00,000 (Rs. 600.00 Lacs / 6 Crore)',
            'currency'          => 'Rs. in Lacs',
            'years' => [
                'Y1 (31-Mar-19)' => 'Actuals (Audited)',
                'Y2 (31-Mar-20)' => 'Actuals (Audited)',
                'Y3 (31-Mar-21)' => 'Current Year (Estimated)',
                'Y4 (31-Mar-22)' => 'Projected Year 4',
                'Y5 (31-Mar-23)' => 'Projected Year 5',
                'Y6 (31-Mar-24)' => 'Projected Year 6',
                'Y7 (31-Mar-25)' => 'Projected Year 7',
            ],
            // Form II: Operating Statement
            'form_2' => [
                ['name' => 'Domestic Sales', 'vals' => [10000, 14000, 16000, 20546, 26384, 33814, 43207]],
                ['name' => 'Export Sales', 'vals' => [1000, 900, 1100, 1344, 1660, 2045, 2512]],
                ['name' => 'Net Sales', 'is_bold' => true, 'vals' => [11000, 14900, 17100, 21891, 28044, 35859, 45719]],
                ['name' => '% Rise / Fall in Turnover', 'is_rate' => true, 'vals' => ['0.00%', '35.45%', '14.77%', '28.02%', '28.11%', '27.87%', '27.50%']],
                ['name' => 'Other Income', 'vals' => [120, 150, 110, 109, 108, 107, 106]],
                ['name' => 'Total Gross Operating Income', 'is_bold' => true, 'is_header' => true, 'vals' => [11120, 15050, 17210, 22000, 28152, 35966, 45825]],
                ['name' => 'Raw Materials Consumed', 'vals' => [8750, 9750, 11450, 14658, 18778, 24011, 30613]],
                ['name' => 'Stores & Spares Consumed', 'vals' => [110, 100, 140, 171, 219, 281, 358]],
                ['name' => 'Direct Expenses (Power, Wages, Mfg, Depr)', 'vals' => [4220, 4520, 4710, 6011, 7561, 9512, 11956]],
                ['name' => 'Total Cost of Production', 'is_bold' => true, 'vals' => [12980, 14170, 16200, 20510, 26177, 33307, 42309]],
                ['name' => 'Total Cost of Sales', 'is_bold' => true, 'is_header' => true, 'vals' => [12980, 13870, 16150, 20151, 25749, 32752, 41652]],
                ['name' => 'General, Admin & Selling Expenses', 'vals' => [300, 350, 410, 479, 560, 655, 766]],
                ['name' => 'Operating Profit before Interest', 'is_bold' => true, 'vals' => [-2160, 830, 650, 1370, 1843, 2559, 3408]],
                ['name' => 'Interest & Finance Charges', 'vals' => [100, 120, 110, 114, 120, 118, 116]],
                ['name' => 'Operating Profit after Interest', 'is_bold' => true, 'vals' => [-2260, 710, 540, 1256, 1723, 2441, 3292]],
                ['name' => 'Net Non-Operating Income / (Expenses)', 'vals' => [80, 80, 95, 103, 111, 120, 130]],
                ['name' => 'Net Profit before Tax (PBT)', 'is_bold' => true, 'is_header' => true, 'vals' => [-2180, 790, 635, 1359, 1834, 2561, 3421]],
                ['name' => 'Provision for Taxes', 'vals' => [100, 150, 230, 422, 570, 795, 1062]],
                ['name' => 'Net Profit after Tax (PAT)', 'is_bold' => true, 'is_highlight' => true, 'vals' => [-2280, 640, 405, 937, 1265, 1766, 2359]],
                ['name' => 'PAT to Gross Income %', 'is_rate' => true, 'vals' => ['-20.50%', '4.25%', '2.35%', '4.26%', '4.49%', '4.91%', '5.15%']],
                ['name' => 'Equity Dividend Paid', 'vals' => [50, 100, 100, 119, 158, 215, 285]],
                ['name' => 'Retained Profit', 'is_bold' => true, 'vals' => [-2330, 540, 305, 818, 1107, 1550, 2074]],
            ],
            // Form III: Analysis of Balance Sheet
            'form_3' => [
                ['name' => 'Short Term Borrowings (Bank - Applicant + Other)', 'vals' => [700, 670, 810, 950, 950, 950, 950]],
                ['name' => 'Sundry Trade Creditors (Indigenous & Import)', 'vals' => [1650, 2040, 2265, 2929, 3787, 4889, 6291]],
                ['name' => 'Other Current Liabilities & Provisions', 'vals' => [690, 820, 840, 1250, 1606, 2096, 2706]],
                ['name' => 'Total Current Liabilities', 'is_bold' => true, 'is_header' => true, 'vals' => [3040, 3530, 3915, 5129, 6343, 7935, 9947]],
                ['name' => 'Total Term Liabilities (Secured + Unsecured loans)', 'is_bold' => true, 'vals' => [1400, 1490, 1350, 1319, 1290, 1263, 1238]],
                ['name' => 'Total Outside Liabilities (TOL)', 'is_bold' => true, 'is_header' => true, 'vals' => [4440, 5020, 5265, 6447, 7633, 9198, 11185]],
                ['name' => 'Paid Up Capital', 'vals' => [2000, 2000, 2000, 2009, 2131, 2202, 2100]],
                ['name' => 'Reserves & Surplus (P&L, General, Revaluation)', 'vals' => [3800, 3900, 4545, 5363, 6470, 8020, 10095]],
                ['name' => 'Total Net Worth', 'is_bold' => true, 'is_header' => true, 'vals' => [5800, 5900, 6545, 7372, 8601, 10222, 12195]],
                ['name' => 'Total Liabilities', 'is_bold' => true, 'is_highlight' => true, 'vals' => [10240, 10920, 11810, 13819, 16234, 19420, 23380]],
                ['name' => 'Cash and Cash Equivalents', 'vals' => [110, 120, 115, 146, 183, 229, 287]],
                ['name' => 'Trade Receivables (Export + Domestic)', 'vals' => [3400, 3550, 4300, 5491, 6880, 8701, 10947]],
                ['name' => 'Total Inventory (Raw Material, WIP, Finished Goods)', 'vals' => [2700, 3400, 3660, 4635, 5820, 7343, 9209]],
                ['name' => 'Other Current Assets & Advances', 'vals' => [250, 260, 320, 410, 523, 667, 847]],
                ['name' => 'Total Current Assets', 'is_bold' => true, 'is_header' => true, 'vals' => [6460, 7330, 8395, 10682, 13406, 16939, 21290]],
                ['name' => 'Fixed Assets (Net Block / WDV)', 'is_bold' => true, 'vals' => [3100, 2910, 2770, 2504, 2204, 1865, 1482]],
                ['name' => 'Non-Current Assets & Investments', 'vals' => [580, 590, 565, 562, 560, 558, 557]],
                ['name' => 'Intangible Assets (Goodwill / Patents)', 'vals' => [100, 90, 80, 71, 64, 57, 51]],
                ['name' => 'Total Assets', 'is_bold' => true, 'is_highlight' => true, 'vals' => [10240, 10920, 11810, 13819, 16234, 19420, 23380]],
                ['name' => 'Tangible Net Worth (TNW)', 'is_bold' => true, 'vals' => [5700, 5810, 6465, 7300, 8537, 10165, 12144]],
                ['name' => 'Net Working Capital (NWC)', 'is_bold' => true, 'vals' => [3420, 3800, 4480, 5553, 7063, 9005, 11342]],
                ['name' => 'Current Ratio', 'is_rate' => true, 'vals' => [2.13, 2.08, 2.14, 2.08, 2.11, 2.13, 2.14]],
                ['name' => 'Total Outside Liabilities / TNW', 'is_rate' => true, 'vals' => [0.78, 0.86, 0.81, 0.88, 0.89, 0.90, 0.92]],
            ],
            // Form IV: Comparative Statement & Holding Periods (Months)
            'form_4' => [
                ['name' => 'Raw Materials [Months Consumption]', 'vals' => ['01.03', '01.11', '01.05', '01.05', '01.04', '01.03', '01.02']],
                ['name' => 'Stocks in Process [Months Cost of Production]', 'vals' => ['00.83', '00.93', '00.89', '00.90', '00.88', '00.87', '00.86']],
                ['name' => 'Finished Goods [Months Cost of Sales]', 'vals' => ['00.92', '01.12', '01.00', '01.02', '01.00', '00.99', '00.96']],
                ['name' => 'Stores and Spares [Months Consumption]', 'vals' => ['05.45', '12.00', '09.43', '08.05', '08.05', '08.05', '08.05']],
                ['name' => 'Export Receivables [Months Export Sales]', 'vals' => ['06.00', '06.00', '05.45', '05.45', '05.35', '05.35', '05.24']],
                ['name' => 'Other Domestic Receivables [Months Domestic Sales]', 'vals' => ['03.48', '02.66', '02.85', '02.85', '02.79', '02.76', '02.74']],
                ['name' => 'Sundry Trade Creditors [Months Purchases]', 'vals' => ['2.23', '2.49', '2.35', '2.37', '2.39', '2.41', '2.44']],
            ],
            // Form V: MPBF (Maximum Permissible Bank Finance)
            'form_5' => [
                ['name' => 'Total Current Assets', 'vals' => [6460, 7330, 8395, 10682, 13406, 16939, 21290]],
                ['name' => 'Current Liabilities (Other than bank borrowings)', 'vals' => [2340, 2860, 3105, 4179, 5393, 6985, 8997]],
                ['name' => 'Working Capital Gap (WCG)', 'is_bold' => true, 'is_header' => true, 'vals' => [4120, 4470, 5290, 6503, 8013, 9955, 12292]],
                ['name' => 'Minimum Stipulated NWC (First Method - 25% of WCG ex-exports)', 'vals' => [905, 1005, 1198, 1473, 1818, 2261, 2799]],
                ['name' => 'Actual / Projected Net Working Capital', 'is_bold' => true, 'vals' => [3420, 3800, 4480, 5553, 7063, 9005, 11342]],
                ['name' => 'Maximum Permissible Bank Finance (MPBF - First Method)', 'is_bold' => true, 'is_highlight' => true, 'vals' => [700, 670, 810, 950, 950, 950, 950]],
                ['name' => 'Minimum Stipulated NWC (Second Method - 25% of Total CA ex-exports)', 'vals' => [1490, 1720, 1974, 2518, 3167, 4007, 5048]],
                ['name' => 'Maximum Permissible Bank Finance (MPBF - Second Method)', 'is_bold' => true, 'is_highlight' => true, 'vals' => [700, 670, 810, 950, 950, 950, 950]],
                ['name' => 'Excess Borrowings / Shortfall in NWC', 'vals' => ['- (Nil)', '- (Nil)', '- (Nil)', '- (Nil)', '- (Nil)', '- (Nil)', '- (Nil)']],
            ],
            // Funds Flow Statement
            'funds_flow' => [
                ['name' => 'Net Profit after Tax', 'vals' => ['-', 640, 405, 937, 1265, 1766, 2359]],
                ['name' => 'Depreciation Add-back', 'vals' => ['-', 700, 750, 942, 1066, 1208, 1369]],
                ['name' => 'Capital / Term Funds Inflows', 'vals' => ['-', 90, 375, 20, 132, 79, 8]],
                ['name' => 'Total Sources of Funds (T1)', 'is_bold' => true, 'is_header' => true, 'vals' => ['-', 1430, 1530, 1899, 2463, 3053, 3735]],
                ['name' => 'Fixed Assets Capex & Investments', 'vals' => ['-', 510, 610, 675, 766, 869, 986]],
                ['name' => 'Dividend Payments', 'vals' => ['-', 100, 100, 119, 158, 215, 285]],
                ['name' => 'Repayment of Term Loans / Liabilities', 'vals' => ['-', 440, 140, 32, 29, 28, 127]],
                ['name' => 'Total Application of Funds (T2)', 'is_bold' => true, 'is_header' => true, 'vals' => ['-', 1050, 850, 826, 953, 1112, 1398]],
                ['name' => 'Long Term Surplus (T1 - T2)', 'is_bold' => true, 'is_highlight' => true, 'vals' => ['-', 380, 680, 1073, 1510, 1942, 2338]],
                ['name' => 'Increase in Working Capital Gap', 'is_bold' => true, 'vals' => ['-', 350, 820, 1213, 1510, 1942, 2338]],
            ],
            // Ratio Analysis
            'ratios' => [
                ['name' => 'Debt Equity Ratio', 'vals' => ['0.25', '0.26', '0.21', '0.18', '0.15', '0.12', '0.10']],
                ['name' => 'Net Worth to Total Assets', 'vals' => ['0.56', '0.53', '0.55', '0.53', '0.53', '0.52', '0.52']],
                ['name' => 'Fixed Assets to Long Term Funds', 'vals' => ['2.21', '1.95', '2.05', '1.90', '1.71', '1.48', '1.20']],
                ['name' => 'Interest Coverage Ratio', 'vals' => ['-13.50', '12.75', '12.73', '20.25', '24.24', '31.89', '41.07']],
                ['name' => 'Debt Service Coverage Ratio (DSCR)', 'is_bold' => true, 'vals' => ['-1.03', '0.38', '0.30', '0.60', '0.82', '1.16', '1.56']],
                ['name' => 'Current Ratio', 'is_bold' => true, 'is_highlight' => true, 'vals' => ['2.13', '2.08', '2.14', '2.08', '2.11', '2.13', '2.14']],
                ['name' => 'Quick Ratio (Acid Test)', 'vals' => ['1.61', '1.37', '1.52', '1.45', '1.41', '1.37', '1.34']],
                ['name' => 'Return on Capital Employed (ROCE)', 'vals' => ['-22.49%', '5.91%', '3.45%', '6.81%', '7.82%', '9.12%', '10.11%']],
                ['name' => 'Gross Profit Margin', 'vals' => ['-16.73%', '7.84%', '6.16%', '8.40%', '8.54%', '8.94%', '9.11%']],
                ['name' => 'Net Profit Margin (PAT %)', 'is_bold' => true, 'vals' => ['-20.50%', '4.25%', '2.35%', '4.26%', '4.49%', '4.91%', '5.15%']],
                ['name' => 'Return on Net Worth (RONW)', 'vals' => ['-40.00%', '11.02%', '6.26%', '12.83%', '14.82%', '17.37%', '19.42%']],
                ['name' => 'Debtors Turnover Period (Days)', 'vals' => ['112.82', '86.96', '91.78', '91.55', '89.55', '88.56', '87.40']],
                ['name' => 'Creditors Turnover Period (Days)', 'vals' => ['66.92', '75.21', '71.58', '71.57', '72.29', '73.00', '73.72']],
                ['name' => 'Inventory Turnover Period (Days)', 'vals' => ['28.12', '34.21', '30.51', '30.96', '30.30', '30.00', '29.35']],
            ],
        ];
    }

    /**
     * GSTR-2B vs Books Purchase Reconciliation Hub
     */
    public function reconciliationIndex(Request $request)
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();
        $clientId = $request->query('client_id');
        $selectedClient = $clientId ? CaClient::find($clientId) : $clients->first();

        // Sample / Live Demonstration Reconciliation Dataset
        $demoRecon = [
            'summary' => [
                'total_books_itc' => 148500.00,
                'total_gstr2b_itc' => 134200.00,
                'matched_itc'     => 121500.00,
                'missing_in_2b'   => 27000.00,
                'tax_discrepancy' => 3200.00,
                'ineligible_17_5' => 1800.00,
                'match_percentage'=> 81.8,
            ],
            'records' => [
                [
                    'supplier_name'   => 'Tata Telecommunications Ltd',
                    'supplier_gstin'  => '27AAACT2727Q1ZW',
                    'invoice_no'      => 'INV-TTL-8812',
                    'invoice_date'    => '05/11/2026',
                    'books_taxable'   => 50000.00,
                    'books_itc'       => 9000.00,
                    'gstr2b_taxable'  => 50000.00,
                    'gstr2b_itc'      => 9000.00,
                    'status'          => 'MATCHED',
                    'itc_action'      => 'Claim 100% in GSTR-3B Table 4(A)(5)',
                ],
                [
                    'supplier_name'   => 'Larsen & Toubro Electricals',
                    'supplier_gstin'  => '27AAACL0123M1Z8',
                    'invoice_no'      => 'LT-OCT-990',
                    'invoice_date'    => '12/11/2026',
                    'books_taxable'   => 125000.00,
                    'books_itc'       => 22500.00,
                    'gstr2b_taxable'  => 125000.00,
                    'gstr2b_itc'      => 22500.00,
                    'status'          => 'MATCHED',
                    'itc_action'      => 'Claim 100% in GSTR-3B Table 4(A)(5)',
                ],
                [
                    'supplier_name'   => 'Speedline Courier & Cargo Logistics',
                    'supplier_gstin'  => '27AAACS4412K1Z9',
                    'invoice_no'      => 'SC-7712',
                    'invoice_date'    => '18/11/2026',
                    'books_taxable'   => 150000.00,
                    'books_itc'       => 27000.00,
                    'gstr2b_taxable'  => 0.00,
                    'gstr2b_itc'      => 0.00,
                    'status'          => 'MISSING_IN_2B',
                    'itc_action'      => 'Vendor GSTR-1 Pending. Send notice / hold payment.',
                ],
                [
                    'supplier_name'   => 'Modern Print & Pack Solutions',
                    'supplier_gstin'  => '27AABCM6610D1Z2',
                    'invoice_no'      => 'MP-2026-44',
                    'invoice_date'    => '20/11/2026',
                    'books_taxable'   => 80000.00,
                    'books_itc'       => 14400.00,
                    'gstr2b_taxable'  => 62222.00,
                    'gstr2b_itc'      => 11200.00,
                    'status'          => 'TAX_MISMATCH',
                    'itc_action'      => 'Difference ₹3,200. Reconcile with vendor bill amendment.',
                ],
                [
                    'supplier_name'   => 'Royal Motors & Commercial Vehicles',
                    'supplier_gstin'  => '27AABCR9911F1Z1',
                    'invoice_no'      => 'RM-VEH-102',
                    'invoice_date'    => '22/11/2026',
                    'books_taxable'   => 10000.00,
                    'books_itc'       => 1800.00,
                    'gstr2b_taxable'  => 10000.00,
                    'gstr2b_itc'      => 1800.00,
                    'status'          => 'BLOCKED_17_5',
                    'itc_action'      => 'Ineligible under Sec 17(5) - Motor vehicle / personal use.',
                ],
            ]
        ];

        return view('ca.reconciliation.index', compact('user', 'clients', 'selectedClient', 'demoRecon'));
    }

    /**
     * Tax Audit Section 44AB & Form 3CD Compliance Hub
     */
    public function taxAuditIndex(Request $request)
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();
        $clientId = $request->query('client_id');
        $selectedClient = $clientId ? CaClient::find($clientId) : $clients->first();

        // 44AB Key Clauses Checklist
        $clauses = [
            [
                'clause' => 'Clause 13',
                'title'  => 'Method of Accounting & ICDS Compliance',
                'status' => 'Verified',
                'note'   => 'Mercantile system consistently followed. ICDS I to X disclosure verified.',
            ],
            [
                'clause' => 'Clause 17',
                'title'  => 'Transfer of Land / Building (Section 43CA / 50C)',
                'status' => 'Not Applicable',
                'note'   => 'No immovable property transferred below stamp duty valuation.',
            ],
            [
                'clause' => 'Clause 21(a)',
                'title'  => 'TDS Non-Deduction Disallowance (Section 40(a)(ia))',
                'status' => 'Verified',
                'note'   => '30% disallowance verified on contract payments without TDS.',
            ],
            [
                'clause' => 'Clause 21(d)',
                'title'  => 'Cash Payments Exceeding ₹10,000 (Section 40A(3))',
                'status' => 'Zero Violation',
                'note'   => 'No bearer cheque or cash expenditure > ₹10,000 in a single day.',
            ],
            [
                'clause' => 'Clause 26',
                'title'  => 'Statutory Payments on Due Dates (Section 43B)',
                'status' => 'Compliant',
                'note'   => 'PF, ESIC & GST deposited before ITR filing due date.',
            ],
            [
                'clause' => 'Clause 31',
                'title'  => 'Loans / Deposits > ₹20,000 (Section 269SS / 269T)',
                'status' => 'Compliant',
                'note'   => 'All loans accepted / repaid via account payee bank instruments.',
            ],
            [
                'clause' => 'Clause 34',
                'title'  => 'TDS / TCS Compliance & Form 26Q/24Q Reconciliation',
                'status' => 'Verified',
                'note'   => 'TDS deposited on or before 7th of following month.',
            ],
            [
                'clause' => 'Clause 44',
                'title'  => 'Breakup of Total Expenditure in GST Entities',
                'status' => 'Computed',
                'note'   => 'Registered entities: ₹1.45 Cr | Unregistered / Exempt: ₹18.4 Lacs.',
            ],
        ];

        return view('ca.audit.index', compact('user', 'clients', 'selectedClient', 'clauses'));
    }

    /**
     * Income Tax & Advance Tax Calculator Hub
     */
    public function incomeTaxIndex(Request $request)
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();

        return view('ca.incometax.index', compact('user', 'clients'));
    }

    /**
     * UDIN Register & Article Assistant Task Management
     */
    public function tasksIndex(Request $request)
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();

        $tasks = collect([]);
        $udins = collect([]);

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('ca_tasks')) {
                $tasks = CaTask::where('ca_user_id', $user->id)->with('client')->latest()->get();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('ca_udins')) {
                $udins = CaUdin::where('ca_user_id', $user->id)->with('client')->latest()->get();
            }
        } catch (\Throwable $e) {}

        return view('ca.tasks.index', compact('user', 'clients', 'tasks', 'udins'));
    }

    /**
     * Store New Practice Task
     */
    public function tasksStore(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'category'     => 'required|string',
            'priority'     => 'required|in:low,medium,high,urgent',
            'assigned_to'  => 'nullable|string|max:150',
            'ca_client_id' => 'nullable|exists:ca_clients,id',
            'due_date'     => 'nullable|date',
            'description'  => 'nullable|string',
        ]);

        $validated['ca_user_id'] = $user->id;
        $validated['status'] = 'todo';

        CaTask::create($validated);

        return back()->with('success', "Task '{$validated['title']}' assigned successfully.");
    }

    /**
     * Update Task Status
     */
    public function tasksUpdate(Request $request, $id)
    {
        $user = Auth::user();
        $task = CaTask::where('ca_user_id', $user->id)->findOrFail($id);
        $status = $request->input('status', 'completed');
        $task->update(['status' => $status]);

        return back()->with('success', "Task marked as {$status}.");
    }

    /**
     * Store ICAI UDIN Entry
     */
    public function udinStore(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'udin_number'          => 'required|string|max:30|unique:ca_udins,udin_number',
            'document_type'        => 'required|string|max:100',
            'generated_date'       => 'required|date',
            'ca_client_id'         => 'nullable|exists:ca_clients,id',
            'document_description' => 'nullable|string',
        ]);

        $validated['ca_user_id'] = $user->id;
        $validated['partner_name'] = $user->name;
        $validated['icai_reg_no'] = $user->permissions_json['icai_reg_no'] ?? null;
        $validated['status'] = 'active';

        CaUdin::create($validated);

        return back()->with('success', "UDIN {$validated['udin_number']} recorded in practice registry.");
    }

    /**
     * CA Professional Fee Billing & Invoicing
     */
    public function billingIndex(Request $request)
    {
        $user = Auth::user();
        $clients = CaClient::where('ca_user_id', $user->id)->orderBy('client_name')->get();

        $invoices = collect([]);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('ca_invoices')) {
                $invoices = CaInvoice::where('ca_user_id', $user->id)->with('client')->latest()->get();
            }
        } catch (\Throwable $e) {}

        return view('ca.billing.index', compact('user', 'clients', 'invoices'));
    }

    /**
     * Create CA Fee Invoice
     */
    public function billingStore(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'ca_client_id'     => 'required|exists:ca_clients,id',
            'service_category' => 'required|string|max:100',
            'subtotal'         => 'required|numeric|min:0',
            'gst_rate'         => 'nullable|numeric|in:0,18',
            'invoice_date'     => 'required|date',
            'due_date'         => 'nullable|date',
            'notes'            => 'nullable|string',
        ]);

        $subtotal = (float)$validated['subtotal'];
        $gstRate = (float)($validated['gst_rate'] ?? 18);
        $tax = round(($subtotal * $gstRate) / 100, 2);
        $cgst = round($tax / 2, 2);
        $sgst = round($tax / 2, 2);
        $totalFee = $subtotal + $tax;

        $invNo = 'CA-FEE/' . date('Y') . '/' . strtoupper(Str::random(5));

        CaInvoice::create([
            'ca_user_id'       => $user->id,
            'ca_client_id'     => $validated['ca_client_id'],
            'invoice_number'   => $invNo,
            'invoice_date'     => $validated['invoice_date'],
            'due_date'         => $validated['due_date'] ?? date('Y-m-d', strtotime('+15 days')),
            'service_category' => $validated['service_category'],
            'subtotal'         => $subtotal,
            'cgst_amount'      => $cgst,
            'sgst_amount'      => $sgst,
            'igst_amount'      => 0.00,
            'total_fee'        => $totalFee,
            'payment_status'   => 'unpaid',
            'paid_amount'      => 0.00,
            'notes'            => $validated['notes'],
        ]);

        return back()->with('success', "CA Fee Invoice {$invNo} generated successfully for ₹" . number_format($totalFee, 2));
    }

    /**
     * CA Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ca.login')->with('info', 'You have been logged out of CA Portal.');
    }
}
