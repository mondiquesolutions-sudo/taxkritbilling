<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSoftwareLicense
{
    /**
     * Enforces active software license for Business Web Portal & Android API requests.
     * SuperAdmin bypasses license checks so they can manage tenants.
     */
    public function handle(Request $request, Closure $next, ?string $requiredModule = null): Response
    {
        $user = $request->user();

        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        // Strict Portal Isolation for Web; SuperAdmin Master API access allowed for Android ERP
        if ($user->isSuperAdmin()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                if (!$user->business_id) {
                    $firstBusiness = \App\Models\Business::first();
                    if ($firstBusiness) {
                        $user->business_id = $firstBusiness->id;
                    }
                }
                return $next($request);
            }

            return redirect()->route('superadmin.dashboard');
        }

        $business = $user->getOrResolveBusiness();
        if (!$business || !$business->is_active) {
            return $this->deny($request, 'Your business account is currently inactive. Please contact SuperAdmin.');
        }

        $license = $business->activeLicense;
        if (!$license || !$license->isValid()) {
            $pendingLicense = $business->licenses()->whereIn('status', ['pending_approval', 'pending_verification', 'suspended'])->latest()->first();
            if ($pendingLicense) {
                // If this is a Web Browser request, redirect to the friendly subscription hold view!
                if (!$request->is('api/*') && !$request->expectsJson()) {
                    if (!$request->routeIs('subscription.hold') && !$request->routeIs('logout')) {
                        return redirect()->route('subscription.hold');
                    }
                    return $next($request);
                }
                return $this->deny($request, 'Your subscription payment is currently ON HOLD pending verification by SuperAdmin. An alert has been sent to Support. Your account will be activated once verified.', true);
            }
            return $this->deny($request, 'Your software license has expired or been suspended. Please renew your license key.');
        }

        // Check module-level entitlement if specified
        if ($requiredModule && is_array($license->allowed_modules) && !in_array($requiredModule, $license->allowed_modules, true)) {
            return $this->deny($request, "Your current license plan does not include the [{$requiredModule}] module.");
        }

        // Check Android Device Binding when accessed from Android App
        $androidDeviceId = $request->header('X-Android-Device-Id');
        if ($androidDeviceId) {
            $devices = $license->activated_android_devices ?? [];
            if (!in_array($androidDeviceId, $devices, true)) {
                if (count($devices) >= $license->max_android_devices) {
                    return $this->deny($request, "Maximum allowed Android devices ({$license->max_android_devices}) reached for this license.");
                }
                $devices[] = $androidDeviceId;
                $license->update([
                    'activated_android_devices' => $devices,
                    'last_verified_at'          => now(),
                ]);
            }
        }

        return $next($request);
    }

    protected function deny(Request $request, string $message, bool $isOnHold = false): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'        => 'license_error',
                'license_valid' => false,
                'is_on_hold'    => $isOnHold,
                'message'       => $message,
            ], 403);
        }

        if ($isOnHold && !$request->routeIs('subscription.hold')) {
            return redirect()->route('subscription.hold');
        }

        return response()->view('errors.license-expired', ['message' => $message], 403);
    }
}
