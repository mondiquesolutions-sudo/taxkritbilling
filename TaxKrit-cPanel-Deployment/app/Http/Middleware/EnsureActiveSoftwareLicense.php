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

        // Strict Portal Isolation: SuperAdmin accounts belong exclusively to the SuperAdmin Portal (/superadmin/*)
        // and cannot cross over into tenant Business, Client, or Vendor ERP modules.
        if ($user->isSuperAdmin()) {
            return $request->expectsJson()
                ? response()->json([
                    'status'  => 'portal_isolation_error',
                    'message' => 'SuperAdmin accounts are strictly isolated and cannot switch into Business or Client ERP modules.',
                ], 403)
                : redirect()->route('superadmin.dashboard');
        }

        $business = $user->business;
        if (!$business || !$business->is_active) {
            return $this->deny($request, 'Your business account is currently inactive. Please contact SuperAdmin.');
        }

        $license = $business->activeLicense;
        if (!$license || !$license->isValid()) {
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

    protected function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status'       => 'license_error',
                'license_valid'=> false,
                'message'      => $message,
            ], 403);
        }

        return response()->view('errors.license-expired', ['message' => $message], 403);
    }
}
