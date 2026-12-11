<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Party;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI Voice Agent for Hands-free Accounting, Invoicing & Financial Insights
 * Handles natural language voice prompts in English and Hinglish
 */
class VoiceAccountingAiService
{
    /**
     * Process natural voice or text query and return structured action + spoken response
     */
    public function processVoiceCommand(Business $business, string $query): array
    {
        $cleanQuery = strtolower(trim($query));

        // 1. Check Party Outstanding Balance Intent
        if (preg_match('/(balance|outstanding|baki|baaki|hisab|hisaab|kitna.*dena|kitna.*lena|dues)/i', $cleanQuery)) {
            return $this->handlePartyBalanceQuery($business, $query);
        }

        // 2. Check Daily / Monthly Sales Intent
        if (preg_match('/(today.*sale|sale.*today|aaj.*sale|collection|revenue|turnover|month.*sale|total.*sale)/i', $cleanQuery)) {
            return $this->handleSalesReportQuery($business, $query);
        }

        // 3. Check GST Liability / ITC Intent
        if (preg_match('/(gst|tax.*liability|itc|input.*tax|tax.*payable)/i', $cleanQuery)) {
            return $this->handleGstLiabilityQuery($business, $query);
        }

        // 4. Create Quick Invoice Intent
        if (preg_match('/(bill|invoice|chalan|challan|create|generate|becho|sale)/i', $cleanQuery) && preg_match('/[0-9]+/', $cleanQuery)) {
            return $this->handleQuickInvoiceCreation($business, $query);
        }

        // 5. Log Quick Expense Intent
        if (preg_match('/(expense|kharch|kharcha|kharchaa|petrol|diesel|tea|coffee|food)/i', $cleanQuery) && preg_match('/[0-9]+/', $cleanQuery)) {
            return $this->handleQuickExpenseCreation($business, $query);
        }

        // Default: General Accounting AI Assistance
        return [
            'intent'          => 'general_help',
            'action_taken'    => 'help',
            'query'           => $query,
            'speech_response' => "I am your TaxKrit AI Voice Assistant. You can ask me: 'What are today's sales?', 'What is Rajesh's balance?', 'Create bill for Ramesh ₹500', or 'What is my GST liability?'.",
            'data'            => null,
        ];
    }

    /**
     * Handle: Party Balance Query
     */
    protected function handlePartyBalanceQuery(Business $business, string $query): array
    {
        // Extract possible party name from query
        $words = preg_split('/\s+/', $query);
        $parties = Party::where('business_id', $business->id)->get();

        $matchedParty = null;
        foreach ($parties as $party) {
            if (stripos($query, $party->name) !== false) {
                $matchedParty = $party;
                break;
            }
        }

        if (!$matchedParty && count($words) > 0) {
            // Fuzzy match on single name segment
            foreach ($parties as $party) {
                $pFirst = explode(' ', $party->name)[0] ?? '';
                if (strlen($pFirst) >= 3 && stripos($query, $pFirst) !== false) {
                    $matchedParty = $party;
                    break;
                }
            }
        }

        if ($matchedParty) {
            $receivable = (float) $matchedParty->current_receivable;
            $payable    = (float) $matchedParty->current_payable;

            if ($receivable > 0) {
                $speech = "{$matchedParty->name} has a pending receivable balance of ₹" . number_format($receivable, 2) . " to be collected.";
            } elseif ($payable > 0) {
                $speech = "You have an outstanding payable of ₹" . number_format($payable, 2) . " to {$matchedParty->name}.";
            } else {
                $speech = "{$matchedParty->name} has zero outstanding balance. All accounts are settled.";
            }

            return [
                'intent'          => 'party_balance',
                'action_taken'    => 'found',
                'query'           => $query,
                'speech_response' => $speech,
                'data'            => [
                    'party_id'    => $matchedParty->id,
                    'party_name'  => $matchedParty->name,
                    'receivable'  => $receivable,
                    'payable'     => $payable,
                    'phone'       => $matchedParty->phone,
                ],
            ];
        }

        // Return top debtor overview if party not specifically identified
        $topDebtor = Party::where('business_id', $business->id)
            ->where('current_receivable', '>', 0)
            ->orderByDesc('current_receivable')
            ->first();

        $totalReceivable = (float) Party::where('business_id', $business->id)->sum('current_receivable');

        $speech = "Total pending receivables across all parties is ₹" . number_format($totalReceivable, 2) . ".";
        if ($topDebtor) {
            $speech .= " Top receivable is ₹" . number_format($topDebtor->current_receivable, 2) . " from {$topDebtor->name}.";
        }

        return [
            'intent'          => 'party_balance_overview',
            'action_taken'    => 'summary',
            'query'           => $query,
            'speech_response' => $speech,
            'data'            => ['total_receivable' => $totalReceivable, 'top_debtor' => $topDebtor?->name],
        ];
    }

