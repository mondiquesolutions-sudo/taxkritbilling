<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Statements - {{ strtoupper($reportType) }}</title>
    <style>
        @page {
            margin: 12mm 10mm 15mm 10mm;
            size: a4 {{ in_array($reportType, ['sales', 'purchase', 'itemwise', 'all']) ? 'landscape' : 'portrait' }};
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.35;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .brand-title {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 8pt;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .badge-fin {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .section-title {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
            background-color: #f1f5f9;
            padding: 5px 8px;
            border-left: 4px solid #0f172a;
            margin-top: 12px;
            margin-bottom: 6px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8pt;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            padding: 5px 6px;
            text-align: left;
            border: 1px solid #0f172a;
        }
        table.data-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        table.data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.data-table tr.total-row {
            background-color: #f1f5f9;
            font-weight: bold;
            border-top: 2px solid #0f172a;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: monospace, Courier; }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            font-size: 7.5pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            text-align: center;
        }
        .double-underline {
            border-bottom: 3px double #0f172a;
        }
    </style>
</head>
<body>

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="width: 65%;">
                <div class="brand-title">{{ $business->business_name }}</div>
                <div style="font-size: 8.5pt; color: #475569; margin-top: 2px;">
                    <strong>GSTIN:</strong> <span class="font-mono">{{ $business->gstin ?: 'UNREGISTERED' }}</span> &bull;
                    <strong>State:</strong> {{ $business->state_code }} - {{ $business->state_name }} &bull;
                    <strong>City:</strong> {{ $business->city }}
                </div>
            </td>
            <td style="width: 35%; text-align: right;">
                <div class="badge badge-fin">
                    FINANCIAL REPORT: {{ strtoupper($reportType) }}
                </div>
                <div style="font-size: 8pt; color: #475569; margin-top: 4px;">
                    <strong>Period:</strong> {{ date('d M Y', strtotime($startDate)) }} to {{ date('d M Y', strtotime($endDate)) }}
                </div>
                <div style="font-size: 7.5pt; color: #64748b;">
                    Generated on {{ now()->format('d-m-Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    {{-- 1. PROFIT & LOSS STATEMENT --}}
    @if(in_array($reportType, ['pnl', 'all']))
        <div class="section-title">Trading, Profit & Loss Statement (Income Statement)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 65%;">Particulars / Account Description</th>
                    <th style="width: 35%;" class="text-right">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="2">I. Revenue from Operations</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Gross Taxable Sales</td>
                    <td class="text-right">₹{{ number_format($pnl['revenue']['gross_sales_taxable'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Less: Sales Returns & Credit Notes</td>
                    <td class="text-right">- ₹{{ number_format($pnl['revenue']['less_sales_returns'] ?? 0, 2) }}</td>
                </tr>
                <tr style="font-weight: bold; background-color: #f1f5f9;">
                    <td style="padding-left: 20px;">Net Sales Revenue</td>
                    <td class="text-right">₹{{ number_format($pnl['revenue']['net_sales_revenue'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Shipping Charges & Other Operating Income</td>
                    <td class="text-right">₹{{ number_format($pnl['revenue']['shipping_and_other_inc'] ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total Operating Revenue (A)</td>
                    <td class="text-right">₹{{ number_format($pnl['revenue']['total_revenue'] ?? 0, 2) }}</td>
                </tr>

                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="2">II. Cost of Goods Sold (COGS)</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Opening Stock Inventory Valuation</td>
                    <td class="text-right">₹{{ number_format($pnl['cost_of_goods_sold']['opening_stock_valuation'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Add: Net Purchases (Goods Inward)</td>
                    <td class="text-right">₹{{ number_format($pnl['cost_of_goods_sold']['add_net_purchases'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Less: Closing Stock Valuation</td>
                    <td class="text-right">- ₹{{ number_format($pnl['cost_of_goods_sold']['less_closing_stock_val'] ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total Cost of Goods Sold (B)</td>
                    <td class="text-right">₹{{ number_format($pnl['cost_of_goods_sold']['total_cogs'] ?? 0, 2) }}</td>
                </tr>

                <tr class="total-row" style="background-color: #e0f2fe;">
                    <td><strong>GROSS PROFIT (A - B)</strong> &bull; Margin: {{ $pnl['gross_margin_pct'] ?? 0 }}%</td>
                    <td class="text-right font-bold" style="color: #0369a1; font-size: 9.5pt;">
                        ₹{{ number_format($pnl['gross_profit'] ?? 0, 2) }}
                    </td>
                </tr>

                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="2">III. Operating & Administrative Expenses</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Discounts Allowed & Trade Concessions</td>
                    <td class="text-right">₹{{ number_format($pnl['operating_expenses']['discounts_given'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Indirect Administrative & Operational Expenses</td>
                    <td class="text-right">₹{{ number_format($pnl['operating_expenses']['indirect_admin_expenses'] ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total Operating Expenses (C)</td>
                    <td class="text-right">₹{{ number_format($pnl['operating_expenses']['total_expenses'] ?? 0, 2) }}</td>
                </tr>

                <tr class="total-row" style="background-color: #dcfce7;">
                    <td><strong>NET PROFIT / SURPLUS FOR THE PERIOD</strong> &bull; Net Margin: {{ $pnl['net_margin_pct'] ?? 0 }}%</td>
                    <td class="text-right font-bold double-underline" style="color: #15803d; font-size: 10pt;">
                        ₹{{ number_format($pnl['net_profit'] ?? 0, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 2. BALANCE SHEET --}}
    @if(in_array($reportType, ['balance_sheet', 'all']))
        <div class="section-title" style="page-break-before: {{ $reportType === 'all' ? 'always' : 'auto' }};">
            Balance Sheet Statement (Assets vs Liabilities & Equity) &bull; As of {{ date('d M Y', strtotime($endDate)) }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Liabilities & Owner's Equity</th>
                    <th style="width: 50%;">Assets & Investments</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    {{-- Left Column: Liabilities --}}
                    <td style="padding: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr style="background-color: #f8fafc; font-weight: bold;">
                                <td colspan="2" style="border: none; padding: 4px 6px;">1. Current Liabilities</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Sundry Creditors (Accounts Payable)</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['liabilities_and_equity']['current_liabilities']['sundry_creditors_payable'] ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">GST Output Tax Liability Payable</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['liabilities_and_equity']['current_liabilities']['gst_output_tax_payable'] ?? 0, 2) }}</td>
                            </tr>
                            <tr style="font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td style="padding: 4px 6px;">Total Liabilities (A)</td>
                                <td style="padding: 4px 6px;" class="text-right">₹{{ number_format($bs['liabilities_and_equity']['current_liabilities']['total_liabilities'] ?? 0, 2) }}</td>
                            </tr>

                            <tr style="background-color: #f8fafc; font-weight: bold;">
                                <td colspan="2" style="border: none; padding: 6px 6px 4px 6px;">2. Owner's Equity & Capital</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Owner / Partner Capital Account</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['liabilities_and_equity']['equity']['owner_capital_account'] ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Current Period Surplus / Retained Earnings</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['liabilities_and_equity']['equity']['current_period_surplus_pnl'] ?? 0, 2) }}</td>
                            </tr>
                            <tr style="font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td style="padding: 4px 6px;">Total Equity (B)</td>
                                <td style="padding: 4px 6px;" class="text-right">₹{{ number_format($bs['liabilities_and_equity']['equity']['total_equity'] ?? 0, 2) }}</td>
                            </tr>
                        </table>
                    </td>

                    {{-- Right Column: Assets --}}
                    <td style="padding: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr style="background-color: #f8fafc; font-weight: bold;">
                                <td colspan="2" style="border: none; padding: 4px 6px;">1. Current Assets</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Cash & Bank Balances</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['assets']['current_assets']['cash_and_bank_balances'] ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Sundry Debtors (Receivables)</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['assets']['current_assets']['sundry_debtors_receivable'] ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Closing Inventory Stock Valuation</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['assets']['current_assets']['closing_inventory_valuation'] ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">GST Input Tax Credit (ITC Available)</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['assets']['current_assets']['gst_input_tax_credit'] ?? 0, 2) }}</td>
                            </tr>

                            <tr style="background-color: #f8fafc; font-weight: bold;">
                                <td colspan="2" style="border: none; padding: 6px 6px 4px 6px;">2. Fixed & Capital Assets</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 3px 6px 3px 15px;">Office Equipment & IT Infrastructure</td>
                                <td style="border: none; padding: 3px 6px;" class="text-right">₹{{ number_format($bs['assets']['fixed_assets']['office_equipment_and_it'] ?? 0, 2) }}</td>
                            </tr>
                            <tr style="font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td style="padding: 4px 6px;">Total Fixed Assets</td>
                                <td style="padding: 4px 6px;" class="text-right">₹{{ number_format($bs['assets']['fixed_assets']['office_equipment_and_it'] ?? 0, 2) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Balance Sheet Reconciliation Totals --}}
                <tr class="total-row" style="background-color: #f1f5f9;">
                    <td class="text-right font-bold" style="font-size: 9.5pt; padding: 6px;">
                        TOTAL LIABILITIES & EQUITY: ₹{{ number_format($bs['liabilities_and_equity']['total_liabilities_and_equity'] ?? 0, 2) }}
                    </td>
                    <td class="text-right font-bold" style="font-size: 9.5pt; padding: 6px;">
                        TOTAL ASSETS: ₹{{ number_format($bs['assets']['total_assets'] ?? 0, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 3. SALES REGISTER --}}
    @if(in_array($reportType, ['sales', 'all']))
        <div class="section-title" style="page-break-before: {{ $reportType === 'all' ? 'always' : 'auto' }};">
            Sales Register Report &bull; Total Invoices: {{ $sales['totals']['count'] ?? 0 }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Invoice No.</th>
                    <th style="width: 8%;">Date</th>
                    <th style="width: 20%;">Customer / Client Name</th>
                    <th style="width: 13%;">GSTIN</th>
                    <th style="width: 10%;" class="text-right">Taxable</th>
                    <th style="width: 7%;" class="text-right">CGST</th>
                    <th style="width: 7%;" class="text-right">SGST</th>
                    <th style="width: 7%;" class="text-right">IGST</th>
                    <th style="width: 9%;" class="text-right">Total</th>
                    <th style="width: 7%;" class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales['vouchers'] ?? [] as $inv)
                <tr>
                    <td class="font-mono font-bold">{{ $inv->document_number }}</td>
                    <td>{{ $inv->document_date ? $inv->document_date->format('d-m-Y') : '-' }}</td>
                    <td>{{ $inv->party->name ?? 'Walk-in Customer' }}</td>
                    <td class="font-mono">{{ $inv->party->gstin ?? 'Unregistered' }}</td>
                    <td class="text-right">₹{{ number_format($inv->taxable_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($inv->cgst_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($inv->sgst_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($inv->igst_amount, 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($inv->grand_total, 2) }}</td>
                    <td class="text-center">{{ ucfirst($inv->payment_status) }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center">No sales invoices found for this period.</td></tr>
                @endforelse
                <tr class="total-row">
                    <td colspan="4" class="text-right">TOTAL SALES:</td>
                    <td class="text-right">₹{{ number_format($sales['totals']['taxable_amount'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sales['totals']['cgst_amount'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sales['totals']['sgst_amount'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sales['totals']['igst_amount'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($sales['totals']['grand_total'] ?? 0, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 4. PURCHASE REGISTER --}}
    @if(in_array($reportType, ['purchase', 'all']))
        <div class="section-title" style="page-break-before: {{ $reportType === 'all' ? 'always' : 'auto' }};">
            Purchase Register Report &bull; Total Bills: {{ $purchase['totals']['count'] ?? 0 }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Bill No.</th>
                    <th style="width: 8%;">Date</th>
                    <th style="width: 20%;">Vendor / Supplier Name</th>
                    <th style="width: 13%;">Vendor GSTIN</th>
                    <th style="width: 10%;" class="text-right">Taxable</th>
                    <th style="width: 7%;" class="text-right">CGST</th>
                    <th style="width: 7%;" class="text-right">SGST</th>
                    <th style="width: 7%;" class="text-right">IGST</th>
                    <th style="width: 9%;" class="text-right">Grand Total</th>
                    <th style="width: 7%;" class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchase['vouchers'] ?? [] as $bill)
                <tr>
                    <td class="font-mono font-bold">{{ $bill->document_number }}</td>
                    <td>{{ $bill->document_date ? $bill->document_date->format('d-m-Y') : '-' }}</td>
                    <td>{{ $bill->party->name ?? 'Direct Vendor' }}</td>
                    <td class="font-mono">{{ $bill->party->gstin ?? 'Unregistered' }}</td>
                    <td class="text-right">₹{{ number_format($bill->taxable_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($bill->cgst_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($bill->sgst_amount, 2) }}</td>
                    <td class="text-right">₹{{ number_format($bill->igst_amount, 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($bill->grand_total, 2) }}</td>
                    <td class="text-center">{{ ucfirst($bill->payment_status) }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center">No purchase bills found for this period.</td></tr>
                @endforelse
                <tr class="total-row">
                    <td colspan="4" class="text-right">TOTAL PURCHASES:</td>
                    <td class="text-right">₹{{ number_format($purchase['totals']['taxable_amount'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($purchase['totals']['cgst_amount'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($purchase['totals']['sgst_amount'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($purchase['totals']['igst_amount'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($purchase['totals']['grand_total'] ?? 0, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 5. ITEM-WISE PROFITABILITY --}}
    @if(in_array($reportType, ['itemwise', 'all']))
        <div class="section-title" style="page-break-before: {{ $reportType === 'all' ? 'always' : 'auto' }};">
            Item-Wise Sales, Purchase & Margin Profitability Report
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 25%;">Product Name</th>
                    <th style="width: 10%;">SKU</th>
                    <th style="width: 9%;">HSN</th>
                    <th style="width: 8%;" class="text-right">Sold Qty</th>
                    <th style="width: 12%;" class="text-right">Sales Revenue</th>
                    <th style="width: 8%;" class="text-right">Buy Qty</th>
                    <th style="width: 12%;" class="text-right">Purchase Cost</th>
                    <th style="width: 10%;" class="text-right">Item Profit</th>
                    <th style="width: 6%;" class="text-right">Stock</th>
                </tr>
            </thead>
            <tbody>
                @forelse($itemwise['items'] ?? [] as $item)
                <tr>
                    <td class="font-bold">{{ $item['product_name'] }}</td>
                    <td class="font-mono text-[7.5pt]">{{ $item['sku'] }}</td>
                    <td class="font-mono">{{ $item['hsn_sac_code'] }}</td>
                    <td class="text-right">{{ number_format($item['qty_sold'], 0) }}</td>
                    <td class="text-right">₹{{ number_format($item['net_sales_amount'], 2) }}</td>
                    <td class="text-right">{{ number_format($item['qty_purchased'], 0) }}</td>
                    <td class="text-right">₹{{ number_format($item['purchase_amount'], 2) }}</td>
                    <td class="text-right font-bold" style="color: {{ $item['estimated_item_profit'] >= 0 ? '#15803d' : '#b91c1c' }};">
                        ₹{{ number_format($item['estimated_item_profit'], 2) }}
                    </td>
                    <td class="text-right">{{ number_format($item['current_stock'], 0) }}</td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center">No item data recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- Footer --}}
    <div class="footer">
        Generated automatically by <strong>TaxKrit GST ERP</strong> &bull; Developed by Mondique Solutions (OPC) Private Limited &bull; Official Financial Statement
    </div>

</body>
</html>
