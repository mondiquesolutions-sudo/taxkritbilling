<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Party;
use App\Services\GstCalculationAndReportService;
use App\Services\GstLookupApiService;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    public function __construct(protected GstLookupApiService $gstLookup) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        $type = $request->query('type'); // client, vendor, or null for all

        $query = Party::where('business_id', $business->id)->latest();
        if (in_array($type, ['client', 'vendor'], true)) {
            $query->whereIn('party_type', [$type, 'both']);
        }

        $parties = $query->get();
        $states = GstCalculationAndReportService::GST_STATES;

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'parties' => $parties,
            ]);
        }

        return view('parties.index', compact('parties', 'states', 'type'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        if (!$request->has('phone') || empty($request->input('phone'))) {
            $request->merge(['phone' => '9999999999']);
        }
        if (!$request->has('gst_registration_type') || empty($request->input('gst_registration_type'))) {
            $request->merge(['gst_registration_type' => 'unregistered']);
        }
        if (!$request->has('billing_state_code') || empty($request->input('billing_state_code'))) {
            $request->merge(['billing_state_code' => $business->state_code ?? '27']);
        }

        $validated = $request->validate([
            'party_type'            => 'required|in:client,vendor,both',
            'name'                  => 'required|string|max:200',
            'company_name'          => 'nullable|string|max:200',
            'contact_person'        => 'nullable|string|max:150',
            'email'                 => 'nullable|email|max:150',
            'phone'                 => 'required|string|max:25',
            'whatsapp_number'       => 'nullable|string|max:25',
            'gst_registration_type' => 'required|in:registered_regular,registered_composition,unregistered,consumer,overseas,sez',
            'gstin'                 => 'nullable|string|max:20',
            'pan_number'            => 'nullable|string|max:15',
            'fssai_license'         => 'nullable|string|max:30',
            'duns_number'           => 'nullable|string|max:20',
            'iec_code'              => 'nullable|string|max:20',
            'cin_number'            => 'nullable|string|max:30',
            'billing_address'       => 'nullable|string',
            'billing_city'          => 'nullable|string|max:100',
            'billing_state_code'    => 'required|string|max:5',
            'billing_pincode'       => 'nullable|string|max:15',
            'shipping_address'      => 'nullable|string',
            'shipping_city'         => 'nullable|string|max:100',
            'shipping_state_code'   => 'nullable|string|max:5',
            'shipping_pincode'      => 'nullable|string|max:15',
            'same_as_billing'       => 'nullable|boolean',
            'credit_limit'          => 'nullable|numeric|min:0',
            'credit_period_days'    => 'nullable|integer|min:0',
            'opening_balance'       => 'nullable|numeric|min:0',
            'opening_balance_type'  => 'nullable|in:receivable,payable',
            'bank_account_number'   => 'nullable|string|max:50',
            'bank_ifsc_code'        => 'nullable|string|max:20',
            'bank_name'             => 'nullable|string|max:150',
            'upi_id'                => 'nullable|string|max:100',
        ]);

        $count = Party::where('business_id', $business->id)->count() + 1;
        $prefix = $validated['party_type'] === 'vendor' ? 'VND-' : 'CLT-';

        $opening = (float) ($validated['opening_balance'] ?? 0);
        $balType = $validated['opening_balance_type'] ?? ($validated['party_type'] === 'vendor' ? 'payable' : 'receivable');

        $billingStateName = GstCalculationAndReportService::GST_STATES[$validated['billing_state_code']] ?? 'Maharashtra';
        $sameAsBilling = $request->boolean('same_as_billing') || empty($validated['shipping_address']);

        $shippingAddress   = $sameAsBilling ? ($validated['billing_address'] ?? null) : ($validated['shipping_address'] ?? null);
        $shippingCity      = $sameAsBilling ? ($validated['billing_city'] ?? null) : ($validated['shipping_city'] ?? null);
        $shippingStateCode = $sameAsBilling ? $validated['billing_state_code'] : ($validated['shipping_state_code'] ?? $validated['billing_state_code']);
        $shippingStateName = GstCalculationAndReportService::GST_STATES[$shippingStateCode] ?? $billingStateName;
        $shippingPincode   = $sameAsBilling ? ($validated['billing_pincode'] ?? null) : ($validated['shipping_pincode'] ?? null);

        unset($validated['same_as_billing']);

        $party = Party::create(array_merge($validated, [
            'business_id'         => $business->id,
            'party_code'          => $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT),
            'billing_state_name'  => $billingStateName,
            'shipping_address'    => $shippingAddress,
            'shipping_city'       => $shippingCity,
            'shipping_state_code' => $shippingStateCode,
            'shipping_state_name' => $shippingStateName,
            'shipping_pincode'    => $shippingPincode,
            'current_receivable'  => $balType === 'receivable' ? $opening : 0.00,
            'current_payable'     => $balType === 'payable' ? $opening : 0.00,
            'portal_access'       => false,
        ]));

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'party' => $party], 201)
            : back()->with('success', ucfirst($party->party_type) . " [{$party->name}] saved with Billing & Shipping Addresses.");
    }

    /**
     * Update Client / Vendor Profile (Billing Address, Shipping Address, GSTIN & Contact Details)
     */
    public function update(Request $request, Party $party)
    {
        abort_if($party->business_id !== $request->user()->business_id, 403);

        $validated = $request->validate([
            'name'                => 'required|string|max:200',
            'company_name'        => 'nullable|string|max:200',
            'contact_person'      => 'nullable|string|max:150',
            'email'               => 'nullable|email|max:150',
            'phone'               => 'required|string|max:25',
            'whatsapp_number'     => 'nullable|string|max:25',
            'gstin'               => 'nullable|string|max:20',
            'pan_number'          => 'nullable|string|max:15',
            'fssai_license'       => 'nullable|string|max:30',
            'billing_address'     => 'nullable|string',
            'billing_city'        => 'nullable|string|max:100',
            'billing_state_code'  => 'required|string|max:5',
            'billing_pincode'     => 'nullable|string|max:15',
            'shipping_address'    => 'nullable|string',
            'shipping_city'       => 'nullable|string|max:100',
            'shipping_state_code' => 'nullable|string|max:5',
            'shipping_pincode'    => 'nullable|string|max:15',
            'same_as_billing'     => 'nullable|boolean',
            'credit_limit'        => 'nullable|numeric|min:0',
            'credit_period_days'  => 'nullable|integer|min:0',
        ]);

        $billingStateName = GstCalculationAndReportService::GST_STATES[$validated['billing_state_code']] ?? 'Maharashtra';
        $sameAsBilling = $request->boolean('same_as_billing');

        $shippingAddress   = $sameAsBilling ? ($validated['billing_address'] ?? null) : ($validated['shipping_address'] ?? null);
        $shippingCity      = $sameAsBilling ? ($validated['billing_city'] ?? null) : ($validated['shipping_city'] ?? null);
        $shippingStateCode = $sameAsBilling ? $validated['billing_state_code'] : ($validated['shipping_state_code'] ?? $validated['billing_state_code']);
        $shippingStateName = GstCalculationAndReportService::GST_STATES[$shippingStateCode] ?? $billingStateName;
        $shippingPincode   = $sameAsBilling ? ($validated['billing_pincode'] ?? null) : ($validated['shipping_pincode'] ?? null);

        unset($validated['same_as_billing']);

        $party->update(array_merge($validated, [
            'billing_state_name'  => $billingStateName,
            'shipping_address'    => $shippingAddress,
            'shipping_city'       => $shippingCity,
            'shipping_state_code' => $shippingStateCode,
            'shipping_state_name' => $shippingStateName,
            'shipping_pincode'    => $shippingPincode,
        ]));

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'party' => $party->fresh()])
            : back()->with('success', "Client/Vendor Profile [{$party->name}] Billing & Shipping Address updated!");
    }

    /**
     * Client & Vendor Statement / Ledger with all Invoices, Purchase Orders, Returns & Payments
     */
    public function showLedger(Request $request, Party $party)
    {
        abort_if($party->business_id !== $request->user()->business_id, 403);

        $party->load(['invoices' => fn ($q) => $q->latest('document_date'), 'payments' => fn ($q) => $q->latest('payment_date')]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'party' => $party])
            : view('parties.ledger', compact('party'));
    }

    // =========================================================================
    // GSTIN LOOKUP API — Instant offline parsing + live GST API verification
    // =========================================================================

    /**
     * Lookup GSTIN and return business name, state, PAN, address, pincode.
     * GET /parties/lookup-gstin/{gstin}
     */
    public function lookupGstin(Request $request, string $gstin)
    {
        $gstin    = strtoupper(trim($gstin));
        $provider = $request->query('provider') ?: $request->input('provider');
        $result   = $this->gstLookup->lookupGstin($gstin, $provider);

        // Normalize response so client-side javascript can access fields reliably
        $response = array_merge($result, [
            'success'       => $result['success'] ?? ($result['valid'] ?? false),
            'valid'         => $result['valid'] ?? false,
            'provider_used' => $result['provider'] ?? 'gstzen',
            'data'          => $result,
        ]);

        return response()->json($response);
    }

    /**
     * Auto-create or update party from GSTIN lookup data, store billing & shipping address.
     * POST /parties/gstin-autofill
     */
    public function gstnAutoFill(Request $request)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $request->validate([
            'gstin'           => 'required|string|size:15',
            'party_type'      => 'nullable|in:client,vendor,both',
            'phone'           => 'nullable|string|max:25',
            'save_as_party'   => 'nullable|boolean',
        ]);

        $gstin  = strtoupper(trim($request->input('gstin')));
        $result = $this->gstLookup->lookupGstin($gstin);

        if (!$result['valid']) {
            return response()->json(['status' => 'error', 'message' => $result['message']], 422);
        }

        // If requested, save the party
        if ($request->boolean('save_as_party') && !empty($result['legal_name'])) {
            $stateCode = $result['state_code'];
            $stateName = GstLookupApiService::STATE_CODES[$stateCode] ?? 'Maharashtra';

            $existing = Party::where('business_id', $business->id)
                ->where('gstin', $gstin)
                ->first();

            if (!$existing) {
                $count      = Party::where('business_id', $business->id)->count() + 1;
                $partyType  = $request->input('party_type', 'client');
                $prefix     = $partyType === 'vendor' ? 'VND-' : 'CLT-';

                $party = Party::create([
                    'business_id'           => $business->id,
                    'party_code'            => $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT),
                    'party_type'            => $partyType,
                    'name'                  => $result['trade_name'] ?? $result['legal_name'],
                    'company_name'          => $result['legal_name'] ?? '',
                    'phone'                 => $request->input('phone', '0000000000'),
                    'gstin'                 => $gstin,
                    'pan_number'            => $result['pan_number'] ?? '',
                    'gst_registration_type' => 'registered_regular',
                    'billing_address'       => $result['address'] ?? '',
                    'billing_city'          => $result['city'] ?? '',
                    'billing_state_code'    => $stateCode,
                    'billing_state_name'    => $stateName,
                    'billing_pincode'       => $result['pincode'] ?? '',
                    'shipping_address'      => $result['address'] ?? '',
                    'shipping_city'         => $result['city'] ?? '',
                    'shipping_state_code'   => $stateCode,
                    'shipping_state_name'   => $stateName,
                    'shipping_pincode'      => $result['pincode'] ?? '',
                    'current_receivable'    => 0.00,
                    'current_payable'       => 0.00,
                    'portal_access'         => false,
                ]);

                $result['party_created'] = true;
                $result['party']         = ['id' => $party->id, 'name' => $party->name];
            } else {
                // Update existing party addresses from latest API data
                if (!empty($result['address'])) {
                    $existing->update([
                        'billing_address'    => $result['address'],
                        'billing_city'       => $result['city'] ?? $existing->billing_city,
                        'billing_pincode'    => $result['pincode'] ?? $existing->billing_pincode,
                        'shipping_address'   => $result['address'],
                        'shipping_city'      => $result['city'] ?? $existing->shipping_city,
                        'shipping_pincode'   => $result['pincode'] ?? $existing->shipping_pincode,
                    ]);
                }
                $result['party_created'] = false;
                $result['party']         = ['id' => $existing->id, 'name' => $existing->name];
            }
        }

        return response()->json(['status' => 'success', 'result' => $result]);
    }

    /**
     * Delete a Party (Client / Vendor) if no invoices or payments are linked.
     */
    public function destroy(Request $request, Party $party)
    {
        $user     = $request->user();
        $business = $user?->getOrResolveBusiness();
        abort_if(!$business || $party->business_id !== $business->id, 403);

        if ($party->invoices()->exists() || $party->payments()->exists()) {
            $msg = "Cannot delete \"{$party->name}\" because it has existing invoices or payment records.";
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $name = $party->name;
        $party->delete();

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => "Party \"{$name}\" deleted successfully."])
            : back()->with('success', "Party \"{$name}\" deleted successfully.");
    }
}