    /**
     * Handle: Sales Report Query
     */
    protected function handleSalesReportQuery(Business $business, string $query): array
    {
        $todayStr = Carbon::today()->toDateString();
        $todaySales = (float) Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->whereDate('document_date', $todayStr)
            ->sum('grand_total');

        $todayCount = Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->whereDate('document_date', $todayStr)
            ->count();

        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthSales = (float) Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->whereDate('document_date', '>=', $monthStart)
            ->sum('grand_total');

        $speech = "Today you generated {$todayCount} sales invoices totaling ₹" . number_format($todaySales, 2) . ". Month-to-date sales stand at ₹" . number_format($monthSales, 2) . ".";

        return [
            'intent'          => 'sales_report',
            'action_taken'    => 'calculated',
            'query'           => $query,
            'speech_response' => $speech,
            'data'            => [
                'today_sales' => $todaySales,
                'today_count' => $todayCount,
                'month_sales' => $monthSales,
            ],
        ];
    }

    /**
     * Handle: GST Liability Query
     */
    protected function handleGstLiabilityQuery(Business $business, string $query): array
    {
        $monthStart = Carbon::now()->startOfMonth()->toDateString();

        $salesTax = (float) Invoice::where('business_id', $business->id)
            ->where('document_type', 'sales_invoice')
            ->whereDate('document_date', '>=', $monthStart)
            ->sum('total_tax_amount');

        $itcTax = (float) Invoice::where('business_id', $business->id)
            ->where('document_type', 'purchase_bill')
            ->whereDate('document_date', '>=', $monthStart)
            ->sum('total_tax_amount');

        $netLiability = max(0, $salesTax - $itcTax);

        $speech = "For this month, your Output GST liability is ₹" . number_format($salesTax, 2) . " with Input Tax Credit (ITC) of ₹" . number_format($itcTax, 2) . ". Net GST payable is approximately ₹" . number_format($netLiability, 2) . ".";

        return [
            'intent'          => 'gst_liability',
            'action_taken'    => 'calculated',
            'query'           => $query,
            'speech_response' => $speech,
            'data'            => [
                'output_tax'    => $salesTax,
                'input_credit'  => $itcTax,
                'net_liability' => $netLiability,
            ],
        ];
    }

