<?php

namespace App\Http\Controllers;

use App\Services\DemoDataResetService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoPortalController extends Controller
{
    /**
     * Demo Gateway Landing Page for Website Visitors.
     */
    public function index()
    {
        DemoDataResetService::checkAndAutoReset();
        $status = DemoDataResetService::getResetStatus();

        return view('demo.index', compact('status'));
    }

    /**
     * 1-Click Demo Login (No password required).
     */
    public function login(Request $request)
    {
        DemoDataResetService::checkAndAutoReset();

        $role = $request->query('role', 'business');
        $targetEmail = ($role === 'ca') 
            ? DemoDataResetService::DEMO_CA_EMAIL 
            : DemoDataResetService::DEMO_BUSINESS_EMAIL;

        $user = User::where('email', $targetEmail)->first();

        if (!$user) {
            // Re-seed demo environment if user not found
            DemoDataResetService::resetDemoData();
            $user = User::where('email', $targetEmail)->first();
        }

        if ($user) {
            Auth::login($user);
            session(['is_demo_session' => true]);

            return redirect()->route('dashboard')->with('success', 'Welcome to TaxKrit Business GST ERP Demo! Data resets automatically every 30 minutes.');
        }

        return redirect()->route('demo.index')->with('error', 'Unable to initiate demo session. Please try resetting the demo data.');
    }

    /**
     * 1-Click Manual Demo Reset to Original Clean Data.
     */
    public function reset(Request $request)
    {
        $result = DemoDataResetService::resetDemoData();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json($result);
        }

        return redirect()->back()->with('success', 'Demo data successfully reset to clean original state!');
    }

    /**
     * Real-time timer heartbeat endpoint.
     */
    public function status()
    {
        DemoDataResetService::checkAndAutoReset();
        $status = DemoDataResetService::getResetStatus();

        return response()->json($status);
    }

    /**
     * cPanel Cron endpoint to force reset demo database every 30 minutes.
     * URL: /demo/cron-reset?key=mondique2026
     */
    public function cronReset(Request $request)
    {
        $expectedKey = env('DEMO_RESET_KEY', 'mondique2026');
        if ($request->query('key') !== $expectedKey) {
            return response()->json(['success' => false, 'message' => 'Unauthorized key'], 403);
        }

        $result = DemoDataResetService::resetDemoData();
        return response()->json($result);
    }
}
