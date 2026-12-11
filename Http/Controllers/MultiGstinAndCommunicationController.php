<?php

namespace App\Http\Controllers;

use App\Models\BusinessBranch;
use App\Models\User;
use App\Services\GstCalculationAndReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        // Strict Portal Isolation: SuperAdmin accounts cannot log in via the Business Login Page
        if ($user->isSuperAdmin()) {
            return back()->withErrors([
                'email' => 'SuperAdmin accounts are isolated and must sign in exclusively at /superadmin/login.',
            ])->withInput();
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
}
