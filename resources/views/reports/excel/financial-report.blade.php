<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Financial Statements - {{ strtoupper($reportType) }}</title>
    <style>
        .header { background-color: #0f172a; color: #ffffff; font-weight: bold; text-align: center; }
        .sub-header { background-color: #047857; color: #ffffff; font-weight: bold; }
        .table-header { background-color: #1e293b; color: #ffffff; font-weight: bold; }
        .total-row { background-color: #f1f5f9; font-weight: bold; }
        .num { mso-number-format:"\#\,\#\#0\.00"; text-align: right; }
        .text { mso-number-format:"\@"; }
        .date { mso-number-format:"dd\/mm\/yyyy"; }
    </style>
</head>
<body>

    <table border="1">
        <tr>
            <th colspan="10" class="header" style="font-size: 14pt; height: 35px;">
                {{ $business->business_name }} — FINANCIAL STATEMENTS & ACCOUNT MANAGEMENT
            </th>
        </tr>
        <tr>
            <td colspan="5"><strong>GSTIN:</strong> {{ $business->gstin ?: 'UNREGISTERED' }}</td>
            <td colspan="5"><strong>Period:</strong> {{ $startDate }} to {{ $endDate }}</td>
        </tr>
        <tr>
            <td colspan="5"><strong>Report Type:</strong> {{ strtoupper($reportType) }}</td>
            <td colspan="5"><strong>Exported At:</strong> {{ now()->toDateTimeString() }}</td>
        </tr>
        <tr><td colspan="10"></td></tr>

        {{-- 1. PROFIT & LOSS --}}
        @if(in_array($reportType, ['pnl', 'all']))
            <tr>
                <th colspan="10" class="sub-header" style="font-size: 11pt;">
                    TRADING, PROFIT & LOSS STATEMENT (INCOME STATEMENT)
                </th>
            </tr>
            <tr class="table-header">
                <th colspan="7">Particulars</th>
                <th colspan="3">Amount (INR)</th>
            </tr>
            <tr>
                <td colspan="7">Gross Taxable Sales Revenue</td>
                <td colspan="3" class="num">{{ number_format($pnl['revenue']['gross_sales_taxable'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="7">Less: Sales Returns & Credit Notes</td>
                <td colspan="3" class="num">-{{ number_format($pnl['revenue']['less_sales_returns'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="7"><strong>Net Operating Sales Revenue</strong></td>
                <td colspan="3" class="num"><strong>{{ number_format($pnl['revenue']['net_sales_revenue'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>
            <tr>
                <td colspan="7">Shipping & Ancillary Revenue</td>
                <td colspan="3" class="num">{{ number_format($pnl['revenue']['shipping_and_other_inc'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="7">Cost of Goods Sold (COGS)</td>
                <td colspan="3" class="num">-{{ number_format($pnl['cost_of_goods_sold']['total_cogs'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr class="total-row" style="background-color: #e0f2fe;">
                <td colspan="7"><strong>GROSS PROFIT (Margin: {{ $pnl['gross_margin_pct'] ?? 0 }}%)</strong></td>
                <td colspan="3" class="num" style="color: #0369a1;"><strong>{{ number_format($pnl['gross_profit'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>
            <tr>
                <td colspan="7">Operating & Indirect Expenses</td>
                <td colspan="3" class="num">-{{ number_format($pnl['operating_expenses']['total_expenses'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr class="total-row" style="background-color: #dcfce7;">
                <td colspan="7"><strong>NET PROFIT / SURPLUS FOR THE PERIOD (Net Margin: {{ $pnl['net_margin_pct'] ?? 0 }}%)</strong></td>
                <td colspan="3" class="num" style="color: #15803d; font-size: 11pt;"><strong>{{ number_format($pnl['net_profit'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>
            <tr><td colspan="10"></td></tr>
        @endif

        {{-- 2. BALANCE SHEET --}}
        @if(in_array($reportType, ['balance_sheet', 'all']))
            <tr>
                <th colspan="10" class="sub-header" style="font-size: 11pt;">
                    BALANCE SHEET STATEMENT &bull; As of {{ $endDate }}
                </th>
            </tr>
            <tr class="table-header">
                <th colspan="4">Liabilities & Equity</th>
                <th>Amount (INR)</th>
                <th colspan="4">Assets & Receivables</th>
                <th>Amount (INR)</th>
            </tr>
            <tr>
                <td colspan="4">Sundry Creditors (Accounts Payable)</td>
                <td class="num">{{ number_format($bs['liabilities_and_equity']['current_liabilities']['sundry_creditors_payable'] ?? 0, 2, '.', '') }}</td>
                <td colspan="4">Cash & Bank Balances</td>
                <td class="num">{{ number_format($bs['assets']['current_assets']['cash_and_bank_balances'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="4">GST Output Tax Liability Payable</td>
                <td class="num">{{ number_format($bs['liabilities_and_equity']['current_liabilities']['gst_output_tax_payable'] ?? 0, 2, '.', '') }}</td>
                <td colspan="4">Sundry Debtors (Accounts Receivable)</td>
                <td class="num">{{ number_format($bs['assets']['current_assets']['sundry_debtors_receivable'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="4">Owner Capital Account</td>
                <td class="num">{{ number_format($bs['liabilities_and_equity']['equity']['owner_capital_account'] ?? 0, 2, '.', '') }}</td>
                <td colspan="4">Closing Inventory Stock Valuation</td>
                <td class="num">{{ number_format($bs['assets']['current_assets']['closing_inventory_valuation'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="4">Current Period Surplus / Retained Earnings</td>
                <td class="num">{{ number_format($bs['liabilities_and_equity']['equity']['current_period_surplus_pnl'] ?? 0, 2, '.', '') }}</td>
                <td colspan="4">GST Input Tax Credit (ITC Available)</td>
                <td class="num">{{ number_format($bs['assets']['current_assets']['gst_input_tax_credit'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr>
                <td colspan="4"></td>
                <td></td>
                <td colspan="4">Office Equipment & Fixed Assets</td>
                <td class="num">{{ number_format($bs['assets']['fixed_assets']['office_equipment_and_it'] ?? 0, 2, '.', '') }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="4"><strong>TOTAL LIABILITIES & EQUITY</strong></td>
                <td class="num"><strong>{{ number_format($bs['liabilities_and_equity']['total_liabilities_and_equity'] ?? 0, 2, '.', '') }}</strong></td>
                <td colspan="4"><strong>TOTAL ASSETS</strong></td>
                <td class="num"><strong>{{ number_format($bs['assets']['total_assets'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>
            <tr><td colspan="10"></td></tr>
        @endif

        {{-- 3. SALES REGISTER --}}
        @if(in_array($reportType, ['sales', 'all']))
            <tr>
                <th colspan="10" class="sub-header" style="font-size: 11pt;">
                    SALES REGISTER &bull; Total Count: {{ $sales['totals']['count'] ?? 0 }}
                </th>
            </tr>
            <tr class="table-header">
                <th>Invoice Number</th>
                <th>Date</th>
                <th colspan="2">Customer Name</th>
                <th>GSTIN</th>
                <th>Taxable Amount</th>
                <th>CGST</th>
                <th>SGST</th>
                <th>IGST</th>
                <th>Grand Total</th>
            </tr>
            @forelse($sales['vouchers'] ?? [] as $inv)
                <tr>
                    <td class="text">{{ $inv->document_number }}</td>
                    <td class="date">{{ $inv->document_date ? $inv->document_date->format('d/m/Y') : '-' }}</td>
                    <td colspan="2">{{ $inv->party->name ?? 'Walk-in' }}</td>
                    <td class="text">{{ $inv->party->gstin ?? 'Unregistered' }}</td>
                    <td class="num">{{ number_format($inv->taxable_amount, 2, '.', '') }}</td>
                    <td class="num">{{ number_format($inv->cgst_amount, 2, '.', '') }}</td>
                    <td class="num">{{ number_format($inv->sgst_amount, 2, '.', '') }}</td>
                    <td class="num">{{ number_format($inv->igst_amount, 2, '.', '') }}</td>
                    <td class="num"><strong>{{ number_format($inv->grand_total, 2, '.', '') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align: center;">No Sales Vouchers</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="5" style="text-align: right;"><strong>TOTAL SALES:</strong></td>
                <td class="num"><strong>{{ number_format($sales['totals']['taxable_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($sales['totals']['cgst_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($sales['totals']['sgst_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($sales['totals']['igst_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($sales['totals']['grand_total'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>
            <tr><td colspan="10"></td></tr>
        @endif

        {{-- 4. PURCHASE REGISTER --}}
        @if(in_array($reportType, ['purchase', 'all']))
            <tr>
                <th colspan="10" class="sub-header" style="font-size: 11pt;">
                    PURCHASE REGISTER &bull; Total Count: {{ $purchase['totals']['count'] ?? 0 }}
                </th>
            </tr>
            <tr class="table-header">
                <th>Bill Number</th>
                <th>Date</th>
                <th colspan="2">Vendor Name</th>
                <th>GSTIN</th>
                <th>Taxable Amount</th>
                <th>CGST</th>
                <th>SGST</th>
                <th>IGST</th>
                <th>Grand Total</th>
            </tr>
            @forelse($purchase['vouchers'] ?? [] as $bill)
                <tr>
                    <td class="text">{{ $bill->document_number }}</td>
                    <td class="date">{{ $bill->document_date ? $bill->document_date->format('d/m/Y') : '-' }}</td>
                    <td colspan="2">{{ $bill->party->name ?? 'Vendor' }}</td>
                    <td class="text">{{ $bill->party->gstin ?? 'Unregistered' }}</td>
                    <td class="num">{{ number_format($bill->taxable_amount, 2, '.', '') }}</td>
                    <td class="num">{{ number_format($bill->cgst_amount, 2, '.', '') }}</td>
                    <td class="num">{{ number_format($bill->sgst_amount, 2, '.', '') }}</td>
                    <td class="num">{{ number_format($bill->igst_amount, 2, '.', '') }}</td>
                    <td class="num"><strong>{{ number_format($bill->grand_total, 2, '.', '') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align: center;">No Purchase Vouchers</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="5" style="text-align: right;"><strong>TOTAL PURCHASES:</strong></td>
                <td class="num"><strong>{{ number_format($purchase['totals']['taxable_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($purchase['totals']['cgst_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($purchase['totals']['sgst_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($purchase['totals']['igst_amount'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($purchase['totals']['grand_total'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>
            <tr><td colspan="10"></td></tr>
        @endif

        {{-- 5. ITEM-WISE PROFITABILITY --}}
        @if(in_array($reportType, ['itemwise', 'all']))
            <tr>
                <th colspan="10" class="sub-header" style="font-size: 11pt;">
                    ITEM-WISE SALES, PURCHASE & MARGIN PROFITABILITY
                </th>
            </tr>
            <tr class="table-header">
                <th colspan="2">Product Name</th>
                <th>SKU</th>
                <th>HSN/SAC</th>
                <th>Qty Sold</th>
                <th>Sales Revenue</th>
                <th>Qty Bought</th>
                <th>Purchase Cost</th>
                <th>Estimated Profit</th>
                <th>Current Stock</th>
            </tr>
            @forelse($itemwise['items'] ?? [] as $item)
                <tr>
                    <td colspan="2">{{ $item['product_name'] }}</td>
                    <td class="text">{{ $item['sku'] }}</td>
                    <td class="text">{{ $item['hsn_sac_code'] }}</td>
                    <td class="num">{{ number_format($item['qty_sold'], 0, '.', '') }}</td>
                    <td class="num">{{ number_format($item['net_sales_amount'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($item['qty_purchased'], 0, '.', '') }}</td>
                    <td class="num">{{ number_format($item['purchase_amount'], 2, '.', '') }}</td>
                    <td class="num" style="color: {{ $item['estimated_item_profit'] >= 0 ? '#15803d' : '#b91c1c' }};">
                        <strong>{{ number_format($item['estimated_item_profit'], 2, '.', '') }}</strong>
                    </td>
                    <td class="num">{{ number_format($item['current_stock'], 0, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align: center;">No Item Data</td></tr>
            @endforelse
        @endif
    </table>

</body>
</html>
