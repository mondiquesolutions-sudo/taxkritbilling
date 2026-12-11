<?php

namespace App\Http\Middleware;

use App\Models\SubscriptionPlan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionFeature
{
    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        $user = $request->user();
        if (!$user || $user->isSuperAdmin()) {
            return $next($request);
        }

        $business = $user->getOrResolveBusiness();
        if ($business && !$business->hasFeature($featureKey)) {
            $label = SubscriptionPlan::AVAILABLE_FEATURES[$featureKey] ?? $featureKey;
            $msg = "Unauthorized Feature: [{$label}] is not included in your current subscription plan. Please upgrade your subscription.";

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'error', 'message' => $msg, 'feature' => $featureKey], 403);
            }

            return redirect()->route('dashboard')->with('error', $msg);
        }

        return $next($request);
    }
}
