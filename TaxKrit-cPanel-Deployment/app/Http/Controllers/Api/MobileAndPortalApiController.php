<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Party;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MobileAndPortalApiController extends Controller
{
    /**
     * Business User Android App & Web Login with License Verification + Device Binding
     * (Client Portal & Vendor Portal Logins Removed; SuperAdmin Isolated)
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'             => 'required|email',
            'password'          => 'required|string',
            'android_device_id' => 'nullable|string|max:100',
            'fcm_token'         => 'nullable|string|max:255',
        ]);

        $user = User::with(['business.activeLicense.plan', 'business.branches', 'branches', 'defaultBranch'])
            ->where('email', $validated['email'])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if ($user->isSuperAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'SuperAdmin accounts must sign in via the isolated SuperAdmin Console.',
            ], 403);
        }

        if (!$user->isBusinessUser()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Only authorized Business Users can sign in to the Business ERP.',
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Your user account has been deactivated.',
            ], 403);
        }

        $license = $user->business?->activeLicense;
        if (!$license || !$license->isValid()) {
            return response()->json([
                'status'        => 'license_expired',
                'license_valid' => false,
                'message'       => 'Software license is expired or inactive. Contact SuperAdmin.',
            ], 403);
        }

        $user->update([
            'android_device_id' => $validated['android_device_id'] ?? $user->android_device_id,
            'fcm_token'         => $validated['fcm_token'] ?? $user->fcm_token,
            'last_login_at'     => now(),
        ]);

        $token = $user->createToken('business-erp-android-client')->plainTextToken;

        $allowedBranches = $user->branches->isNotEmpty()
            ? $user->branches
            : ($user->business?->branches ?? collect());

        return response()->json([
            'status'       => 'success',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'role'              => $user->role,
                'default_branch_id' => $user->default_branch_id,
                'permissions'       => $user->permissions_json,
            ],
            'business'         => $user->business,
            'invoice_settings' => $user->business?->resolved_invoice_settings,
            'allowed_branches' => $allowedBranches,
            'active_branch'    => $user->defaultBranch ?? $allowedBranches->first(),
            'license'          => $user->business?->activeLicense,
        ]);
    }

    /**
     * Public / Android License Key Heartbeat Verification
     */
    public function verifyLicenseKey(Request $request)
    {
        $validated = $request->validate([
            'license_key'       => 'required|string',
            'android_device_id' => 'nullable|string',
        ]);

        $license = License::with(['business', 'plan'])
            ->where('license_key', $validated['license_key'])
            ->first();

        if (!$license) {
            return response()->json([
                'status'        => 'error',
                'license_valid' => false,
                'message'       => 'Invalid License Key.',
            ], 404);
        }

        return response()->json([
            'status'          => 'success',
            'license_valid'   => $license->isValid(),
            'license_key'     => $license->license_key,
            'license_status'  => $license->status,
            'days_remaining'  => $license->daysRemaining(),
            'expires_at'      => $license->expires_at->toIso8601String(),
            'business_name'   => $license->business?->business_name,
            'plan_name'       => $license->plan?->name,
            'allowed_modules' => $license->allowed_modules,
        ]);
    }

    /**
     * KPI Summary for Business User Android App
     */
    public function dashboardSummary(Request $request)
    {
        $user = $request->user();
        $business = $user->business;

        $salesTotal = Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->where('document_status', '!=', 'cancelled')
            ->sum('grand_total');

        $purchaseTotal = Invoice::where('business_id', $business->id)
            ->where('document_type', 'purchase_bill')
            ->where('document_status', '!=', 'cancelled')
            ->sum('grand_total');

        $totalReceivables = Party::where('business_id', $business->id)->sum('current_receivable');
        $totalPayables = Party::where('business_id', $business->id)->sum('current_payable');
        $lowStockItems = Product::where('business_id', $business->id)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->count();

        return response()->json([
            'status'           => 'success',
            'portal_mode'      => $user->role,
            'business'         => $business,
            'invoice_settings' => $business->resolved_invoice_settings,
            'license'          => $business->activeLicense,
            'kpis'             => [
                'total_sales'       => round((float) $salesTotal, 2),
                'total_purchases'   => round((float) $purchaseTotal, 2),
                'total_receivables' => round((float) $totalReceivables, 2),
                'total_payables'    => round((float) $totalPayables, 2),
                'low_stock_alerts'  => $lowStockItems,
                'total_clients'     => Party::where('business_id', $business->id)->whereIn('party_type', ['client', 'both'])->count(),
                'total_vendors'     => Party::where('business_id', $business->id)->whereIn('party_type', ['vendor', 'both'])->count(),
                'total_products'    => Product::where('business_id', $business->id)->count(),
            ],
        ]);
    }
}
