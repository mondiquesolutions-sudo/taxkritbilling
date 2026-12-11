<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>GST Return Report - {{ $returnType }}</title>
    <style>
        .header { background-color: #0f172a; color: #ffffff; font-weight: bold; text-align: center; }
        .sub-header { background-color: #4338ca; color: #ffffff; font-weight: bold; }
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
                {{ $business->business_name }} — GST RETURN REPORT ({{ $returnType }})
            </th>
        </tr>
        <tr>
            <td colspan="5"><strong>GSTIN:</strong> {{ $business->gstin ?: 'UNREGISTERED' }}</td>
            <td colspan="5"><strong>Period:</strong> {{ $startDate }} to {{ $endDate }}</td>
        </tr>
        <tr>
            <td colspan="5"><strong>State:</strong> {{ $business->state_code }} - {{ $business->state_name }}</td>
            <td colspan="5"><strong>Exported At:</strong> {{ now()->toDateTimeString() }}</td>
        </tr>
        <tr><td colspan="10"></td></tr>

        @if(in_array($returnType, ['GSTR-1', 'ALL']))
            <tr>
                <th colspan="10" class="sub-header" style="font-size: 11pt;">
                    GSTR-1: Table 4A/4B — B2B Invoices (Outward Taxable Supplies to Registered Persons)
                </th>
            </tr>
            <tr class="table-header">
                <th>Recipient GSTIN</th>
                <th>Party Name</th>
                <th>Invoice Number</th>
                <th>Invoice Date</th>
                <th>Invoice Value</th>
                <th>Place of Supply</th>
                <th>Reverse Charge</th>
                <th>Taxable Value</th>
                <th>Integrated Tax (IGST)</th>
                <th>Central Tax (CGST)</th>
                <th>State Tax (SGST)</th>
            </tr>
            @forelse($gstr1['b2b'] ?? [] as $inv)
                <tr>
                    <td class="text">{{ $inv['ctin'] }}</td>
                    <td>{{ $inv['party_name'] }}</td>
                    <td class="text">{{ $inv['invoice_number'] }}</td>
                    <td class="date">{{ $inv['invoice_date'] }}</td>
                    <td class="num">{{ number_format($inv['invoice_value'], 2, '.', '') }}</td>
                    <td>{{ $inv['pos'] }}</td>
                    <td style="text-align: center;">{{ $inv['reverse_charge'] }}</td>
                    <td class="num">{{ number_format($inv['taxable_value'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($inv['igst'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($inv['cgst'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($inv['sgst'], 2, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align: center;">No B2B Invoices</td></tr>
            @endforelse

            <tr class="total-row">
                <td colspan="4" style="text-align: right;"><strong>TOTAL GSTR-1 OUTWARD SUPPLIES:</strong></td>
                <td class="num"><strong>{{ number_format($gstr1['totals']['invoice_value'] ?? 0, 2, '.', '') }}</strong></td>
                <td colspan="2"></td>
                <td class="num"><strong>{{ number_format($gstr1['totals']['taxable_value'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($gstr1['totals']['igst'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($gstr1['totals']['cgst'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num"><strong>{{ number_format($gstr1['totals']['sgst'] ?? 0, 2, '.', '') }}</strong></td>
            </tr>

            <tr><td colspan="11"></td></tr>

            <tr>
                <th colspan="11" class="sub-header" style="font-size: 11pt;">
                    GSTR-1: Table 12 — HSN-Wise Summary of Outward Supplies
                </th>
            </tr>
            <tr class="table-header">
                <th>HSN/SAC Code</th>
                <th colspan="2">Description</th>
                <th>UQC</th>
                <th>Total Quantity</th>
                <th>Total Value</th>
                <th>Taxable Value</th>
                <th>IGST Amount</th>
                <th>CGST Amount</th>
                <th colspan="2">SGST Amount</th>
            </tr>
            @forelse($gstr1['hsn_summary'] ?? [] as $hsn)
                <tr>
                    <td class="text">{{ $hsn['hsn_code'] }}</td>
                    <td colspan="2">{{ $hsn['description'] }}</td>
                    <td style="text-align: center;">{{ $hsn['uqc'] }}</td>
                    <td class="num">{{ number_format($hsn['quantity'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($hsn['total_value'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($hsn['taxable_value'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($hsn['igst'], 2, '.', '') }}</td>
                    <td class="num">{{ number_format($hsn['cgst'], 2, '.', '') }}</td>
                    <td colspan="2" class="num">{{ number_format($hsn['sgst'], 2, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align: center;">No HSN Data</td></tr>
            @endforelse
            <tr><td colspan="11"></td></tr>
        @endif

        @if(in_array($returnType, ['GSTR-3B', 'ALL']))
            <tr>
                <th colspan="11" class="sub-header" style="font-size: 11pt;">
                    GSTR-3B: Table 3.1 & 4 — Monthly Tax Computation & ITC Summary
                </th>
            </tr>
            <tr class="table-header">
                <th colspan="5">Details of Outward Supplies</th>
                <th>Taxable Value</th>
                <th>IGST</th>
                <th>CGST</th>
                <th>SGST</th>
                <th colspan="2">Cess</th>
            </tr>
            @php $out = $gstr3b['table_3_1_outward_supplies'] ?? []; @endphp
            <tr>
                <td colspan="5">Outward taxable supplies (other than zero rated, nil and exempted)</td>
                <td class="num">{{ number_format($out['taxable_value'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($out['igst'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($out['cgst'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($out['sgst'] ?? 0, 2, '.', '') }}</td>
                <td colspan="2" class="num">{{ number_format($out['cess'] ?? 0, 2, '.', '') }}</td>
            </tr>

            <tr class="table-header">
                <th colspan="5">Details of Eligible Input Tax Credit (ITC)</th>
                <th>Total ITC</th>
                <th>IGST</th>
                <th>CGST</th>
                <th>SGST</th>
                <th colspan="2">Cess</th>
            </tr>
            @php $itc = $gstr3b['table_4_eligible_itc'] ?? []; @endphp
            <tr>
                <td colspan="5">All other ITC (Inward purchases from registered vendors)</td>
                <td class="num">{{ number_format($itc['total_itc'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($itc['igst'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($itc['cgst'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($itc['sgst'] ?? 0, 2, '.', '') }}</td>
                <td colspan="2" class="num">{{ number_format($itc['cess'] ?? 0, 2, '.', '') }}</td>
            </tr>

            <tr class="table-header">
                <th colspan="5">Table 6.1: Net Cash Tax Payable (After ITC Offset)</th>
                <th>Total Cash Tax</th>
                <th>IGST</th>
                <th>CGST</th>
                <th>SGST</th>
                <th colspan="2">Status</th>
            </tr>
            @php $pay = $gstr3b['table_6_1_tax_payment_summary'] ?? []; @endphp
            <tr class="total-row">
                <td colspan="5">Net Cash Tax Payable to Govt</td>
                <td class="num" style="color: #b91c1c;"><strong>{{ number_format($pay['total_net_cash_tax_payable'] ?? 0, 2, '.', '') }}</strong></td>
                <td class="num">{{ number_format($pay['net_cash_igst'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($pay['net_cash_cgst'] ?? 0, 2, '.', '') }}</td>
                <td class="num">{{ number_format($pay['net_cash_sgst'] ?? 0, 2, '.', '') }}</td>
                <td colspan="2" style="text-align: center; color: #047857;"><strong>CALCULATED</strong></td>
            </tr>
        @endif
    </table>

</body>
</html>
