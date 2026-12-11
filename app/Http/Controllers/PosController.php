<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessBranch;
use App\Models\BusinessBankAccount;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentGatewayConfig;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\Unit;
use App\Services\InvoiceLifecycleService;
use App\Services\MultiPaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function __construct(
        protected InvoiceLifecycleService $invoiceService,
        protected MultiPaymentGatewayService $gatewayService
    ) {}

    /**
     * Dedicated POS Billing Terminal.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            $business = Business::first() ?: Business::create([
                'business_name'  => ($user?->company_name ?: ($user?->name . ' Store')),
                'trade_name'     => $user?->name ?: 'POS Counter',
                'business_type'  => 'proprietorship',
                'email'          => $user?->email ?: 'pos@taxkrit.info',
                'phone'          => $user?->phone ?: '9999999999',
                'state_code'     => '27',
                'state_name'     => 'Maharashtra',
                'city'           => 'Mumbai',
                'pincode'        => '400001',
                'address_line1'  => 'Main Counter Office',
                'invoice_prefix' => 'POS/',
                'is_active'      => true,
            ]);
            if ($user) {
                $user->update(['business_id' => $business->id]);
            }
        }

        try {
            $branches = $business->branches()->where('is_active', true)->get();
        } catch (\Throwable) {
            $branches = collect([]);
        }

        $activeBranchId = $request->query('branch_id') ?? session('active_branch_id') ?? $user?->default_branch_id ?? $branches->first()?->id;
        $activeBranch = $branches->firstWhere('id', $activeBranchId) ?? $branches->first();

        // Products with barcodes, SKU, pricing, stock and units
        try {
            $products = Product::with(['primaryUnit', 'secondaryUnit', 'group'])
                ->where('business_id', $business->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            $products = Product::where('business_id', $business->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        try {
            $categories = ProductGroup::where('business_id', $business->id)->orderBy('name')->get();
        } catch (\Throwable) {
            $categories = collect([]);
        }

        try {
            $parties = Party::where('business_id', $business->id)
                ->whereIn('party_type', ['client', 'both'])
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            $parties = collect([]);
        }

        // Default or create Walk-in / Cash Customer if none exists
        $walkInCustomer = $parties->firstWhere('name', 'Cash Customer / Walk-in')
            ?: $parties->firstWhere('party_type', 'client')
            ?: $parties->first();

        if (!$walkInCustomer) {
            try {
                $walkInCustomer = Party::firstOrCreate(
                    [
                        'business_id' => $business->id,
                        'name'        => 'Cash Customer / Walk-in',
                    ],
                    [
                        'party_type'         => 'client',
                        'party_code'         => 'CLT-WALKIN',
                        'billing_state_code' => $activeBranch?->state_code ?: ($business->state_code ?: '07'),
                        'billing_state_name' => $activeBranch?->state_name ?: ($business->state_name ?: 'Delhi'),
                        'billing_address'    => 'Counter Sale / Walk-in Customer',
                        'phone'              => $business->phone ?: '9999999999',
                        'is_active'          => true,
                    ]
                );
            } catch (\Throwable) {
                $walkInCustomer = new Party([
                    'id'                 => 1,
                    'business_id'        => $business->id,
                    'name'               => 'Cash Customer / Walk-in',
                    'party_type'         => 'client',
                    'party_code'         => 'CLT-WALKIN',
                    'billing_state_code' => '07',
                    'billing_state_name' => 'Delhi',
                ]);
            }
        }

        try {
            $bankAccounts = BusinessBankAccount::where('business_id', $business->id)->get();
            $defaultBank = $bankAccounts->firstWhere('is_default', true) ?? $bankAccounts->first();
        } catch (\Throwable) {
            $bankAccounts = collect([]);
            $defaultBank = null;
        }

        $nextPosNumber = 'POS-' . strtoupper(Str::random(4)) . '-' . now()->format('ymdHi');

        // Recent POS sales today
        try {
            $recentInvoices = Invoice::with(['party', 'payments'])
                ->where('business_id', $business->id)
                ->whereDate('document_date', now())
                ->latest('id')
                ->take(10)
                ->get();
        } catch (\Throwable) {
            $recentInvoices = collect([]);
        }

        return view('pos.index', compact(
            'business',
            'branches',
            'activeBranch',
            'activeBranchId',
            'products',
            'categories',
            'parties',
            'walkInCustomer',
            'bankAccounts',
            'defaultBank',
            'nextPosNumber',
            'recentInvoices'
        ));
    }

    /**
     * Fast JSON product search API for live scanner/search box.
     */
    public function search(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            return response()->json([]);
        }

        $q = trim((string) $request->query('q', ''));

        if (empty($q)) {
            return response()->json([]);
        }

        $products = Product::with(['primaryUnit', 'secondaryUnit', 'group'])
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->where(function ($sub) use ($q) {
                $sub->where('barcode', $q)
                    ->orWhere('sku', $q)
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('hsn_sac_code', $q);
            })
            ->take(20)
            ->get();

        return response()->json($products);
    }

    /**
     * Instant POS Checkout & Payment Processing.
     */
    public function checkout(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'branch_id'        => 'nullable|exists:business_branches,id',
            'party_id'         => 'required|exists:parties,id',
            'bank_account_id'  => 'nullable|exists:business_bank_accounts,id',
            'document_date'    => 'required|date',
            'payment_mode'     => 'required|in:cash,upi,card,bank_transfer',
            'amount_tendered'  => 'nullable|numeric|min:0',
            'change_returned'  => 'nullable|numeric|min:0',
            'notes'            => 'nullable|string|max:255',
            'items'            => 'required|array|min:1',
            'items.*.product_id'       => 'required|exists:products,id',
            'items.*.unit_id'          => 'required|exists:units,id',
            'items.*.quantity'         => 'required|numeric|min:0.001',
            'items.*.unit_price'       => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'         => 'nullable|numeric|min:0|max:100',
        ]);

        return DB::transaction(function () use ($business, $user, $validated) {
            $branchId = !empty($validated['branch_id'])
                ? $validated['branch_id']
                : (session('active_branch_id') ?: $user->default_branch_id ?: null);

            $branch = $branchId ? BusinessBranch::where('business_id', $business->id)->find($branchId) : null;
            $posPrefix = $branch?->invoice_prefix ?: 'POS';

            // Generate clean sequential POS document number
            $today = now()->format('ymd');
            $countToday = Invoice::where('business_id', $business->id)
                ->whereDate('created_at', now())
                ->count() + 1;
            $docNumber = $posPrefix . '-' . $today . '-' . str_pad((string) $countToday, 4, '0', STR_PAD_LEFT);

            // 1. Create Document using InvoiceLifecycleService
            $invoiceData = [
                'document_type'              => 'sales_invoice',
                'document_number'            => $docNumber,
                'document_date'              => $validated['document_date'] ?? now()->format('Y-m-d'),
                'party_id'                   => $validated['party_id'],
                'branch_id'                  => $branchId,
                'bank_account_id'            => $validated['bank_account_id'] ?? null,
                'place_of_supply_state_code' => $branch?->state_code ?: $business->state_code,
                'created_by'                 => $user->id,
                'notes'                      => trim(($validated['notes'] ?? '') . ' [POS Billing Counter]'),
                'items'                      => $validated['items'],
            ];

            $invoice = $this->invoiceService->createDocument($business, $invoiceData);

            // 2. Record Instant Settlement Payment
            $paidAmount = (float) $invoice->grand_total;
            if ($paidAmount > 0) {
                $paymentMode = $validated['payment_mode'];
                $paymentRef = 'POS/' . strtoupper($paymentMode) . '/' . $invoice->document_number;

                $this->invoiceService->recordPayment($business, [
                    'invoice_id'      => $invoice->id,
                    'party_id'        => $invoice->party_id,
                    'bank_account_id' => $invoice->bank_account_id,
                    'payment_date'    => $invoice->document_date->format('Y-m-d'),
                    'amount'          => $paidAmount,
                    'payment_mode'    => $paymentMode,
                    'reference_notes' => $paymentRef . ($validated['amount_tendered'] ? ' (Tendered: ₹' . number_format((float)$validated['amount_tendered'], 2) . ', Change: ₹' . number_format((float)($validated['change_returned'] ?? 0), 2) . ')' : ''),
                ]);
            }

            return response()->json([
                'status'       => 'success',
                'message'      => "POS Sale #{$invoice->document_number} billed successfully!",
                'invoice_id'   => $invoice->id,
                'invoice_no'   => $invoice->document_number,
                'grand_total'  => (float) $invoice->grand_total,
                'receipt_url'  => route('pos.receipt', $invoice->id),
            ]);
        });
    }

    /**
     * High-Speed Thermal Receipt View (80mm & 58mm).
     */
    public function receipt(Request $request, Invoice $invoice)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business || $invoice->business_id !== $business->id, 403);

        $invoice->load(['party', 'items.product', 'items.unit', 'branch', 'bankAccount', 'payments']);

        $branch = $invoice->branch;
        $sellerName = $business->business_name;
        $branchSubtitle = ($branch && !$branch->is_head_office) ? $branch->branch_name : null;
        $sellerAddress = $branch?->address_line1 ?: $business->address_line1;
        $sellerCity = $branch?->city ?: $business->city;
        $sellerStateName = $branch?->state_name ?: $business->state_name;
        $sellerStateCode = $branch?->state_code ?: $business->state_code;
        $sellerPincode = $branch?->pincode ?: $business->pincode;
        $sellerGstin = $branch?->gstin ?: $business->gstin;
        $sellerPhone = $branch?->phone ?: $business->phone;

        $selectedBank = $invoice->bankAccount ?? $business->bankAccounts()->where('is_default', true)->first();
        $upiId = $selectedBank?->upi_id ?: ($business->upi_id ?? '');

        $latestPayment = $invoice->payments->first();
        $paperWidth = $request->query('width', '80mm'); // '80mm' or '58mm'

        return view('pos.receipt', compact(
            'invoice',
            'business',
            'branch',
            'sellerName',
            'branchSubtitle',
            'sellerAddress',
            'sellerCity',
            'sellerStateName',
            'sellerStateCode',
            'sellerPincode',
            'sellerGstin',
            'sellerPhone',
            'upiId',
            'latestPayment',
            'paperWidth'
        ));
    }

    /**
     * Quick create customer from POS modal.
     */
    public function quickParty(Request $request)
    {
        $user = $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validated = $request->validate([
            'name'  => 'required|string|max:150',
            'phone' => 'nullable|string|max:20',
            'gstin' => 'nullable|string|max:20',
        ]);

        $stateCode = $business->state_code;
        $stateName = $business->state_name;

        if (!empty($validated['gstin']) && strlen($validated['gstin']) >= 2) {
            $code = substr($validated['gstin'], 0, 2);
            $stateCode = $code;
            $stateName = \App\Services\GstCalculationAndReportService::GST_STATES[$code] ?? $business->state_name;
        }

        $party = Party::create([
            'business_id'        => $business->id,
            'party_type'         => 'client',
            'name'               => $validated['name'],
            'phone'              => $validated['phone'] ?? null,
            'gstin'              => !empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null,
            'billing_state_code' => $stateCode,
            'billing_state_name' => $stateName,
            'billing_address'    => 'Walk-in / POS Customer',
            'is_active'          => true,
        ]);

        return response()->json([
            'status' => 'success',
            'party'  => $party,
        ]);
    }
}
