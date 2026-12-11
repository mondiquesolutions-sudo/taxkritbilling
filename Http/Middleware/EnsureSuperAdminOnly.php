<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminOnly
{
    /**
     * Strictly restricts `/superadmin/*` Web & API routes to Global SuperAdmin users only.
     * Blocks Business Users, Accountants, Sales Staff, Clients, and Vendors.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => 'SuperAdmin authentication required.'], 401)
                : redirect()->route('superadmin.login');
        }

        if (!$user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'forbidden',
                    'message' => 'Access denied. Business, Client, and Vendor accounts cannot access the SuperAdmin Portal.',
                ], 403);
            }

            return redirect()->route('invoices.index')
                ->withErrors(['access' => 'Access denied. The SuperAdmin Portal is strictly isolated from Business & Client accounts.']);
        }

        return $next($request);
    }
}