    /**
     * Handle: Quick Voice Bill Creation
     * e.g. "Create bill for Ramesh 500 rupees"
     */
    protected function handleQuickInvoiceCreation(Business $business, string $query): array
    {
        // Extract numeric amount
        preg_match('/(?:rs\.?|inr|₹)?\s*([0-9]+(?:\.[0-9]+)?)/i', $query, $amtMatches);
        $amount = !empty($amtMatches[1]) ? (float) $amtMatches[1] : 500.00;

        // Try extracting party name
        $parties = Party::where('business_id', $business->id)->get();
        $targetParty = null;
        foreach ($parties as $p) {
            if (stripos($query, $p->name) !== false) {
                $targetParty = $p;
                break;
            }
        }

        if (!$targetParty) {
            $targetParty = Party::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'Cash Customer (Voice)'],
                [
                    'party_type'    => 'customer',
                    'address_line1' => $business->address_line1,
                    'city'          => $business->city,
                    'state_name'    => $business->state_name,
                    'state_code'    => $business->state_code,
                    'is_active'     => true,
                ]
            );
        }

        $taxable = round($amount / 1.18, 2);
        $tax = round($amount - $taxable, 2);

        $datePrefix = Carbon::now()->format('Ymd');
        $docNo = "V-" . $datePrefix . "-" . rand(100, 999);

        $invoice = Invoice::create([
            'business_id'                 => $business->id,
            'party_id'                    => $targetParty->id,
            'document_type'               => 'sales_invoice',
            'document_number'             => $docNo,
            'document_date'               => Carbon::today(),
            'due_date'                    => Carbon::today()->addDays(7),
            'place_of_supply_name'        => $business->state_name,
            'place_of_supply_state_code'  => $business->state_code,
            'is_inter_state'              => false,
            'subtotal_amount'             => $taxable,
            'taxable_amount'              => $taxable,
            'cgst_amount'                 => round($tax / 2, 2),
            'sgst_amount'                 => round($tax / 2, 2),
            'igst_amount'                 => 0,
            'total_tax_amount'            => $tax,
            'grand_total'                 => $amount,
            'paid_amount'                 => $amount,
            'balance_due'                 => 0.00,
            'payment_status'              => 'paid',
            'document_status'             => 'issued',
            'notes'                       => 'Created via AI Voice Agent: "' . $query . '"',
        ]);

        InvoiceItem::create([
            'invoice_id'            => $invoice->id,
            'item_name'             => 'Goods / Services (Voice Billed)',
            'hsn_sac_code'          => '998313',
            'quantity'              => 1.000,
            'unit_price'            => $taxable,
            'taxable_value'         => $taxable,
            'gst_rate'              => 18.00,
            'cgst_rate'             => 9.00,
            'cgst_amount'           => round($tax / 2, 2),
            'sgst_rate'             => 9.00,
            'sgst_amount'           => round($tax / 2, 2),
            'igst_rate'             => 0.00,
            'igst_amount'           => 0.00,
            'line_total'            => $amount,
        ]);

        $speech = "Invoice #{$docNo} for ₹" . number_format($amount, 2) . " generated successfully for {$targetParty->name}.";

        return [
            'intent'          => 'create_invoice',
            'action_taken'    => 'created',
            'query'           => $query,
            'speech_response' => $speech,
            'data'            => [
                'invoice_id'      => $invoice->id,
                'document_number' => $docNo,
                'party_name'      => $targetParty->name,
                'total_amount'    => $amount,
                'view_url'        => route('invoices.show', $invoice->id),
            ],
        ];
    }

    /**
     * Handle: Quick Voice Expense Entry
     */
    protected function handleQuickExpenseCreation(Business $business, string $query): array
    {
        preg_match('/(?:rs\.?|inr|₹)?\s*([0-9]+(?:\.[0-9]+)?)/i', $query, $amtMatches);
        $amount = !empty($amtMatches[1]) ? (float) $amtMatches[1] : 100.00;

        $docNo = "EXP-" . date('Ymd-His');
        $invoice = Invoice::create([
            'business_id'                 => $business->id,
            'document_type'               => 'purchase_bill',
            'document_number'             => $docNo,
            'document_date'               => Carbon::today(),
            'due_date'                    => Carbon::today(),
            'place_of_supply_name'        => $business->state_name,
            'place_of_supply_state_code'  => $business->state_code,
            'is_inter_state'              => false,
            'subtotal_amount'             => $amount,
            'taxable_amount'              => $amount,
            'cgst_amount'                 => 0,
            'sgst_amount'                 => 0,
            'igst_amount'                 => 0,
            'total_tax_amount'            => 0,
            'grand_total'                 => $amount,
            'paid_amount'                 => $amount,
            'balance_due'                 => 0,
            'payment_status'              => 'paid',
            'document_status'             => 'issued',
            'notes'                       => 'Expense recorded via AI Voice Agent: "' . $query . '"',
        ]);

        $speech = "Recorded expense of ₹" . number_format($amount, 2) . " under voucher #{$docNo}.";

        return [
            'intent'          => 'log_expense',
            'action_taken'    => 'created',
            'query'           => $query,
            'speech_response' => $speech,
            'data'            => [
                'voucher_no'   => $docNo,
                'amount'       => $amount,
            ],
        ];
    }
}
