<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Party;
use App\Models\Product;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MobileAndPortalApiController extends Controller
{
    /**
     * Business User Android App & Web Login with License Verification + Device Binding
     * (Client Portal & Vendor Portal Logins Removed; SuperAdmin Isolated)
     */
    public function login(Request $request)
    {
        try {
            $validated = $request->validate([
                'email'             => 'required|email',
                'password'          => 'required|string',
                'android_device_id' => 'nullable|string|max:100',
                'fcm_token'         => 'nullable|string|max:255',
            ]);

            // Ensure personal_access_tokens table exists for Sanctum tokens
            if (!Schema::hasTable('personal_access_tokens')) {
                Schema::create('personal_access_tokens', function ($table) {
                    $table->id();
                    $table->morphs('tokenable');
                    $table->text('name');
                    $table->string('token', 64)->unique();
                    $table->text('abilities')->nullable();
                    $table->timestamp('last_used_at')->nullable();
                    $table->timestamp('expires_at')->nullable()->index();
                    $table->timestamps();
                });
            }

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
                // SuperAdmin Master Access: ensure linked business and active license for mobile access
                $business = $user->business ?? Business::first();
                if (!$business) {
                    $business = Business::create([
                        'business_name' => 'TaxKrit Enterprise Head Office',
                        'trade_name'    => 'TaxKrit GST ERP',
                        'email'         => $user->email,
                        'phone'         => $user->phone ?? '+91 9820000001',
                        'state_code'    => '27',
                        'state_name'    => 'Maharashtra',
                        'city'          => 'Mumbai',
                        'pincode'       => '400001',
                        'address_line1' => 'Headquarters, TaxKrit Plaza',
                    ]);
                }
                if ($user->business_id !== $business->id) {
                    $user->update(['business_id' => $business->id]);
                }

                $license = $business->activeLicense;
                if (!$license || !$license->isValid()) {
                    $plan = SubscriptionPlan::first();
                    $license = License::create([
                        'business_id'          => $business->id,
                        'subscription_plan_id' => $plan?->id ?? 1,
                        'license_key'          => 'VYPR-MASTER-ADMIN-UNLIMITED-KEY',
                        'status'               => 'active',
                        'starts_at'            => now(),
                        'expires_at'           => now()->addYears(10),
                        'max_android_devices'  => 50,
                    ]);
                }
            } else {
                if (!$user->isBusinessUser()) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Only authorized Business Users can sign in to the Business ERP.',
                    ], 403);
                }

                $business = $user->getOrResolveBusiness();

                if (!$user->is_active) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Your user account has been deactivated.',
                    ], 403);
                }

                $license = $business?->activeLicense;
                if (!$license || !$license->isValid()) {
                    $pendingLicense = $business?->licenses()->whereIn('status', ['pending_approval', 'pending_verification', 'suspended'])->latest()->first();
                    if ($pendingLicense) {
                        return response()->json([
                            'status'        => 'subscription_on_hold',
                            'license_valid' => false,
                            'message'       => 'Your subscription payment is currently ON HOLD pending verification by SuperAdmin. We will notify you once verified.',
                        ], 403);
                    }
                    return response()->json([
                        'status'        => 'license_expired',
                        'license_valid' => false,
                        'message'       => 'Software license is expired or inactive. Contact SuperAdmin.',
                    ], 403);
                }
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
        } catch (\Throwable $e) {
            Log::error('API Login Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'status'  => 'error',
                'message' => 'Server authentication error: ' . $e->getMessage(),
            ], 500);
        }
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
     * User Android App & Web Logout (Revokes Current Sanctum Token)
     */
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            if ($user) {
                // Delete the current access token being used
                $user->currentAccessToken()?->delete();
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'User logged out successfully. Access token has been revoked.',
            ]);
        } catch (\Throwable $e) {
            Log::error('API Logout Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Error during logout: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * KPI Summary for Business User Android App
     */
    public function dashboardSummary(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        if (!$business) {
            return response()->json(['status' => 'error', 'message' => 'No authorized business account linked.'], 403);
        }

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
            'license'          => $business->activeLicense?->loadMissing('plan'),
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
