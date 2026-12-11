<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GST Return Report - {{ $returnType }}</title>
    <style>
        @page {
            margin: 12mm 10mm 15mm 10mm;
            size: a4 landscape;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt;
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
            font-size: 15pt;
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
        .badge-gst {
            background-color: #e0e7ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
        }
        .summary-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 12px;
        }
        .section-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #1e1b4b;
            background-color: #e0e7ff;
            padding: 5px 8px;
            border-left: 4px solid #4338ca;
            margin-top: 14px;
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
    </style>
</head>
<body>

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="width: 65%;">
                <div class="brand-title">{{ $business->business_name }}</div>
                @if($business->trade_name && $business->trade_name !== $business->business_name)
                    <div style="font-size: 9pt; color: #475569; font-weight: bold;">Trade Name: {{ $business->trade_name }}</div>
                @endif
                <div style="font-size: 8.5pt; color: #475569; margin-top: 2px;">
                    <strong>GSTIN:</strong> <span class="font-mono" style="font-size: 9.5pt; color: #1e1b4b; font-weight: bold;">{{ $business->gstin ?: 'UNREGISTERED / COMPOSITION' }}</span> &bull;
                    <strong>State:</strong> {{ $business->state_code }} - {{ $business->state_name }} &bull;
                    <strong>City:</strong> {{ $business->city }}
                </div>
            </td>
            <td style="width: 35%; text-align: right;">
                <div class="badge badge-gst" style="font-size: 10pt; padding: 4px 10px;">
                    STATUTORY GST RETURN: {{ $returnType }}
                </div>
                <div style="font-size: 8.5pt; color: #475569; margin-top: 4px;">
                    <strong>Period:</strong> {{ date('d M Y', strtotime($startDate)) }} to {{ date('d M Y', strtotime($endDate)) }}
                </div>
                <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                    Generated on {{ now()->format('d-m-Y H:i:s') }}
                </div>
            </td>
        </tr>
    </table>

    {{-- GSTR-1 SECTION --}}
    @if(in_array($returnType, ['GSTR-1', 'ALL']))
        <div class="section-title">GSTR-1: Outward Supplies & Tax Liability Summary</div>

        {{-- GSTR-1 Overview Cards --}}
        <table style="width: 100%; margin-bottom: 8px;">
            <tr>
                <td style="width: 25%; padding: 4px;">
                    <div class="summary-card">
                        <div style="font-size: 7.5pt; color: #64748b; text-transform: uppercase;">Total Taxable Sales</div>
                        <div style="font-size: 11pt; font-weight: bold; color: #0f172a;">₹{{ number_format($gstr1['totals']['taxable_value'] ?? 0, 2) }}</div>
                    </div>
                </td>
                <td style="width: 25%; padding: 4px;">
                    <div class="summary-card">
                        <div style="font-size: 7.5pt; color: #64748b; text-transform: uppercase;">Total Output Tax</div>
                        <div style="font-size: 11pt; font-weight: bold; color: #4338ca;">₹{{ number_format($gstr1['totals']['total_tax'] ?? 0, 2) }}</div>
                    </div>
                </td>
                <td style="width: 25%; padding: 4px;">
                    <div class="summary-card">
                        <div style="font-size: 7.5pt; color: #64748b; text-transform: uppercase;">CGST + SGST</div>
                        <div style="font-size: 11pt; font-weight: bold; color: #047857;">₹{{ number_format(($gstr1['totals']['cgst'] ?? 0) + ($gstr1['totals']['sgst'] ?? 0), 2) }}</div>
                    </div>
                </td>
                <td style="width: 25%; padding: 4px;">
                    <div class="summary-card">
                        <div style="font-size: 7.5pt; color: #64748b; text-transform: uppercase;">IGST (Inter-State)</div>
                        <div style="font-size: 11pt; font-weight: bold; color: #b45309;">₹{{ number_format($gstr1['totals']['igst'] ?? 0, 2) }}</div>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Table 4: B2B Invoices --}}
        <div style="font-size: 9pt; font-weight: bold; margin-bottom: 3px; color: #1e293b;">
            Table 4A, 4B: B2B Invoices (Taxable Outward Supplies to Registered Persons)
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 14%;">Recipient GSTIN</th>
                    <th style="width: 18%;">Customer / Party Name</th>
                    <th style="width: 12%;">Invoice No.</th>
                    <th style="width: 8%;">Date</th>
                    <th style="width: 10%;" class="text-right">Invoice Val</th>
                    <th style="width: 10%;">POS</th>
                    <th style="width: 9%;" class="text-right">Taxable</th>
                    <th style="width: 6%;" class="text-right">IGST</th>
                    <th style="width: 6%;" class="text-right">CGST</th>
                    <th style="width: 7%;" class="text-right">SGST</th>
                </tr>
            </thead>
            <tbody>
                @forelse($gstr1['b2b'] ?? [] as $inv)
                <tr>
                    <td class="font-mono font-bold">{{ $inv['ctin'] }}</td>
                    <td>{{ $inv['party_name'] }}</td>
                    <td class="font-mono">{{ $inv['invoice_number'] }}</td>
                    <td>{{ $inv['invoice_date'] }}</td>
                    <td class="text-right font-bold">₹{{ number_format($inv['invoice_value'], 2) }}</td>
                    <td>{{ $inv['pos'] }}</td>
                    <td class="text-right">₹{{ number_format($inv['taxable_value'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($inv['igst'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($inv['cgst'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($inv['sgst'], 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center" style="color: #64748b; padding: 8px;">No B2B Invoices recorded for this period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Table 12: HSN Summary --}}
        <div style="font-size: 9pt; font-weight: bold; margin-top: 10px; margin-bottom: 3px; color: #1e293b;">
            Table 12: HSN-Wise Summary of Outward Supplies
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">HSN/SAC Code</th>
                    <th style="width: 25%;">Product / Service Description</th>
                    <th style="width: 8%;">UQC</th>
                    <th style="width: 9%;" class="text-right">Total Qty</th>
                    <th style="width: 12%;" class="text-right">Total Value</th>
                    <th style="width: 12%;" class="text-right">Taxable Value</th>
                    <th style="width: 7%;" class="text-right">IGST</th>
                    <th style="width: 7%;" class="text-right">CGST</th>
                    <th style="width: 8%;" class="text-right">SGST</th>
                </tr>
            </thead>
            <tbody>
                @forelse($gstr1['hsn_summary'] ?? [] as $hsn)
                <tr>
                    <td class="font-mono font-bold">{{ $hsn['hsn_code'] }}</td>
                    <td>{{ $hsn['description'] }}</td>
                    <td class="text-center">{{ $hsn['uqc'] }}</td>
                    <td class="text-right">{{ number_format($hsn['quantity'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($hsn['total_value'], 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($hsn['taxable_value'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($hsn['igst'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($hsn['cgst'], 2) }}</td>
                    <td class="text-right">₹{{ number_format($hsn['sgst'], 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #64748b; padding: 8px;">No HSN summary data for this period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- GSTR-3B SECTION --}}
    @if(in_array($returnType, ['GSTR-3B', 'ALL']))
        <div class="section-title" style="page-break-before: {{ $returnType === 'ALL' ? 'always' : 'auto' }};">
            GSTR-3B: Monthly Summary Return & Tax Liability Offset Computation
        </div>

        {{-- Table 3.1: Outward Supplies --}}
        <div style="font-size: 9pt; font-weight: bold; margin-bottom: 3px; color: #1e293b;">
            3.1 Details of Outward Supplies & Inward Supplies Liable to Reverse Charge
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Nature of Supplies</th>
                    <th style="width: 15%;" class="text-right">Taxable Value</th>
                    <th style="width: 12%;" class="text-right">IGST</th>
                    <th style="width: 11%;" class="text-right">CGST</th>
                    <th style="width: 11%;" class="text-right">SGST</th>
                    <th style="width: 11%;" class="text-right">Cess</th>
                </tr>
            </thead>
            <tbody>
                @php $out = $gstr3b['table_3_1_outward_supplies'] ?? []; @endphp
                <tr>
                    <td>(a) Outward taxable supplies (other than zero rated, nil and exempted)</td>
                    <td class="text-right font-bold">₹{{ number_format($out['taxable_value'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['igst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['cgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['sgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['cess'] ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total Outward Tax Liability</td>
                    <td class="text-right font-bold">₹{{ number_format($out['taxable_value'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['igst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['cgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['sgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($out['cess'] ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Table 4: Eligible ITC --}}
        <div style="font-size: 9pt; font-weight: bold; margin-top: 10px; margin-bottom: 3px; color: #1e293b;">
            4. Eligible Input Tax Credit (ITC) Available (from Inward Purchases)
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Details of Input Tax Credit</th>
                    <th style="width: 15%;" class="text-right">Integrated Tax (IGST)</th>
                    <th style="width: 15%;" class="text-right">Central Tax (CGST)</th>
                    <th style="width: 15%;" class="text-right">State Tax (SGST)</th>
                    <th style="width: 15%;" class="text-right">Total ITC</th>
                </tr>
            </thead>
            <tbody>
                @php $itc = $gstr3b['table_4_eligible_itc'] ?? []; @endphp
                <tr>
                    <td>(A) ITC Available: All Other ITC (Purchases from Registered Vendors)</td>
                    <td class="text-right font-bold">₹{{ number_format($itc['igst'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($itc['cgst'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($itc['sgst'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($itc['total_itc'] ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>(C) Net ITC Available (A - B)</td>
                    <td class="text-right">₹{{ number_format($itc['igst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($itc['cgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($itc['sgst'] ?? 0, 2) }}</td>
                    <td class="text-right" style="color: #047857;">₹{{ number_format($itc['total_itc'] ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Table 6.1: Net Tax Payment Summary --}}
        <div style="font-size: 9pt; font-weight: bold; margin-top: 10px; margin-bottom: 3px; color: #1e293b;">
            6.1 Payment of Tax (Net Cash Tax Payable after ITC Setoff)
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 35%;">Tax Head</th>
                    <th style="width: 20%;" class="text-right">Total Tax Payable</th>
                    <th style="width: 20%;" class="text-right">Paid Through ITC</th>
                    <th style="width: 25%;" class="text-right">Net Tax Payable in Cash</th>
                </tr>
            </thead>
            <tbody>
                @php $pay = $gstr3b['table_6_1_tax_payment_summary'] ?? []; @endphp
                <tr>
                    <td>Integrated Tax (IGST)</td>
                    <td class="text-right font-bold">₹{{ number_format($out['igst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($itc['igst'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold" style="color: #b91c1c;">₹{{ number_format($pay['net_cash_igst'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td>Central Tax (CGST)</td>
                    <td class="text-right font-bold">₹{{ number_format($out['cgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($itc['cgst'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold" style="color: #b91c1c;">₹{{ number_format($pay['net_cash_cgst'] ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td>State Tax (SGST)</td>
                    <td class="text-right font-bold">₹{{ number_format($out['sgst'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($itc['sgst'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold" style="color: #b91c1c;">₹{{ number_format($pay['net_cash_sgst'] ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row" style="background-color: #fef2f2;">
                    <td>Total Net Cash Payable to Government</td>
                    <td class="text-right">₹{{ number_format($out['total_tax'] ?? 0, 2) }}</td>
                    <td class="text-right">₹{{ number_format($itc['total_itc'] ?? 0, 2) }}</td>
                    <td class="text-right font-bold" style="color: #991b1b; font-size: 9.5pt;">₹{{ number_format($pay['total_net_cash_tax_payable'] ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- Footer --}}
    <div class="footer">
        Generated automatically by <strong>TaxKrit GST ERP</strong> &bull; Developed by Mondique Solutions (OPC) Private Limited &bull; Certified GST Statutory Report
    </div>

</body>
</html>
