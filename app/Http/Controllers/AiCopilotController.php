<?php

namespace App\Http\Controllers;

use App\Models\BusinessBankAccount;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Product;
use App\Models\User;
use App\Services\VoiceAccountingAiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AiCopilotController extends Controller
{
    public function __construct(
        protected VoiceAccountingAiService $voiceService
    ) {}

    public function index()
    {
        $business = auth()->user()->getOrResolveBusiness() ?? auth()->user()->business;
        if (!$business) {
            return redirect()->route('business.profile')->with('error', 'Please complete your business profile first.');
        }

        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        $salesToday = (float) Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->whereDate('document_date', $today)
            ->sum('grand_total');

        $salesMonth = (float) Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->where('document_date', '>=', $monthStart)
            ->sum('grand_total');

        $receivables = (float) Party::where('business_id', $business->id)->sum('current_receivable');
        $payables = (float) Party::where('business_id', $business->id)->sum('current_payable');
        $lowStockCount = Product::where('business_id', $business->id)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->count();

        $overdueCount = Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->where('balance_due', '>', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->count();

        $pulse = [
            'sales_today'     => $salesToday,
            'sales_month'     => $salesMonth,
            'receivables'     => $receivables,
            'payables'        => $payables,
            'low_stock_count' => $lowStockCount,
            'overdue_count'   => $overdueCount,
        ];

        return view('ai-copilot.index', compact('business', 'pulse'));
    }

    public function apiPulse(Request $request)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            return response()->json(['status' => 'error', 'message' => 'Business not found'], 404);
        }

        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        return response()->json([
            'status' => 'success',
            'pulse'  => [
                'sales_today' => (float) Invoice::where('business_id', $business->id)->where('document_type', 'sales_invoice')->whereDate('document_date', $today)->sum('grand_total'),
                'sales_month' => (float) Invoice::where('business_id', $business->id)->where('document_type', 'sales_invoice')->where('document_date', '>=', $monthStart)->sum('grand_total'),
                'receivables' => (float) Party::where('business_id', $business->id)->sum('current_receivable'),
                'payables'    => (float) Party::where('business_id', $business->id)->sum('current_payable'),
                'low_stock_count' => Product::where('business_id', $business->id)->whereColumn('current_stock', '<=', 'reorder_level')->count(),
                'overdue_count'   => Invoice::where('business_id', $business->id)->where('document_type', 'sales_invoice')->where('balance_due', '>', 0)->whereNotNull('due_date')->whereDate('due_date', '<', $today)->count(),
            ],
        ]);
    }

    public function chat(Request $request)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        if (!$business) {
            return response()->json(['success' => false, 'reply' => 'Business profile not found.'], 404);
        }
        $prompt = trim((string) $request->input('prompt', ''));

        if ($prompt === '') {
            return response()->json([
                'success' => false,
                'reply'   => 'Please enter a question or command for AI Copilot.',
            ], 422);
        }

        $q = strtolower($prompt);

        // 1. Overdue Invoices Query
        if (preg_match('/(overdue|unpaid|pending.*invoice|due.*bill|pending.*bill)/i', $q)) {
            $overdue = Invoice::with('party')
                ->where('business_id', $business->id)
                ->where('document_type', 'sales_invoice')
                ->where('balance_due', '>', 0)
                ->orderByDesc('balance_due')
                ->limit(8)
                ->get();

            if ($overdue->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'intent'  => 'overdue_invoices',
                    'reply'   => 'Great news! You have zero unpaid or overdue sales invoices right now.',
                    'items'   => [],
                ]);
            }

            $totalDue = $overdue->sum('balance_due');
            $items = $overdue->map(fn($inv) => [
                'label' => ($inv->document_number ?? '#' . $inv->id) . ' — ' . ($inv->party?->name ?? 'Walk-in'),
                'value' => '₹' . number_format((float) $inv->balance_due, 2),
                'url'   => route('invoices.show', $inv->id),
            ])->values();

            return response()->json([
                'success' => true,
                'intent'  => 'overdue_invoices',
                'reply'   => 'Found ' . $overdue->count() . ' unpaid/pending sales invoice(s) totaling ₹' . number_format($totalDue, 2) . ':',
                'items'   => $items,
            ]);
        }

        // 2. Low Stock Query
        if (preg_match('/(low.*stock|out.*stock|inventory|reorder|stock.*alert)/i', $q)) {
            $lowItems = Product::where('business_id', $business->id)
                ->whereColumn('current_stock', '<=', 'reorder_level')
                ->orderBy('current_stock')
                ->limit(10)
                ->get();

            if ($lowItems->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'intent'  => 'low_stock',
                    'reply'   => 'All inventory items are currently above their low-stock alert levels.',
                    'items'   => [],
                ]);
            }

            $items = $lowItems->map(fn($p) => [
                'label' => $p->name . ($p->hsn_sac_code ? " (HSN: {$p->hsn_sac_code})" : ''),
                'value' => 'Stock: ' . (float) $p->current_stock,
                'url'   => route('inventory.index'),
            ])->values();

            return response()->json([
                'success' => true,
                'intent'  => 'low_stock',
                'reply'   => 'Here are ' . $lowItems->count() . ' item(s) at or below low-stock threshold:',
                'items'   => $items,
            ]);
        }

        // 3. Top Customers Query
        if (preg_match('/(top.*customer|best.*client|top.*party|biggest.*buyer)/i', $q)) {
            $topParties = Invoice::selectRaw('party_id, SUM(grand_total) as total_billed, COUNT(*) as inv_count')
                ->where('business_id', $business->id)
                ->where('document_type', 'sales_invoice')
                ->whereNotNull('party_id')
                ->groupBy('party_id')
                ->orderByDesc('total_billed')
                ->limit(5)
                ->with('party')
                ->get();

            if ($topParties->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'intent'  => 'top_customers',
                    'reply'   => 'No billed customer invoices found yet.',
                    'items'   => [],
                ]);
            }

            $items = $topParties->map(fn($row) => [
                'label' => ($row->party?->name ?? 'Customer #' . $row->party_id) . " ({$row->inv_count} invoices)",
                'value' => '₹' . number_format((float) $row->total_billed, 2),
                'url'   => $row->party_id ? route('parties.ledger', $row->party_id) : route('parties.index'),
            ])->values();

            return response()->json([
                'success' => true,
                'intent'  => 'top_customers',
                'reply'   => 'Here are your top ' . $topParties->count() . ' customers by billed revenue:',
                'items'   => $items,
            ]);
        }

        // 4. Bank & Cash Summary
        if (preg_match('/(bank|cash.*balance|account.*balance)/i', $q)) {
            $banks = BusinessBankAccount::where('business_id', $business->id)->get();
            if ($banks->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'intent'  => 'bank_summary',
                    'reply'   => 'No bank accounts configured yet. Add one under Banking & TDS 26Q.',
                    'items'   => [],
                ]);
            }

            $items = $banks->map(fn($b) => [
                'label' => $b->bank_name . ' (' . substr((string) $b->account_number, -4) . ')',
                'value' => '₹' . number_format((float) ($b->current_balance ?? $b->opening_balance ?? 0), 2),
                'url'   => route('business.bank-accounts.index'),
            ])->values();

            return response()->json([
                'success' => true,
                'intent'  => 'bank_summary',
                'reply'   => 'Configured business bank accounts (' . $banks->count() . '):',
                'items'   => $items,
            ]);
        }

        // 5. Staff / Payroll Summary
        if (preg_match('/(staff|employee|payroll|salary)/i', $q)) {
            $staff = User::where('business_id', $business->id)->where('role', '!=', 'superadmin')->where('is_active', true)->get();
            $totalMonthly = $staff->sum(fn($u) => (float) ($u->permissions_json['salary'] ?? 0));

            return response()->json([
                'success' => true,
                'intent'  => 'payroll_summary',
                'reply'   => "You have {$staff->count()} active staff member(s) with a combined monthly salary structure of ₹" . number_format($totalMonthly, 2) . ".",
                'items'   => [[
                    'label' => 'Open Payroll & HR Workspace',
                    'value' => $staff->count() . ' Active',
                    'url'   => route('payroll.index'),
                ]],
            ]);
        }

        // 6. Delegate to VoiceAccountingAiService (Party Balance, Today/Month Sales, GST Liability, Quick Bill, Quick Expense)
        $voiceResult = $this->voiceService->processVoiceCommand($business, $prompt);
        if (($voiceResult['intent'] ?? 'general_help') !== 'general_help') {
            $items = [];
            if (!empty($voiceResult['data']['invoice_id'])) {
                $items[] = [
                    'label' => 'Open Created Invoice',
                    'value' => $voiceResult['data']['invoice_number'] ?? 'View',
                    'url'   => route('invoices.show', $voiceResult['data']['invoice_id']),
                ];
            }
            return response()->json([
                'success' => true,
                'intent'  => $voiceResult['intent'] ?? 'voice_action',
                'reply'   => $voiceResult['speech_response'] ?? 'Done.',
                'items'   => $items,
            ]);
        }

        // 7. Fallback Copilot Guidance
        return response()->json([
            'success' => true,
            'intent'  => 'copilot_help',
            'reply'   => "I'm your TaxKrit AI Copilot. Try asking:\n• \"What are today's sales?\"\n• \"Show overdue invoices\"\n• \"What is my GST liability?\"\n• \"Check low stock items\"\n• \"Top 5 customers\"\n• \"Create bill for Ramesh ₹1500\"",
            'items'   => [],
        ]);
    }
}
