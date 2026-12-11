<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Services\GstCalculationAndReportService;
use App\Services\GstLookupApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GST API & Guest API Controller
 * 
 * Powered by:
 * 1. GstZEN API (Official Primary Provider: https://www.gstzen.in/)
 * 2. Sandbox.co.in GST API (Secondary Provider: https://sandbox.co.in/)
 * 3. MasterGST API (Alternate Provider: https://www.mastergst.com/)
 * 4. GSTINAPI.in (Alternate Provider: https://www.gstinapi.in/)
 * 5. Instant Offline Checksum & State/PAN Entity Parser (Zero Downtime Fallback)
 */
class GstApiController extends Controller
{
    public function __construct(
        protected GstLookupApiService $gstLookup,
        protected GstCalculationAndReportService $gstCalc
    ) {}

    /**
     * Look up / Verify GSTIN with GstZEN and Alternate Provider Fallback
     * 
     * GET /api/v1/gstin/{gstin}
     * GET /api/v1/gst/{gstin}
     * POST /api/v1/gstin/lookup
     * GET /api/v1/guest/gstin/{gstin}
     * POST /api/v1/guest/gstin-lookup
     * 
     * Query Parameters:
     * - provider: (optional) 'gstzen' | 'sandbox' | 'mastergst' | 'gstinapi' | 'auto'
     */
    public function lookup(Request $request, ?string $gstin = null): JsonResponse
    {
        $gstin = $gstin ?: $request->input('gstin');

        if (empty($gstin)) {
            return response()->json([
                'success' => false,
                'status'  => 'error',
                'message' => 'Please provide a valid 15-character Indian GSTIN.',
            ], 422);
        }

        $gstin = strtoupper(trim($gstin));
        $preferredProvider = $request->input('provider') ?: $request->query('provider');

        // Query via GstZEN API with automatic fallback to alternate providers
        $result = $this->gstLookup->lookupGstin($gstin, $preferredProvider);

        $httpCode = ($result['valid'] ?? false) ? 200 : 422;

        return response()->json([
            'success'       => $result['valid'] ?? false,
            'status'        => ($result['valid'] ?? false) ? 'success' : 'invalid',
            'provider_used' => $result['provider'] ?? ($result['source'] ?? 'unknown'),
            'data'          => $result,
        ], $httpCode);
    }

    /**
     * Get Return Filing Compliance Track (GSTR-1, GSTR-3B) via GstZEN
     * GET /api/v1/gstin/{gstin}/filing-status
     * GET /api/v1/guest/gstin/{gstin}/filing-status
     */
    public function filingStatus(Request $request, string $gstin): JsonResponse
    {
        $gstin = strtoupper(trim($gstin));
        $fy = $request->query('fy') ?: $request->input('fy');

        $status = $this->gstLookup->getReturnFilingStatus($gstin, $fy);

        if ($status && !empty($status['filing_status'])) {
            return response()->json([
                'success'       => true,
                'status'        => 'success',
                'gstin'         => $gstin,
                'provider'      => 'gstzen',
                'filing_status' => $status['filing_status'],
            ]);
        }

        return response()->json([
            'success'  => false,
            'status'   => 'not_available',
            'gstin'    => $gstin,
            'provider' => 'gstzen',
            'message'  => 'Return filing track not available or GstZEN API key unconfigured.',
        ], 404);
    }

    /**
     * List all supported GST API Providers and their operational status
     * GET /api/v1/gst/providers
     */
    public function providers(): JsonResponse
    {
        $data = $this->gstLookup->getAvailableProviders();

        return response()->json([
            'success' => true,
            'status'  => 'success',
            'data'    => $data,
        ]);
    }

    /**
     * Test connection to a GST API Provider
     * POST /api/v1/gst/test-provider
     */
    public function testProvider(Request $request): JsonResponse
    {
        $provider = $request->input('provider', 'gstzen');
        $apiKey   = $request->input('api_key');

        $res = $this->gstLookup->testProvider($provider, $apiKey);

        return response()->json($res);
    }

    /**
     * Instant GST Tax Calculation API (Intra-State vs Inter-State)
     * POST /api/v1/guest/calculate-gst
     * POST /api/v1/gst/calculate
     */
    public function calculate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount'         => 'required|numeric|min:0',
            'gst_rate'       => 'required|numeric|min:0|max:40',
            'supplier_state' => 'nullable|string|max:5',
            'buyer_state'    => 'nullable|string|max:5',
            'is_inter_state' => 'nullable|boolean',
        ]);

        $amount  = (float) $validated['amount'];
        $gstRate = (float) $validated['gst_rate'];

        $isInterState = $validated['is_inter_state'] ?? null;
        if ($isInterState === null) {
            $supp = $validated['supplier_state'] ?? '27';
            $buy  = $validated['buyer_state'] ?? '27';
            $isInterState = ($supp !== $buy);
        }

        $calc = $this->gstCalc->calculateItemGst($amount, 1, 0, $gstRate, (bool) $isInterState);

        return response()->json([
            'success' => true,
            'status'  => 'success',
            'data'    => array_merge($calc, [
                'taxable_amount' => $amount,
                'gst_rate'       => $gstRate,
                'is_inter_state' => (bool) $isInterState,
                'supply_type'    => $isInterState ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)',
            ]),
        ]);
    }

    /**
     * Get All Indian GST States & Union Territories
     * GET /api/v1/guest/states
     * GET /api/v1/gst/states
     */
    public function states(): JsonResponse
    {
        $states = GstCalculationAndReportService::GST_STATES;
        $formatted = [];
        foreach ($states as $code => $name) {
            $formatted[] = [
                'state_code' => $code,
                'state_name' => $name,
                'display'    => "{$code} - {$name}",
            ];
        }

        return response()->json([
            'success' => true,
            'status'  => 'success',
            'total'   => count($formatted),
            'states'  => $formatted,
        ]);
    }

    /**
     * Live Active Subscription Plans (For Guest User Registration / Pricing Portal)
     * GET /api/v1/guest/plans
     */
    public function plans(): JsonResponse
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('price_yearly', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'status'  => 'success',
            'plans'   => $plans,
        ]);
    }
}
