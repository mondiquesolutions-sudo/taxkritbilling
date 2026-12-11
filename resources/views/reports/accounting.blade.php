@extends('layouts.app')
@section('title', 'Account Management - Profit & Loss, Balance Sheet, Sales, Purchase & Item-Wise Reports')

@section('content')
<div class="space-y-6" x-data="{ tab: 'pnl' }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Account Management & Financial Statements</h1>
            <p class="text-sm text-slate-500">Profit & Loss Statement, Balance Sheet, Sales Register, Purchase Register & Item-Wise Margin Report.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('reports.accounting') }}" class="flex items-center gap-1.5">
                <input type="date" name="start_date" value="{{ $startDate }}" class="border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs">
                <input type="date" name="end_date" value="{{ $endDate }}" class="border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white font-semibold rounded-lg hover:bg-slate-800 transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
            </form>

            {{-- PDF Export Actions --}}
            <div class="inline-flex rounded-lg shadow-sm border border-rose-200 overflow-hidden bg-rose-50" role="group">
                <span class="px-2.5 py-1.5 text-rose-800 font-bold bg-rose-100 flex items-center gap-1">
                    <i class="fa-solid fa-file-pdf text-rose-600"></i> PDF:
                </span>
                <a :href="'{{ route('reports.accounting') }}?start_date={{ $startDate }}&end_date={{ $endDate }}&export=pdf&report_type=' + tab"
                   class="px-3 py-1.5 text-rose-700 hover:bg-rose-200 font-bold border-r border-rose-200 transition" title="Export Current Tab as PDF">
                    Export Tab PDF
                </a>
                <a href="{{ route('reports.accounting', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'pdf', 'report_type' => 'all']) }}"
                   class="px-3 py-1.5 text-rose-900 bg-rose-200/80 hover:bg-rose-300 font-black transition" title="Export All Financial Statements as Comprehensive PDF">
                    Complete Dossier PDF
                </a>
            </div>

            {{-- Excel Export Actions --}}
            <div class="inline-flex rounded-lg shadow-sm border border-emerald-200 overflow-hidden bg-emerald-50" role="group">
                <span class="px-2.5 py-1.5 text-emerald-800 font-bold bg-emerald-100 flex items-center gap-1">
                    <i class="fa-solid fa-file-excel text-emerald-600"></i> Excel:
                </span>
                <a :href="'{{ route('reports.accounting') }}?start_date={{ $startDate }}&end_date={{ $endDate }}&export=excel&report_type=' + tab"
                   class="px-3 py-1.5 text-emerald-700 hover:bg-emerald-200 font-bold border-r border-emerald-200 transition" title="Export Current Tab as Excel">
                    Export Tab Excel
                </a>
                <a href="{{ route('reports.accounting', ['start_date' => $startDate, 'end_date' => $endDate, 'export' => 'excel', 'report_type' => 'all']) }}"
                   class="px-3 py-1.5 text-emerald-900 bg-emerald-200/80 hover:bg-emerald-300 font-black transition" title="Export All Financial Statements as Excel (.xls)">
                    Complete Workbook (.xls)
                </a>
            </div>
        </div>
    </div>

    <!-- Navigation Pills -->
    <div class="flex flex-wrap gap-2 border-b pb-3">
        <button @click="tab = 'pnl'" :class="tab === 'pnl' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            1. Profit & Loss (P&L)
        </button>
        <button @click="tab = 'bs'" :class="tab === 'bs' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            2. Balance Sheet
        </button>
        <button @click="tab = 'itemwise'" :class="tab === 'itemwise' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            3. Item-Wise Sales, Purchase & Margin Report
        </button>
        <button @click="tab = 'sales'" :class="tab === 'sales' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            4. Sales Report ({{ $salesReport['totals']['count'] }})
        </button>
        <button @click="tab = 'purchase'" :class="tab === 'purchase' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border'" class="px-4 py-2 rounded-xl text-xs font-bold">
            5. Purchase-Wise Report ({{ $purchaseReport['totals']['count'] }})
        </button>
    </div>

    <!-- 1. PROFIT & LOSS STATEMENT -->
    <div x-show="tab === 'pnl'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h3 class="font-bold text-slate-800 border-b pb-2">Trading & Revenue Account</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span>Gross Sales (Taxable):</span><span class="font-mono">₹{{ number_format($profitAndLoss['revenue']['gross_sales_taxable'], 2) }}</span></div>
                <div class="flex justify-between text-rose-600"><span>Less: Sales Returns / Credit Notes:</span><span class="font-mono">- ₹{{ number_format($profitAndLoss['revenue']['less_sales_returns'], 2) }}</span></div>
                <div class="flex justify-between font-bold border-t pt-2"><span>Net Sales Revenue:</span><span class="font-mono">₹{{ number_format($profitAndLoss['revenue']['net_sales_revenue'], 2) }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Shipping & Freight Income:</span><span class="font-mono">₹{{ number_format($profitAndLoss['revenue']['shipping_and_other_inc'], 2) }}</span></div>
                <div class="flex justify-between text-base font-black text-indigo-900 bg-indigo-50 p-2.5 rounded-lg">
                    <span>Total Revenue:</span><span class="font-mono">₹{{ number_format($profitAndLoss['revenue']['total_revenue'], 2) }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h3 class="font-bold text-slate-800 border-b pb-2">Cost of Goods Sold (COGS) & Net Profit</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span>Opening Stock Valuation:</span><span class="font-mono">₹{{ number_format($profitAndLoss['cost_of_goods_sold']['opening_stock_valuation'], 2) }}</span></div>
                <div class="flex justify-between"><span>Add: Net Purchases:</span><span class="font-mono">+ ₹{{ number_format($profitAndLoss['cost_of_goods_sold']['add_net_purchases'], 2) }}</span></div>
                <div class="flex justify-between text-emerald-700"><span>Less: Closing Stock Valuation:</span><span class="font-mono">- ₹{{ number_format($profitAndLoss['cost_of_goods_sold']['less_closing_stock_val'], 2) }}</span></div>
                <div class="flex justify-between font-bold border-t pt-2"><span>Cost of Goods Sold (COGS):</span><span class="font-mono">₹{{ number_format($profitAndLoss['cost_of_goods_sold']['total_cogs'], 2) }}</span></div>
                <div class="flex justify-between font-bold text-emerald-700">
                    <span>Gross Profit ({{ $profitAndLoss['gross_margin_pct'] }}%):</span><span class="font-mono">₹{{ number_format($profitAndLoss['gross_profit'], 2) }}</span>
                </div>
                <div class="flex justify-between text-slate-600"><span>Less: Operating & Discount Expenses:</span><span class="font-mono">- ₹{{ number_format($profitAndLoss['operating_expenses']['total_expenses'], 2) }}</span></div>
                <div class="flex justify-between text-base font-black {{ $profitAndLoss['net_profit'] >= 0 ? 'bg-emerald-50 text-emerald-900' : 'bg-rose-50 text-rose-900' }} p-2.5 rounded-lg">
                    <span>Net Profit ({{ $profitAndLoss['net_margin_pct'] }}%):</span><span class="font-mono">₹{{ number_format($profitAndLoss['net_profit'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. BALANCE SHEET -->
    <div x-show="tab === 'bs'" class="grid grid-cols-1 md:grid-cols-2 gap-6" style="display: none;">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3 text-sm">
            <h3 class="font-bold text-slate-800 border-b pb-2">Assets (As of {{ $balanceSheet['as_of_date'] }})</h3>
            <div class="flex justify-between"><span>Cash & Bank Balances:</span><span class="font-mono">₹{{ number_format($balanceSheet['assets']['current_assets']['cash_and_bank_balances'], 2) }}</span></div>
            <div class="flex justify-between"><span>Sundry Debtors (Accounts Receivable):</span><span class="font-mono">₹{{ number_format($balanceSheet['assets']['current_assets']['sundry_debtors_receivable'], 2) }}</span></div>
            <div class="flex justify-between"><span>Closing Inventory Valuation:</span><span class="font-mono">₹{{ number_format($balanceSheet['assets']['current_assets']['closing_inventory_valuation'], 2) }}</span></div>
            <div class="flex justify-between"><span>GST Input Tax Credit Receivable:</span><span class="font-mono">₹{{ number_format($balanceSheet['assets']['current_assets']['gst_input_tax_credit'], 2) }}</span></div>
            <div class="flex justify-between"><span>Fixed Assets (Equipment & IT):</span><span class="font-mono">₹{{ number_format($balanceSheet['assets']['fixed_assets']['office_equipment_and_it'], 2) }}</span></div>
            <div class="flex justify-between text-base font-black bg-slate-100 p-2.5 rounded-lg border-t">
                <span>Total Assets:</span><span class="font-mono">₹{{ number_format($balanceSheet['assets']['total_assets'], 2) }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3 text-sm">
            <h3 class="font-bold text-slate-800 border-b pb-2">Liabilities & Owner Equity</h3>
            <div class="flex justify-between"><span>Sundry Creditors (Accounts Payable):</span><span class="font-mono">₹{{ number_format($balanceSheet['liabilities_and_equity']['current_liabilities']['sundry_creditors_payable'], 2) }}</span></div>
            <div class="flex justify-between"><span>GST Output Tax Payable:</span><span class="font-mono">₹{{ number_format($balanceSheet['liabilities_and_equity']['current_liabilities']['gst_output_tax_payable'], 2) }}</span></div>
            <div class="flex justify-between font-bold border-t pt-2"><span>Total Current Liabilities:</span><span class="font-mono">₹{{ number_format($balanceSheet['liabilities_and_equity']['current_liabilities']['total_liabilities'], 2) }}</span></div>
            <div class="flex justify-between"><span>Owner Capital Account:</span><span class="font-mono">₹{{ number_format($balanceSheet['liabilities_and_equity']['equity']['owner_capital_account'], 2) }}</span></div>
            <div class="flex justify-between"><span>Retained Earnings / Current Surplus:</span><span class="font-mono">₹{{ number_format($balanceSheet['liabilities_and_equity']['equity']['current_period_surplus_pnl'], 2) }}</span></div>
            <div class="flex justify-between text-base font-black bg-slate-100 p-2.5 rounded-lg border-t">
                <span>Total Liabilities & Equity:</span><span class="font-mono">₹{{ number_format($balanceSheet['liabilities_and_equity']['total_liabilities_and_equity'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- 3. ITEM-WISE SALES, PURCHASE & PROFITABILITY REPORT -->
    <div x-show="tab === 'itemwise'" class="bg-white rounded-2xl border border-slate-200 p-5" style="display: none;">
        <h3 class="font-bold text-slate-800 mb-3">Item-Wise Sales, Purchase & Profit Margin Report</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                    <tr>
                        <th class="p-2.5">Product & Group</th>
                        <th class="p-2.5">HSN</th>
                        <th class="p-2.5 text-right">Qty Purchased</th>
                        <th class="p-2.5 text-right">Purchase Amt</th>
                        <th class="p-2.5 text-right">Qty Sold (Net)</th>
                        <th class="p-2.5 text-right">Net Sales Amt</th>
                        <th class="p-2.5 text-right">Est. Item Profit</th>
                        <th class="p-2.5 text-right">Closing Stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($itemWiseReport['items'] as $row)
                        <tr>
                            <td class="p-2.5">
                                <div class="font-bold text-slate-900">{{ $row['product_name'] }}</div>
                                <div class="text-slate-500">{{ $row['product_group'] }} (SKU: {{ $row['sku'] }})</div>
                            </td>
                            <td class="p-2.5 font-mono">{{ $row['hsn_sac_code'] }}</td>
                            <td class="p-2.5 text-right font-mono">{{ number_format($row['qty_purchased'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono">₹{{ number_format($row['purchase_amount'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono">{{ number_format($row['qty_sold'] - $row['qty_returned'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($row['net_sales_amount'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono font-bold text-emerald-700">₹{{ number_format($row['estimated_item_profit'], 2) }}</td>
                            <td class="p-2.5 text-right font-mono">{{ number_format($row['current_stock'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. SALES REPORT -->
    <div x-show="tab === 'sales'" class="bg-white rounded-2xl border border-slate-200 p-5" style="display: none;">
        <h3 class="font-bold text-slate-800 mb-3">Sales Register Report (Total: ₹{{ number_format($salesReport['totals']['grand_total'], 2) }})</h3>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                <tr>
                    <th class="p-2.5">Invoice No</th>
                    <th class="p-2.5">Date</th>
                    <th class="p-2.5">Client Name & GSTIN</th>
                    <th class="p-2.5 text-right">Taxable</th>
                    <th class="p-2.5 text-right">GST Tax</th>
                    <th class="p-2.5 text-right">Grand Total</th>
                    <th class="p-2.5 text-right">Balance Due</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach($salesReport['vouchers'] as $v)
                    <tr>
                        <td class="p-2.5 font-mono font-bold">{{ $v->document_number }}</td>
                        <td class="p-2.5">{{ $v->document_date->format('d M Y') }}</td>
                        <td class="p-2.5">{{ $v->party?->name }} ({{ $v->party?->gstin ?: 'Unreg' }})</td>
                        <td class="p-2.5 text-right font-mono">₹{{ number_format($v->taxable_amount, 2) }}</td>
                        <td class="p-2.5 text-right font-mono">₹{{ number_format($v->total_tax_amount, 2) }}</td>
                        <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($v->grand_total, 2) }}</td>
                        <td class="p-2.5 text-right font-mono text-rose-600">₹{{ number_format($v->balance_due, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- 5. PURCHASE-WISE REPORT -->
    <div x-show="tab === 'purchase'" class="bg-white rounded-2xl border border-slate-200 p-5" style="display: none;">
        <h3 class="font-bold text-slate-800 mb-3">Purchase-Wise Register Report (Total: ₹{{ number_format($purchaseReport['totals']['grand_total'], 2) }})</h3>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b">
                <tr>
                    <th class="p-2.5">Purchase No</th>
                    <th class="p-2.5">Supplier Ref</th>
                    <th class="p-2.5">Date</th>
                    <th class="p-2.5">Vendor Name & GSTIN</th>
                    <th class="p-2.5 text-right">Taxable</th>
                    <th class="p-2.5 text-right">Input GST</th>
                    <th class="p-2.5 text-right">Grand Total</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach($purchaseReport['vouchers'] as $v)
                    <tr>
                        <td class="p-2.5 font-mono font-bold">{{ $v->document_number }}</td>
                        <td class="p-2.5 font-mono">{{ $v->reference_number }}</td>
                        <td class="p-2.5">{{ $v->document_date->format('d M Y') }}</td>
                        <td class="p-2.5">{{ $v->party?->name }} ({{ $v->party?->gstin ?: 'Unreg' }})</td>
                        <td class="p-2.5 text-right font-mono">₹{{ number_format($v->taxable_amount, 2) }}</td>
                        <td class="p-2.5 text-right font-mono">₹{{ number_format($v->total_tax_amount, 2) }}</td>
                        <td class="p-2.5 text-right font-mono font-bold">₹{{ number_format($v->grand_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
