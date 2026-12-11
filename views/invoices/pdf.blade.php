<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $invoice->document_type_label }} - {{ $invoice->document_number }}</title>
    <style>
        /* ===== DomPDF A4 Portrait - Single Page Tax Invoice ===== */
        @page { size: A4 portrait; margin: 6mm 7mm 6mm 7mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.25;
            color: #1e293b;
            background: #ffffff;
        }

        /* Layout Utilities */
        .clearfix::after { content: ""; display: table; clear: both; }
        .fl { float: left; }
        .fr { float: right; }
        .w50 { width: 49.5%; }
        .w33 { width: 32.8%; }
        .w100 { width: 100%; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .mono { font-family: 'DejaVu Sans Mono', 'Courier New', monospace; }
        .uppercase { text-transform: uppercase; }
        .fs-7 { font-size: 7pt; }
        .fs-8 { font-size: 8pt; }
        .fs-9 { font-size: 9pt; }
        .fs-10 { font-size: 10pt; }
        .fs-11 { font-size: 11pt; }
        .fs-12 { font-size: 12pt; }
        .fs-14 { font-size: 14pt; }
        .mt-2 { margin-top: 2px; }
        .mt-4 { margin-top: 4px; }
        .mt-6 { margin-top: 6px; }
        .mt-8 { margin-top: 8px; }
        .mb-2 { margin-bottom: 2px; }
        .mb-4 { margin-bottom: 4px; }
        .pt-3 { padding-top: 3px; }
        .pb-2 { padding-bottom: 2px; }
        .color-muted { color: #64748b; }
        .color-dark { color: #0f172a; }
        .color-primary { color: {{ $primaryColor ?? '#1e3a8a' }}; }

        /* Outer Border */
        .invoice-sheet {
            border: 1.5px solid #475569;
            padding: 5mm;
        }

        /* Header */
        .header-band {
            border-bottom: 2px solid {{ $primaryColor ?? '#1e3a8a' }};
            padding-bottom: 5px;
            margin-bottom: 6px;
        }
        .header-band .company-name {
            font-size: 14pt;
            font-weight: 900;
            color: {{ $primaryColor ?? '#1e3a8a' }};
            letter-spacing: 0.5px;
        }
        .header-band .doc-badge {
            display: inline-block;
            background: {{ $primaryColor ?? '#1e3a8a' }};
            color: #ffffff;
            font-size: 10pt;
            font-weight: 900;
            padding: 3px 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Info boxes */
        .info-box {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            margin-bottom: 5px;
            background: #f8fafc;
        }
        .info-box .label {
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.5px;
        }
        .info-box .value {
            font-size: 9pt;
            font-weight: 600;
            color: #1e293b;
        }

        /* Item Table */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 5px;
        }
        .item-table th {
            background: {{ $primaryColor ?? '#1e3a8a' }};
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            padding: 3.5px 4px;
            text-align: center;
            border: 1px solid {{ $primaryColor ?? '#1e3a8a' }};
        }
        .item-table td {
            font-size: 8.5pt;
            padding: 2.5px 4px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .item-table tr:nth-child(even) td {
            background: #f8fafc;
        }

        /* HSN Summary Table */
        .hsn-table {
            width: 100%;
            border-collapse: collapse;
        }
        .hsn-table th {
            background: #f1f5f9;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            padding: 2px 4px;
            border: 1px solid #e2e8f0;
            text-align: center;
            color: #475569;
        }
        .hsn-table td {
            font-size: 7.5pt;
            padding: 2px 4px;
            border: 1px solid #e2e8f0;
            text-align: right;
        }

        /* Totals */
        .totals-row {
            border-bottom: 1px solid #e2e8f0;
            padding: 2px 0;
        }
        .totals-row.grand {
            background: {{ $primaryColor ?? '#1e3a8a' }};
            color: #ffffff;
            padding: 4px 6px;
            font-weight: 900;
            font-size: 10pt;
        }

        /* Footer sections */
        .bank-box {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            background: #f8fafc;
        }
        .sig-box {
            text-align: right;
            padding-top: 3px;
        }
        .sig-line {
            border-top: 1px dashed #94a3b8;
            margin-top: 25px;
            padding-top: 2px;
        }
    </style>
</head>
<body>
@php
    $invoiceSettings = $business->resolved_invoice_settings ?? [];
    $bankDetails = [
        'account_name'   => $business->bank_account_name ?: $business->business_name,
        'account_number' => $business->bank_account_number ?: 'N/A',
        'ifsc_code'      => $business->bank_ifsc_code ?: 'N/A',
        'branch'         => $business->bank_branch ?: 'N/A',
        'bank_name'      => $business->bank_name ?: 'Bank',
    ];
    $hsnGroups = $invoice->items->groupBy('hsn_sac_code');
    $copyLabel = $invoiceSettings['copy_label'] ?? 'ORIGINAL FOR RECIPIENT';

    // Amount in words helper
    function numberToIndianWords($number) {
        $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
        $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
        if ($number < 0) return 'Minus ' . numberToIndianWords(-$number);
        $integer = (int) floor($number);
        $decimal = round(($number - $integer) * 100);
        $words = '';
        if ($integer === 0) {
            $words = 'Zero';
        } else {
            $crore = (int) floor($integer / 10000000);
            $integer %= 10000000;
            $lakh = (int) floor($integer / 100000);
            $integer %= 100000;
            $thousand = (int) floor($integer / 1000);
            $integer %= 1000;
            $hundred = (int) floor($integer / 100);
            $remainder = $integer % 100;
            if ($crore > 0) $words .= numberToIndianWords($crore) . ' Crore ';
            if ($lakh > 0) $words .= numberToIndianWords($lakh) . ' Lakh ';
            if ($thousand > 0) $words .= numberToIndianWords($thousand) . ' Thousand ';
            if ($hundred > 0) $words .= $ones[$hundred] . ' Hundred ';
            if ($remainder > 0) {
                if (strlen(trim($words)) > 0) $words .= 'and ';
                if ($remainder < 20) { $words .= $ones[$remainder]; }
                else { $words .= $tens[(int)floor($remainder/10)] . ' ' . $ones[$remainder%10]; }
            }
        }
        $result = 'Indian Rupees ' . trim($words);
        if ($decimal > 0) {
            $result .= ' and ';
            if ($decimal < 20) { $result .= $ones[$decimal]; }
            else { $result .= $tens[(int)floor($decimal/10)] . ' ' . $ones[$decimal%10]; }
            $result .= ' Paise';
        }
        return $result . ' Only';
    }
@endphp

<div class="invoice-sheet">

    {{-- ===== HEADER: Company + Document Title ===== --}}
    <div class="header-band clearfix">
        <div class="fl w50">
            <div class="company-name">{{ $business->business_name }}</div>
            <div class="fs-8 color-muted mt-2">
                {{ $business->address_line1 }}{{ $business->address_line2 ? ', '.$business->address_line2 : '' }}<br>
                {{ $business->city }}, {{ $business->state_name }} - {{ $business->pincode }}<br>
                Phone: {{ $business->phone }} {{ $business->email ? '| Email: '.$business->email : '' }}
            </div>
        </div>
        <div class="fr text-right">
            <div class="doc-badge">{{ $invoice->document_type_label }}</div>
            <div class="fs-8 color-muted mt-4 uppercase bold">{{ $copyLabel }}</div>
        </div>
    </div>

    {{-- ===== GSTIN / PAN / CIN Bar ===== --}}
    <div class="clearfix mb-4" style="border-bottom: 1px solid #e2e8f0; padding-bottom: 3px;">
        <span class="fs-8 bold">GSTIN: <span class="mono color-primary">{{ $business->gstin ?: 'N/A' }}</span></span>
        @if($business->pan_number)
            <span class="fs-8 bold" style="margin-left: 15px;">PAN: <span class="mono">{{ $business->pan_number }}</span></span>
        @endif
        @if($business->cin_number)
            <span class="fs-8 bold" style="margin-left: 15px;">CIN: <span class="mono">{{ $business->cin_number }}</span></span>
        @endif
        @if($business->fssai_number)
            <span class="fs-8 bold" style="margin-left: 15px;">FSSAI: <span class="mono">{{ $business->fssai_number }}</span></span>
        @endif
    </div>

    {{-- ===== Document Info + Buyer/Consignee (50/50) ===== --}}
    <div class="clearfix mb-4">
        {{-- Left: Invoice Meta --}}
        <div class="fl w50" style="padding-right: 4px;">
            <div class="info-box">
                <table style="width:100%; border:0;">
                    <tr>
                        <td class="fs-8" style="width:50%; border:0;">
                            <span class="label">Invoice No.</span><br>
                            <span class="value mono bold">{{ $invoice->document_number }}</span>
                        </td>
                        <td class="fs-8" style="width:50%; border:0;">
                            <span class="label">Date</span><br>
                            <span class="value">{{ $invoice->document_date->format('d-M-Y') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="fs-8" style="border:0;">
                            <span class="label">Place of Supply</span><br>
                            <span class="value">{{ $invoice->place_of_supply_state_code }}-{{ $invoice->place_of_supply_name }}</span>
                        </td>
                        <td class="fs-8" style="border:0;">
                            <span class="label">Supply Type</span><br>
                            <span class="value">{{ $invoice->is_inter_state ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' }}</span>
                        </td>
                    </tr>
                    @if($invoice->po_number || $invoice->eway_bill_number)
                    <tr>
                        @if($invoice->po_number)
                        <td class="fs-8" style="border:0;">
                            <span class="label">P.O. Number</span><br>
                            <span class="value mono">{{ $invoice->po_number }}</span>
                        </td>
                        @endif
                        @if($invoice->eway_bill_number)
                        <td class="fs-8" style="border:0;">
                            <span class="label">E-Way Bill No.</span><br>
                            <span class="value mono">{{ $invoice->eway_bill_number }}</span>
                        </td>
                        @endif
                    </tr>
                    @endif
                    @if($invoice->transport_details)
                    <tr>
                        <td colspan="2" class="fs-8" style="border:0;">
                            <span class="label">Transport</span><br>
                            <span class="value">{{ $invoice->transport_details }}</span>
                        </td>
                    </tr>
                    @endif
                    @if($invoice->reverse_charge)
                    <tr>
                        <td colspan="2" class="fs-8" style="border:0;">
                            <span class="label bold" style="color:#dc2626;">Reverse Charge: YES (As per Section 9(3)/9(4) CGST Act)</span>
                        </td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>

        {{-- Right: Buyer / Consignee --}}
        <div class="fr w50" style="padding-left: 4px;">
            <div class="info-box">
                <div class="label mb-2">
                    {{ in_array($invoice->document_type, ['purchase_bill','purchase_order']) ? 'Vendor / Supplier Details' : 'Buyer / Bill To' }}
                </div>
                <div class="value fs-9 bold color-dark">{{ $invoice->party?->name }}</div>
                @if($invoice->party?->company_name)
                    <div class="fs-8">{{ $invoice->party->company_name }}</div>
                @endif
                <div class="fs-8 color-muted mt-2">{{ $invoice->billing_address }}</div>
                @if($invoice->party?->gstin)
                    <div class="fs-8 mt-2"><span class="bold">GSTIN:</span> <span class="mono">{{ $invoice->party->gstin }}</span></div>
                @endif
                @if($invoice->party?->pan_number)
                    <div class="fs-8"><span class="bold">PAN:</span> <span class="mono">{{ $invoice->party->pan_number }}</span></div>
                @endif
                <div class="fs-8"><span class="bold">State:</span> {{ $invoice->party?->billing_state_code }}-{{ $invoice->party?->billing_state_name }}</div>
            </div>

            @if($invoice->shipping_address && $invoice->shipping_address !== $invoice->billing_address)
            <div class="info-box mt-2">
                <div class="label mb-2">Ship To / Consignee</div>
                <div class="fs-8 color-muted">{{ $invoice->shipping_address }}</div>
            </div>
            @endif
        </div>
    </div>

    {{-- ===== LINE ITEMS TABLE ===== --}}
    <table class="item-table">
        <thead>
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:{{ $invoice->is_inter_state ? '27%' : '24%' }}; text-align:left;">Item Description</th>
                <th style="width:9%;">HSN/SAC</th>
                <th style="width:7%;">Qty</th>
                <th style="width:5%;">Unit</th>
                <th style="width:9%;">Rate (₹)</th>
                <th style="width:6%;">Disc%</th>
                <th style="width:10%;">Taxable (₹)</th>
                @if($invoice->is_inter_state)
                    <th style="width:6%;">IGST%</th>
                    <th style="width:9%;">IGST (₹)</th>
                @else
                    <th style="width:5%;">CGST%</th>
                    <th style="width:7%;">CGST (₹)</th>
                    <th style="width:5%;">SGST%</th>
                    <th style="width:7%;">SGST (₹)</th>
                @endif
                <th style="width:10%;">Total (₹)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $idx => $item)
            <tr>
                <td class="text-center fs-8">{{ $idx + 1 }}</td>
                <td class="text-left">
                    <span class="bold fs-8">{{ $item->item_name }}</span>
                    @if($item->description)
                        <br><span class="fs-7 color-muted">{{ Str::limit($item->description, 60) }}</span>
                    @endif
                </td>
                <td class="text-center mono fs-8">{{ $item->hsn_sac_code }}</td>
                <td class="text-center mono fs-8">{{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }}</td>
                <td class="text-center fs-8">{{ $item->unit_short_name }}</td>
                <td class="text-right mono fs-8">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-center mono fs-8">{{ $item->discount_percent > 0 ? number_format($item->discount_percent, 1).'%' : '-' }}</td>
                <td class="text-right mono fs-8 bold">{{ number_format($item->taxable_value, 2) }}</td>
                @if($invoice->is_inter_state)
                    <td class="text-center mono fs-8">{{ number_format($item->igst_rate, 1) }}%</td>
                    <td class="text-right mono fs-8">{{ number_format($item->igst_amount, 2) }}</td>
                @else
                    <td class="text-center mono fs-7">{{ number_format($item->cgst_rate, 1) }}%</td>
                    <td class="text-right mono fs-8">{{ number_format($item->cgst_amount, 2) }}</td>
                    <td class="text-center mono fs-7">{{ number_format($item->sgst_rate, 1) }}%</td>
                    <td class="text-right mono fs-8">{{ number_format($item->sgst_amount, 2) }}</td>
                @endif
                <td class="text-right mono fs-8 bold">{{ number_format($item->line_total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ===== HSN SUMMARY TABLE + AMOUNT IN WORDS + TOTALS ===== --}}
    <div class="clearfix mt-4">

        {{-- Left: HSN Summary + Amount in Words + Bank Details --}}
        <div class="fl" style="width: 58%; padding-right: 6px;">

            {{-- HSN/SAC Summary --}}
            <table class="hsn-table">
                <thead>
                    <tr>
                        <th style="text-align:left;">HSN/SAC</th>
                        <th>Taxable Value</th>
                        @if($invoice->is_inter_state)
                            <th>IGST</th>
                        @else
                            <th>CGST</th>
                            <th>SGST</th>
                        @endif
                        <th>Total Tax</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($hsnGroups as $hsn => $items)
                    @php
                        $taxable = $items->sum('taxable_value');
                        $cgst = $items->sum('cgst_amount');
                        $sgst = $items->sum('sgst_amount');
                        $igst = $items->sum('igst_amount');
                    @endphp
                    <tr>
                        <td class="text-left mono bold">{{ $hsn }}</td>
                        <td class="mono">{{ number_format($taxable, 2) }}</td>
                        @if($invoice->is_inter_state)
                            <td class="mono">{{ number_format($igst, 2) }}</td>
                        @else
                            <td class="mono">{{ number_format($cgst, 2) }}</td>
                            <td class="mono">{{ number_format($sgst, 2) }}</td>
                        @endif
                        <td class="mono bold">{{ number_format($invoice->is_inter_state ? $igst : $cgst + $sgst, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Amount in Words --}}
            <div style="border: 1px solid #cbd5e1; padding: 3px 5px; margin-top: 4px; background: #fffbeb;">
                <span class="fs-7 bold uppercase color-muted">Total Amount in Words:</span><br>
                <span class="fs-8 bold color-dark">{{ numberToIndianWords((float) $invoice->grand_total) }}</span>
            </div>

            {{-- Bank Details --}}
            @if(!in_array($invoice->document_type, ['quotation']))
            <div class="bank-box mt-4">
                <div class="fs-7 bold uppercase color-muted mb-2">Bank Details for NEFT / RTGS / IMPS Payment</div>
                <table style="width:100%; border:0;">
                    <tr>
                        <td class="fs-8" style="border:0; width:50%;"><span class="color-muted">Bank:</span> <span class="bold">{{ $bankDetails['bank_name'] }}</span></td>
                        <td class="fs-8" style="border:0;"><span class="color-muted">Branch:</span> <span class="bold">{{ $bankDetails['branch'] }}</span></td>
                    </tr>
                    <tr>
                        <td class="fs-8" style="border:0;"><span class="color-muted">A/c No:</span> <span class="mono bold">{{ $bankDetails['account_number'] }}</span></td>
                        <td class="fs-8" style="border:0;"><span class="color-muted">IFSC:</span> <span class="mono bold">{{ $bankDetails['ifsc_code'] }}</span></td>
                    </tr>
                    <tr>
                        <td colspan="2" class="fs-8" style="border:0;"><span class="color-muted">A/c Name:</span> <span class="bold">{{ $bankDetails['account_name'] }}</span></td>
                    </tr>
                </table>
            </div>
            @endif

            {{-- Terms & Conditions --}}
            <div class="mt-4">
                <div class="fs-7 bold uppercase color-muted">Terms & Conditions:</div>
                <div class="fs-7 color-muted" style="line-height: 1.3;">{{ $invoice->terms_and_conditions ?: ($business->terms_and_conditions ?: '1. Goods once sold will not be taken back. 2. Interest @ 18% p.a. will be charged if payment is delayed beyond due date.') }}</div>
            </div>
        </div>

        {{-- Right: Financial Totals + Signature --}}
        <div class="fr" style="width: 40%; padding-left: 6px;">

            <table style="width:100%; border-collapse:collapse;">
                <tr class="totals-row">
                    <td class="fs-9" style="padding:3px 4px; border-bottom:1px solid #e2e8f0;">Subtotal:</td>
                    <td class="fs-9 mono text-right bold" style="padding:3px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->subtotal_amount, 2) }}</td>
                </tr>
                @if($invoice->discount_amount > 0)
                <tr class="totals-row">
                    <td class="fs-8 color-muted" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">Discount:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">-₹{{ number_format($invoice->discount_amount, 2) }}</td>
                </tr>
                @endif
                <tr class="totals-row">
                    <td class="fs-9 bold" style="padding:3px 4px; border-bottom:1px solid #e2e8f0;">Taxable Value:</td>
                    <td class="fs-9 mono text-right bold" style="padding:3px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->taxable_amount, 2) }}</td>
                </tr>
                @if($invoice->is_inter_state)
                <tr class="totals-row">
                    <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">IGST:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->igst_amount, 2) }}</td>
                </tr>
                @else
                <tr class="totals-row">
                    <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">CGST:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->cgst_amount, 2) }}</td>
                </tr>
                <tr class="totals-row">
                    <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">SGST:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->sgst_amount, 2) }}</td>
                </tr>
                @endif
                @if($invoice->cess_amount > 0)
                <tr class="totals-row">
                    <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">Cess:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->cess_amount, 2) }}</td>
                </tr>
                @endif
                @if($invoice->shipping_charges > 0)
                <tr class="totals-row">
                    <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">Shipping & Freight:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">₹{{ number_format($invoice->shipping_charges, 2) }}</td>
                </tr>
                @endif
                @if($invoice->round_off != 0)
                <tr class="totals-row">
                    <td class="fs-7 color-muted" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">Round Off:</td>
                    <td class="fs-7 mono text-right color-muted" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">{{ $invoice->round_off > 0 ? '+' : '' }}₹{{ number_format($invoice->round_off, 2) }}</td>
                </tr>
                @endif
            </table>

            {{-- Grand Total --}}
            <div class="totals-row grand" style="margin-top: 2px;">
                <table style="width:100%; border:0;">
                    <tr>
                        <td style="border:0; color:#fff; font-weight:900; font-size:10pt;">GRAND TOTAL:</td>
                        <td class="text-right mono" style="border:0; color:#fff; font-weight:900; font-size:11pt;">₹{{ number_format($invoice->grand_total, 2) }}</td>
                    </tr>
                </table>
            </div>

            @if(!in_array($invoice->document_type, ['quotation', 'purchase_order']))
            <table style="width:100%; border-collapse:collapse; margin-top:3px;">
                <tr>
                    <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0; color:#059669;">Paid:</td>
                    <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0; color:#059669;">₹{{ number_format($invoice->paid_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="fs-9 bold" style="padding:3px 4px; color:#dc2626;">Balance Due:</td>
                    <td class="fs-9 mono text-right bold" style="padding:3px 4px; color:#dc2626;">₹{{ number_format($invoice->balance_due, 2) }}</td>
                </tr>
            </table>
            @endif

            {{-- Authorized Signatory --}}
            <div class="sig-box" style="margin-top: 10px;">
                <div class="fs-8 bold color-dark">{{ $invoiceSettings['authorized_signatory_label'] ?? ('For ' . $business->business_name) }}</div>
                <div class="sig-line">
                    <span class="fs-7 uppercase color-muted bold">Authorized Signatory</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Notes ===== --}}
    @if($invoice->notes)
    <div style="border-top: 1px solid #e2e8f0; margin-top: 4px; padding-top: 3px;">
        <span class="fs-7 bold uppercase color-muted">Notes:</span>
        <span class="fs-7 color-muted">{{ $invoice->notes }}</span>
    </div>
    @endif

    {{-- ===== Footer: Computer Generated ===== --}}
    <div class="text-center mt-4" style="border-top: 1px solid #e2e8f0; padding-top: 3px;">
        <span class="fs-7 color-muted">This is a computer-generated document. No signature is required.</span>
        <br>
        <span class="fs-7 bold color-primary">Powered by TaxKrit GST ERP &bull; Developed by Mondique Solutions (OPC) Private Limited &bull; SIMPLIFY TAX. EMPOWER TOMORROW.</span>
    </div>
</div>
</body>
</html>
