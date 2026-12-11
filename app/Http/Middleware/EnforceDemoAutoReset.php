<?php

namespace App\Http\Middleware;

use App\Services\DemoDataResetService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnforceDemoAutoReset
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isDemoUser = Auth::check() && in_array(Auth::user()->email, [
            DemoDataResetService::DEMO_BUSINESS_EMAIL,
            DemoDataResetService::DEMO_CA_EMAIL,
        ]);

        $isDemoRoute = $request->is('demo*');

        if ($isDemoUser || $isDemoRoute) {
            // Check if 30 minutes have elapsed, auto-reset if needed
            DemoDataResetService::checkAndAutoReset();

            // Share demo status variables with all views
            $status = DemoDataResetService::getResetStatus();
            View::share('isDemoMode', true);
            View::share('demoResetStatus', $status);
        }

        return $next($request);
    }
}
