<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class AccountingAndReportService
{
    /**
     * Provision Default Standard Chart of Accounts for a Business Tenant.
     */
    public function initializeBusinessChartOfAccounts(int $businessId): void
    {
        $defaultAccounts = [
            // Assets
            ['1001', 'Cash in Hand', 'asset', 'cash', 50000.00],
            ['1002', 'Primary Bank Account (HDFC / ICICI)', 'asset', 'bank', 250000.00],
            ['1003', 'Accounts Receivable (Sundry Debtors)', 'asset', 'accounts_receivable', 0.00],
            ['1004', 'Inventory / Closing Stock Asset', 'asset', 'inventory', 0.00],
            ['1005', 'Input CGST Credit Receivable', 'asset', 'gst_input_credit', 0.00],
            ['1006', 'Input SGST Credit Receivable', 'asset', 'gst_input_credit', 0.00],
            ['1007', 'Input IGST Credit Receivable', 'asset', 'gst_input_credit', 0.00],
            ['1008', 'Office Equipment & Computers', 'asset', 'fixed_asset', 120000.00],

            // Liabilities
            ['2001', 'Accounts Payable (Sundry Creditors)', 'liability', 'accounts_payable', 0.00],
            ['2002', 'Output CGST Payable', 'liability', 'gst_payable', 0.00],
            ['2003', 'Output SGST Payable', 'liability', 'gst_payable', 0.00],
            ['2004', 'Output IGST Payable', 'liability', 'gst_payable', 0.00],
            ['2005', 'Output Cess Payable', 'liability', 'gst_payable', 0.00],

            // Equity
            ['3001', 'Owner Capital Account', 'equity', 'capital', 420000.00],
            ['3002', 'Retained Earnings / Reserves', 'equity', 'capital', 0.00],

            // Income
            ['4001', 'Sales Revenue (Domestic & Inter-State)', 'income', 'direct_income', 0.00],
            ['4002', 'Sales Return / Credit Note Contra', 'income', 'direct_income', 0.00],
            ['4003', 'Shipping & Freight Income', 'income', 'indirect_income', 0.00],

            // Expenses
            ['5001', 'Cost of Goods Sold (COGS) / Purchases', 'expense', 'cogs', 0.00],
            ['5002', 'Discount Allowed', 'expense', 'direct_expense', 0.00],
            ['5003', 'Payment Gateway Charges', 'expense', 'indirect_expense', 0.00],
            ['5004', 'Office Rent & Electricity', 'expense', 'indirect_expense', 0.00],
        ];

        foreach ($defaultAccounts as [$code, $name, $type, $subType, $opening]) {
            Account::firstOrCreate(
                ['business_id' => $businessId, 'account_code' => $code],
                [
                    'account_name'      => $name,
                    'account_type'      => $type,
                    'account_sub_type'  => $subType,
                    'is_system_account' => true,
                    'opening_balance'   => $opening,
                    'current_balance'   => $opening,
                ]
            );
        }
    }

    /**
     * Automatically post Double-Entry Journal Vouchers for Sales, Purchase, and Sales Return.
     */
    public function postInvoiceJournalEntry(Invoice $invoice): void
    {
        // Quotations, Purchase Orders, and Proforma Invoices are non-accounting documents until converted
        if (in_array($invoice->document_type, ['quotation', 'purchase_order', 'proforma_invoice'], true)) {
            return;
        }

        $this->initializeBusinessChartOfAccounts($invoice->business_id);
        $accounts = Account::where('business_id', $invoice->business_id)->pluck('id', 'account_code');

        $je = JournalEntry::create([
            'business_id'  => $invoice->business_id,
            'entry_number' => 'JV-' . strtoupper(substr($invoice->document_type, 0, 3)) . '-' . $invoice->id,
            'entry_date'   => $invoice->document_date,
            'source_type'  => $invoice->document_type,
            'source_id'    => $invoice->id,
            'narration'    => sprintf('%s #%s for %s', $invoice->document_type_label, $invoice->document_number, $invoice->party?->name),
        ]);

        if ($invoice->document_type === 'sales_invoice') {
            // Debit Accounts Receivable
            $this->addLine($je->id, $accounts['1003'], $invoice->party_id, (float) $invoice->grand_total, 0, 'Sundry Debtor Receivable');
            // Credit Sales Revenue
            $this->addLine($je->id, $accounts['4001'], null, 0, (float) $invoice->taxable_amount, 'Taxable Sales Revenue');
            // Credit Output GST Accounts
            if ($invoice->cgst_amount > 0) {
                $this->addLine($je->id, $accounts['2002'], null, 0, (float) $invoice->cgst_amount, 'Output CGST');
            }
            if ($invoice->sgst_amount > 0) {
                $this->addLine($je->id, $accounts['2003'], null, 0, (float) $invoice->sgst_amount, 'Output SGST');
            }
            if ($invoice->igst_amount > 0) {
                $this->addLine($je->id, $accounts['2004'], null, 0, (float) $invoice->igst_amount, 'Output IGST');
            }
        } elseif ($invoice->document_type === 'purchase_bill') {
            // Debit Purchases / COGS
            $this->addLine($je->id, $accounts['5001'], null, (float) $invoice->taxable_amount, 0, 'Purchase of Goods');
            // Debit Input GST Credit
            if ($invoice->cgst_amount > 0) {
                $this->addLine($je->id, $accounts['1005'], null, (float) $invoice->cgst_amount, 0, 'Input CGST Credit');
            }
            if ($invoice->sgst_amount > 0) {
                $this->addLine($je->id, $accounts['1006'], null, (float) $invoice->sgst_amount, 0, 'Input SGST Credit');
            }
            if ($invoice->igst_amount > 0) {
                $this->addLine($je->id, $accounts['1007'], null, (float) $invoice->igst_amount, 0, 'Input IGST Credit');
            }
            // Credit Accounts Payable
            $this->addLine($je->id, $accounts['2001'], $invoice->party_id, 0, (float) $invoice->grand_total, 'Sundry Creditor Payable');
        } elseif ($invoice->document_type === 'sales_return') {
            // Debit Sales Return & Output Tax Reversal, Credit Accounts Receivable
            $this->addLine($je->id, $accounts['4002'], null, (float) $invoice->taxable_amount, 0, 'Sales Return Reversal');
            if ($invoice->cgst_amount > 0) {
                $this->addLine($je->id, $accounts['2002'], null, (float) $invoice->cgst_amount, 0, 'Output CGST Reversal');
            }
            if ($invoice->sgst_amount > 0) {
                $this->addLine($je->id, $accounts['2003'], null, (float) $invoice->sgst_amount, 0, 'Output SGST Reversal');
            }
            if ($invoice->igst_amount > 0) {
                $this->addLine($je->id, $accounts['2004'], null, (float) $invoice->igst_amount, 0, 'Output IGST Reversal');
            }
            $this->addLine($je->id, $accounts['1003'], $invoice->party_id, 0, (float) $invoice->grand_total, 'Credit Note Adjusted to Debtor');
        }
    }

    /**
     * Post Journal Entry when a Payment is Received or Paid via Cash, Bank, or Online Gateways.
     */
    public function postPaymentJournalEntry(Payment $payment): void
    {
        $this->initializeBusinessChartOfAccounts($payment->business_id);
        $accounts = Account::where('business_id', $payment->business_id)->pluck('id', 'account_code');

        $assetAccountId = $payment->payment_mode === 'cash' ? $accounts['1001'] : $accounts['1002'];

        $je = JournalEntry::create([
            'business_id'  => $payment->business_id,
            'entry_number' => 'JV-PAY-' . $payment->id,
            'entry_date'   => $payment->payment_date->toDateString(),
            'source_type'  => 'payment',
            'source_id'    => $payment->id,
            'narration'    => sprintf('Payment #%s via %s (%s)', $payment->payment_number, strtoupper($payment->payment_mode), $payment->party?->name),
        ]);

        if ($payment->payment_type === 'payment_received') {
            $this->addLine($je->id, $assetAccountId, null, (float) $payment->amount, 0, 'Payment Received into ' . strtoupper($payment->payment_mode));
            $this->addLine($je->id, $accounts['1003'], $payment->party_id, 0, (float) $payment->amount, 'Debtor Balance Settled');
        } else {
            $this->addLine($je->id, $accounts['2001'], $payment->party_id, (float) $payment->amount, 0, 'Creditor Balance Settled');
            $this->addLine($je->id, $assetAccountId, null, 0, (float) $payment->amount, 'Payment Made via ' . strtoupper($payment->payment_mode));
        }
    }

    /**
     * Revert / Roll back Double-Entry Journal Vouchers for an Invoice upon Deletion or Edit.
     */
    public function reverseInvoiceJournalEntry(Invoice $invoice): void
    {
        $entries = JournalEntry::with('lines')
            ->where('business_id', $invoice->business_id)
            ->where('source_type', $invoice->document_type)
            ->where('source_id', $invoice->id)
            ->get();

        foreach ($entries as $je) {
            foreach ($je->lines as $line) {
                $account = Account::find($line->account_id);
                if ($account) {
                    if (in_array($account->account_type, ['asset', 'expense'], true)) {
                        $account->decrement('current_balance', $line->debit - $line->credit);
                    } else {
                        $account->decrement('current_balance', $line->credit - $line->debit);
                    }
                }
                $line->delete();
            }
            $je->delete();
        }
    }

    /**
     * Revert / Roll back Journal Entry for a Payment.
     */
    public function reversePaymentJournalEntry(Payment $payment): void
    {
        $entries = JournalEntry::with('lines')
            ->where('business_id', $payment->business_id)
            ->where('source_type', 'payment')
            ->where('source_id', $payment->id)
            ->get();

        foreach ($entries as $je) {
            foreach ($je->lines as $line) {
                $account = Account::find($line->account_id);
                if ($account) {
                    if (in_array($account->account_type, ['asset', 'expense'], true)) {
                        $account->decrement('current_balance', $line->debit - $line->credit);
                    } else {
                        $account->decrement('current_balance', $line->credit - $line->debit);
                    }
                }
                $line->delete();
            }
            $je->delete();
        }
    }

    protected function addLine(int $journalEntryId, int $accountId, ?int $partyId, float $debit, float $credit, string $desc): void
    {
        JournalEntryLine::create([
            'journal_entry_id' => $journalEntryId,
            'account_id'       => $accountId,
            'party_id'         => $partyId,
            'debit'            => $debit,
            'credit'           => $credit,
            'description'      => $desc,
        ]);

        $account = Account::find($accountId);
        if ($account) {
            if (in_array($account->account_type, ['asset', 'expense'], true)) {
                $account->increment('current_balance', $debit - $credit);
            } else {
                $account->increment('current_balance', $credit - $debit);
            }
        }
    }

    /**
     * 1. PROFIT & LOSS STATEMENT (Trading & P&L Account)
     */
    public function getProfitAndLossReport(int $businessId, string $startDate, string $endDate): array
    {
        $sales = Invoice::where('business_id', $businessId)
            ->where('document_type', 'sales_invoice')
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->get();

        $salesReturns = Invoice::where('business_id', $businessId)
            ->where('document_type', 'sales_return')
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->get();

        $purchases = Invoice::where('business_id', $businessId)
            ->where('document_type', 'purchase_bill')
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->get();

        $products = Product::where('business_id', $businessId)->get();
        $openingStockValue = round($products->sum('opening_stock_value'), 2);
        $closingStockValue = round($products->sum(fn (Product $p) => (float) $p->current_stock * (float) $p->purchase_price), 2);

        $grossSales = round($sales->sum('taxable_amount'), 2);
        $lessReturns = round($salesReturns->sum('taxable_amount'), 2);
        $netSalesRevenue = round($grossSales - $lessReturns, 2);
        $otherShippingIncome = round($sales->sum('shipping_charges'), 2);

        $netPurchases = round($purchases->sum('taxable_amount'), 2);
        $costOfGoodsSold = round(($openingStockValue + $netPurchases) - $closingStockValue, 2);
        $grossProfit = round($netSalesRevenue - $costOfGoodsSold, 2);

        // Indirect Expenses from Accounts
        $indirectExpenses = Account::where('business_id', $businessId)
            ->where('account_sub_type', 'indirect_expense')
            ->sum('current_balance');

        $discountsAllowed = round($sales->sum('discount_amount'), 2);
        $totalOperatingExpenses = round((float) $indirectExpenses + $discountsAllowed, 2);
        $netProfit = round($grossProfit + $otherShippingIncome - $totalOperatingExpenses, 2);

        return [
            'report_title' => 'Profit & Loss Statement (Trading & P&L)',
            'period'       => ['from' => $startDate, 'to' => $endDate],
            'revenue'      => [
                'gross_sales_taxable'     => $grossSales,
                'less_sales_returns'      => $lessReturns,
                'net_sales_revenue'       => $netSalesRevenue,
                'shipping_and_other_inc'  => $otherShippingIncome,
                'total_revenue'           => round($netSalesRevenue + $otherShippingIncome, 2),
            ],
            'cost_of_goods_sold' => [
                'opening_stock_valuation' => $openingStockValue,
                'add_net_purchases'       => $netPurchases,
                'less_closing_stock_val'  => $closingStockValue,
                'total_cogs'              => $costOfGoodsSold,
            ],
            'gross_profit'       => $grossProfit,
            'gross_margin_pct'   => $netSalesRevenue > 0 ? round(($grossProfit / $netSalesRevenue) * 100, 2) : 0.00,
            'operating_expenses' => [
                'discounts_given'         => $discountsAllowed,
                'indirect_admin_expenses' => round((float) $indirectExpenses, 2),
                'total_expenses'          => $totalOperatingExpenses,
            ],
            'net_profit'         => $netProfit,
            'net_margin_pct'     => $netSalesRevenue > 0 ? round(($netProfit / $netSalesRevenue) * 100, 2) : 0.00,
        ];
    }

    /**
     * 2. BALANCE SHEET (Assets vs Liabilities & Owner Equity)
     */
    public function getBalanceSheetReport(int $businessId, string $asOfDate): array
    {
        $this->initializeBusinessChartOfAccounts($businessId);
        $accounts = Account::where('business_id', $businessId)->get()->keyBy('account_code');
        $products = Product::where('business_id', $businessId)->get();

        // Live Inventory Valuation at Cost
        $closingInventoryValue = round($products->sum(fn (Product $p) => (float) $p->current_stock * (float) $p->purchase_price), 2);
        $cashAndBank = round((float) ($accounts['1001']->current_balance ?? 0) + (float) ($accounts['1002']->current_balance ?? 0), 2);
        $accountsReceivable = round((float) ($accounts['1003']->current_balance ?? 0), 2);
        $gstInputCredit = round(
            (float) ($accounts['1005']->current_balance ?? 0) +
            (float) ($accounts['1006']->current_balance ?? 0) +
            (float) ($accounts['1007']->current_balance ?? 0),
            2
        );
        $fixedAssets = round((float) ($accounts['1008']->current_balance ?? 0), 2);

        $totalAssets = round($cashAndBank + $accountsReceivable + $closingInventoryValue + $gstInputCredit + $fixedAssets, 2);

        // Liabilities
        $accountsPayable = round((float) ($accounts['2001']->current_balance ?? 0), 2);
        $gstOutputPayable = round(
            (float) ($accounts['2002']->current_balance ?? 0) +
            (float) ($accounts['2003']->current_balance ?? 0) +
            (float) ($accounts['2004']->current_balance ?? 0) +
            (float) ($accounts['2005']->current_balance ?? 0),
            2
        );
        $totalLiabilities = round($accountsPayable + $gstOutputPayable, 2);

        // Equity & Current Period Profit
        $ownerCapital = round((float) ($accounts['3001']->current_balance ?? 0), 2);
        $retainedEarnings = round($totalAssets - ($totalLiabilities + $ownerCapital), 2);
        $totalEquity = round($ownerCapital + $retainedEarnings, 2);

        return [
            'report_title' => 'Balance Sheet Statement',
            'as_of_date'   => $asOfDate,
            'assets'       => [
                'current_assets' => [
                    'cash_and_bank_balances'      => $cashAndBank,
                    'sundry_debtors_receivable'   => $accountsReceivable,
                    'closing_inventory_valuation' => $closingInventoryValue,
                    'gst_input_tax_credit'        => $gstInputCredit,
                ],
                'fixed_assets' => [
                    'office_equipment_and_it'     => $fixedAssets,
                ],
                'total_assets' => $totalAssets,
            ],
            'liabilities_and_equity' => [
                'current_liabilities' => [
                    'sundry_creditors_payable'    => $accountsPayable,
                    'gst_output_tax_payable'      => $gstOutputPayable,
                    'total_liabilities'           => $totalLiabilities,
                ],
                'equity' => [
                    'owner_capital_account'       => $ownerCapital,
                    'current_period_surplus_pnl'  => $retainedEarnings,
                    'total_equity'                => $totalEquity,
                ],
                'total_liabilities_and_equity' => round($totalLiabilities + $totalEquity, 2),
            ],
        ];
    }

    /**
     * 3. ITEM-WISE SALES, PURCHASE & PROFITABILITY REPORT
     */
    public function getItemWiseReport(int $businessId, string $startDate, string $endDate): array
    {
        $items = InvoiceItem::join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->leftJoin('product_groups', 'products.product_group_id', '=', 'product_groups.id')
            ->where('invoices.business_id', $businessId)
            ->where('invoices.document_status', '!=', 'cancelled')
            ->whereBetween('invoices.document_date', [$startDate, $endDate])
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'products.hsn_sac_code',
                'product_groups.name as group_name',
                'products.current_stock',
                'products.purchase_price as standard_purchase_price',
                'products.sales_price as standard_sales_price',
                DB::raw("SUM(CASE WHEN invoices.document_type = 'sales_invoice' THEN invoice_items.primary_unit_quantity ELSE 0 END) as qty_sold"),
                DB::raw("SUM(CASE WHEN invoices.document_type = 'sales_invoice' THEN invoice_items.taxable_value ELSE 0 END) as sales_taxable_amount"),
                DB::raw("SUM(CASE WHEN invoices.document_type = 'sales_return' THEN invoice_items.primary_unit_quantity ELSE 0 END) as qty_returned"),
                DB::raw("SUM(CASE WHEN invoices.document_type = 'sales_return' THEN invoice_items.taxable_value ELSE 0 END) as return_taxable_amount"),
                DB::raw("SUM(CASE WHEN invoices.document_type = 'purchase_bill' THEN invoice_items.primary_unit_quantity ELSE 0 END) as qty_purchased"),
                DB::raw("SUM(CASE WHEN invoices.document_type = 'purchase_bill' THEN invoice_items.taxable_value ELSE 0 END) as purchase_taxable_amount"),
                DB::raw("SUM(CASE WHEN invoices.document_type = 'sales_invoice' THEN (invoice_items.primary_unit_quantity * invoice_items.purchase_cost_at_sale) ELSE 0 END) as estimated_cogs")
            )
            ->groupBy(
                'products.id',
                'products.name',
                'products.sku',
                'products.hsn_sac_code',
                'product_groups.name',
                'products.current_stock',
                'products.purchase_price',
                'products.sales_price'
            )
            ->get()
            ->map(function ($row) {
                $netSales = (float) $row->sales_taxable_amount - (float) $row->return_taxable_amount;
                $itemProfit = round($netSales - (float) $row->estimated_cogs, 2);
                return [
                    'product_id'              => $row->product_id,
                    'product_name'            => $row->product_name,
                    'sku'                     => $row->sku,
                    'hsn_sac_code'            => $row->hsn_sac_code,
                    'product_group'           => $row->group_name,
                    'standard_purchase_price' => (float) $row->standard_purchase_price,
                    'standard_sales_price'    => (float) $row->standard_sales_price,
                    'qty_purchased'           => (float) $row->qty_purchased,
                    'purchase_amount'         => round((float) $row->purchase_taxable_amount, 2),
                    'qty_sold'                => (float) $row->qty_sold,
                    'qty_returned'            => (float) $row->qty_returned,
                    'net_sales_amount'        => round($netSales, 2),
                    'estimated_item_profit'   => $itemProfit,
                    'current_stock'           => (float) $row->current_stock,
                ];
            });

        return [
            'report_title' => 'Item-Wise Sales, Purchase & Margin Report',
            'period'       => ['from' => $startDate, 'to' => $endDate],
            'items'        => $items,
        ];
    }

    /**
     * 4. SALES REGISTER & PURCHASE REGISTER REPORTS
     */
    public function getRegisterReport(int $businessId, string $documentType, string $startDate, string $endDate): array
    {
        $records = Invoice::with('party')
            ->where('business_id', $businessId)
            ->where('document_type', $documentType)
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->orderBy('document_date', 'desc')
            ->get();

        return [
            'document_type' => $documentType,
            'period'        => ['from' => $startDate, 'to' => $endDate],
            'totals'        => [
                'count'          => $records->count(),
                'taxable_amount' => round($records->sum('taxable_amount'), 2),
                'cgst_amount'    => round($records->sum('cgst_amount'), 2),
                'sgst_amount'    => round($records->sum('sgst_amount'), 2),
                'igst_amount'    => round($records->sum('igst_amount'), 2),
                'grand_total'    => round($records->sum('grand_total'), 2),
                'paid_amount'    => round($records->sum('paid_amount'), 2),
                'balance_due'    => round($records->sum('balance_due'), 2),
            ],
            'vouchers'      => $records,
        ];
    }
}
