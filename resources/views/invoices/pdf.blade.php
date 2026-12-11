<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $invoice->document_type_label }} - {{ $invoice->document_number }}</title>
@php
    $invoiceSettings = $business->resolved_invoice_settings ?? [];
    $themeKey = $invoiceSettings['theme'] ?? 'theme_1_gst_corporate';
    $primaryColor = $invoiceSettings['primary_color'] ?? '#1e3a8a';
    $accentColor  = $invoiceSettings['accent_color'] ?? '#0f172a';

    $isThermal = ($themeKey === 'thermal_pos_80mm');
    $isEway = in_array($themeKey, ['eway_bill_standard', 'eway_bill_detailed'], true);
    $isTally = ($themeKey === 'classic_tally_gst');
    $isExport = ($themeKey === 'export_international');
    $isMinimal = ($themeKey === 'corporate_minimal');
    $isDark = ($themeKey === 'bold_contrast_dark');
    $isGradient = ($themeKey === 'modern_gradient');
    $isCompact = ($themeKey === 'compact_retail_tax');
    $currCode = strtoupper((string) ($invoice->currency_code ?: 'INR'));
    $currSym = $invoice->currency_symbol;
    $exchRate = (float) ($invoice->exchange_rate ?: 1.0);
    $isForeignCurr = ($currCode !== 'INR');

    $selectedBank = $invoice->bankAccount ?? ($business->bankAccounts ? $business->bankAccounts()->where('is_default', true)->first() ?? $business->bankAccounts()->first() : null);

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
    $sellerEmail = $branch?->email ?: $business->email;
    $extraEmailsRaw = (string) ($invoiceSettings['additional_emails'] ?? '');
    $allSellerEmails = collect(array_merge(
        [$sellerEmail, $business->email],
        preg_split('/[\s,;]+/', $extraEmailsRaw, -1, PREG_SPLIT_NO_EMPTY) ?: []
    ))->map(fn($e) => trim((string) $e))->filter()->unique()->values()->all();
    $sellerEmailsText = implode(', ', $allSellerEmails);

    $bankDetails = [
        'account_name'   => $selectedBank?->account_name ?: ($business->bank_account_name ?: $business->business_name),
        'account_number' => $selectedBank?->account_number ?: ($business->bank_account_number ?: 'N/A'),
        'ifsc_code'      => $selectedBank?->ifsc_code ?: ($business->bank_ifsc_code ?: 'N/A'),
        'branch'         => $selectedBank?->branch ?: ($business->bank_branch ?: 'N/A'),
        'bank_name'      => $selectedBank?->bank_name ?: ($business->bank_name ?: 'Bank'),
        'upi_id'         => $selectedBank?->upi_id ?: ($business->upi_id ?? ''),
    ];
    $upiVpa = $bankDetails['upi_id'];
    $hsnGroups = $invoice->items->groupBy('hsn_sac_code');

    $resolvePdfImage = function (?string $relPath, ?string $fallbackPublicPath = null): string {
        $candidates = [];
        if (!empty($relPath)) {
            $candidates[] = public_path('storage/' . ltrim($relPath, '/'));
            $candidates[] = storage_path('app/public/' . ltrim($relPath, '/'));
        }
        if ($fallbackPublicPath) {
            $candidates[] = $fallbackPublicPath;
        }
        foreach ($candidates as $cand) {
            if ($cand && file_exists($cand) && is_file($cand)) {
                $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg' => 'image/svg+xml',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    default => 'image/jpeg',
                };
                $raw = @file_get_contents($cand);
                if ($raw !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }
        return '';
    };

    $pdfLogoSrc = ($invoiceSettings['show_logo'] ?? true)
        ? $resolvePdfImage($business->logo_path ?? null, public_path('images/taxkrit-logo.png'))
        : '';

    $pdfSignSrc = ($invoiceSettings['show_signature'] ?? true)
        ? $resolvePdfImage($business->signature_path ?? null, null)
        : '';
    $copyLabel = $invoiceSettings['copy_label'] ?? 'ORIGINAL FOR RECIPIENT';

    if (!function_exists('indianNumberWordsRecursive')) {
        function indianNumberWordsRecursive(int $number): string {
            $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
            $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
            if ($number === 0) return '';
            $words = '';
            $crore = (int) floor($number / 10000000);
            $number %= 10000000;
            $lakh = (int) floor($number / 100000);
            $number %= 100000;
            $thousand = (int) floor($number / 1000);
            $number %= 1000;
            $hundred = (int) floor($number / 100);
            $remainder = $number % 100;
            if ($crore > 0) $words .= indianNumberWordsRecursive($crore) . ' Crore ';
            if ($lakh > 0) $words .= indianNumberWordsRecursive($lakh) . ' Lakh ';
            if ($thousand > 0) $words .= indianNumberWordsRecursive($thousand) . ' Thousand ';
            if ($hundred > 0) $words .= $ones[$hundred] . ' Hundred ';
            if ($remainder > 0) {
                if (strlen(trim($words)) > 0) $words .= 'and ';
                if ($remainder < 20) { $words .= $ones[$remainder]; }
                else { $words .= $tens[(int)floor($remainder/10)] . ' ' . $ones[$remainder%10]; }
            }
            return trim($words);
        }
    }

    if (!function_exists('numberToIndianWords')) {
        function numberToIndianWords($number) {
            if ($number < 0) return 'Minus ' . numberToIndianWords(-$number);
            $integer = (int) floor($number);
            $decimal = round(($number - $integer) * 100);
            $words = $integer === 0 ? 'Zero' : indianNumberWordsRecursive($integer);
            $result = 'Indian Rupees ' . trim($words);
            if ($decimal > 0) {
                $result .= ' and ' . indianNumberWordsRecursive((int) $decimal) . ' Paise';
            }
            return $result . ' Only';
        }
    }
@endphp

    <style>
        @if($isThermal)
            @page { size: 80mm 297mm; margin: 2mm 3mm; }
            body { font-family: 'DejaVu Sans Mono', 'Courier New', monospace; font-size: 7.5pt; color: #000; background: #fff; line-height: 1.2; }
            .invoice-sheet { padding: 0; border: none; }
            .thermal-header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 5px; margin-bottom: 5px; }
            .dashed-line { border-bottom: 1px dashed #000; margin: 4px 0; }
            table.t-table { width: 100%; border-collapse: collapse; }
            table.t-table th, table.t-table td { font-size: 7pt; padding: 2px 1px; }
        @else
            @page { size: A4 portrait; margin: 6mm; }
            * { margin: 0; padding: 0; }
            body {
                font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
                font-size: 8.2pt;
                line-height: 1.25;
                color: #1e293b;
                background: #ffffff;
            }
            .invoice-sheet {
                @if($isTally)
                    border: 2px solid #000;
                    padding: 3.5mm;
                @elseif($isMinimal)
                    border: 1px solid #cbd5e1;
                    padding: 4mm;
                @elseif($isDark)
                    border: 1.5px solid #0f172a;
                    padding: 4mm;
                @else
                    border: 1.5px solid #475569;
                    padding: 4mm;
                @endif
                page-break-inside: avoid;
                break-inside: avoid;
            }
        @endif

        /* Shared Utility Classes */
        .clearfix::after { content: ""; display: table; clear: both; }
        .fl { float: left; }
        .fr { float: right; }
        .w50 { width: 48.8%; }
        .w33 { width: 32.2%; }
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
        .color-muted { color: #64748b; }
        .color-dark { color: #0f172a; }
        .color-primary { color: {{ $primaryColor }}; }

        /* Tables & Boxes */
        .header-band {
            border-bottom: 2px solid {{ $primaryColor }};
            padding-bottom: 5px;
            margin-bottom: 6px;
        }
        .header-band .company-name {
            font-size: 12pt;
            font-weight: 900;
            color: {{ $primaryColor }};
            letter-spacing: 0.3px;
            white-space: nowrap;
            line-height: 1.15;
        }
        .header-band .doc-badge {
            display: inline-block;
            background: {{ $primaryColor }};
            color: #ffffff;
            font-size: 9.5pt;
            font-weight: 900;
            padding: 3px 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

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
        }
        .info-box .value {
            font-size: 8.5pt;
            font-weight: 600;
            color: #1e293b;
        }

        /* Item Table */
        .item-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 5px;
            margin-bottom: 5px;
        }
        .item-table th {
            background: {{ $isMinimal ? '#f1f5f9' : ($isDark ? '#0f172a' : $primaryColor) }};
            color: {{ $isMinimal ? '#0f172a' : '#ffffff' }};
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            padding: 3px 2.5px;
            text-align: center;
            word-wrap: break-word;
            border: 1px solid {{ $isMinimal ? '#cbd5e1' : ($isDark ? '#0f172a' : $primaryColor) }};
        }
        .item-table td {
            font-size: 7.4pt;
            padding: 2.5px 2.5px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .item-table tr:nth-child(even) td {
            background: #f8fafc;
        }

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

        .totals-row.grand {
            background: {{ $isDark ? '#0f172a' : $primaryColor }};
            color: #ffffff;
            padding: 4px 6px;
            font-weight: 900;
            font-size: 10pt;
        }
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

        /* E-Way Bill Specific Styling */
        .eway-banner {
            border: 2px solid #0f172a;
            padding: 4px 8px;
            text-align: center;
            background: #f1f5f9;
            margin-bottom: 6px;
        }
        .eway-section-title {
            background: #0f172a;
            color: #ffffff;
            font-size: 8pt;
            font-weight: 900;
            padding: 2px 6px;
            text-transform: uppercase;
            margin-top: 6px;
            margin-bottom: 4px;
        }
        .eway-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .eway-grid td {
            border: 1px solid #94a3b8;
            padding: 3px 5px;
            font-size: 8pt;
        }
    </style>
</head>
<body>

@if($isThermal)
    {{-- ========================================================================= --}}
    {{-- THEME 4: THERMAL POS 80MM RECEIPT LAYOUT                                 --}}
    {{-- ========================================================================= --}}
    <div class="invoice-sheet">
        <div class="thermal-header">
            <div class="bold fs-11 uppercase">{{ $sellerName }}</div>
            @if($branchSubtitle) <div class="fs-8 bold">({{ $branchSubtitle }})</div> @endif
            <div class="fs-7">{{ $sellerAddress }}, {{ $sellerCity }}</div>
            <div class="fs-7">GSTIN: <span class="bold">{{ $sellerGstin ?: 'N/A' }}</span></div>
            <div class="fs-7">Phone: {{ $sellerPhone }}</div>
            <div class="dashed-line"></div>
            <div class="bold fs-9 uppercase">{{ $invoice->document_type_label }}</div>
            <div class="fs-7">No: <span class="bold">{{ $invoice->document_number }}</span> | {{ $invoice->document_date->format('d/m/Y') }}</div>
            @if($invoice->party)
                <div class="fs-7 text-left mt-2">Customer: <span class="bold">{{ $invoice->party->name }}</span></div>
                @if($invoice->party->phone) <div class="fs-7 text-left">Mobile: {{ $invoice->party->phone }}</div> @endif
            @endif
        </div>

        <table class="t-table">
            <thead>
                <tr style="border-bottom: 1px dashed #000;">
                    <th class="text-left" style="width:45%;">Item</th>
                    <th class="text-center" style="width:15%;">Qty</th>
                    <th class="text-right" style="width:20%;">Rate</th>
                    <th class="text-right" style="width:20%;">Amt</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                <tr>
                    <td class="text-left bold">{{ Str::limit($item->item_name, 18) }}</td>
                    <td class="text-center">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right bold">{{ number_format($item->line_total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="dashed-line"></div>
        <table class="t-table">
            <tr>
                <td class="text-left">Taxable Value:</td>
                <td class="text-right mono">₹{{ number_format($invoice->taxable_amount, 2) }}</td>
            </tr>
            @if($invoice->is_inter_state)
            <tr>
                <td class="text-left">IGST:</td>
                <td class="text-right mono">₹{{ number_format($invoice->igst_amount, 2) }}</td>
            </tr>
            @else
            <tr>
                <td class="text-left">CGST + SGST:</td>
                <td class="text-right mono">₹{{ number_format($invoice->cgst_amount + $invoice->sgst_amount, 2) }}</td>
            </tr>
            @endif
            @if($invoice->round_off != 0)
            <tr>
                <td class="text-left">Round Off:</td>
                <td class="text-right mono">{{ $invoice->round_off > 0 ? '+' : '' }}₹{{ number_format($invoice->round_off, 2) }}</td>
            </tr>
            @endif
            <tr style="border-top: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; font-size: 8.5pt;">
                <td class="text-left">NET TOTAL:</td>
                <td class="text-right mono">{{ $currSym }}{{ number_format($invoice->grand_total, 2) }}</td>
            </tr>
            @if($isForeignCurr)
            <tr>
                <td class="text-left fs-7">INR Equiv. (1 {{ $currCode }} = ₹{{ number_format($exchRate, 2) }}):</td>
                <td class="text-right mono fs-7">₹{{ number_format($invoice->inr_equivalent_total, 2) }}</td>
            </tr>
            @endif
            @if($invoice->balance_due > 0)
            <tr>
                <td class="text-left bold" style="color:#b91c1c;">Balance Due:</td>
                <td class="text-right mono bold">{{ $currSym }}{{ number_format($invoice->balance_due, 2) }}</td>
            </tr>
            @endif
            @php
                $thermalSuccessPayments = ($invoice->payments ?? collect())->filter(fn($p) => $p->status === 'Success' && (!empty($p->gateway_transaction_id) || !empty($p->gateway_order_id)));
            @endphp
            @if($thermalSuccessPayments->isNotEmpty())
                @foreach($thermalSuccessPayments as $tp)
                <tr>
                    <td class="text-left fs-7">Txn ID ({{ strtoupper(str_replace('_', ' ', $tp->payment_mode)) }}):</td>
                    <td class="text-right mono fs-7">{{ $tp->gateway_transaction_id ?: $tp->gateway_order_id }}</td>
                </tr>
                @endforeach
            @endif
        </table>

        @if(!empty($upiVpa))
        <div class="text-center mt-4">
            @php
                $upiAmt = number_format($invoice->balance_due > 0 ? $invoice->balance_due : $invoice->grand_total, 2, '.', '');
                $cleanPa = preg_replace('/\s+/', '', trim($upiVpa));
                $cleanPn = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 ]/', '', $bankDetails['account_name'] ?: $business->business_name))) ?: 'Merchant';
                $cleanTn = preg_replace('/[^A-Za-z0-9\-]/', '', $invoice->document_number);
                $upiUri = 'upi://pay?pa=' . $cleanPa . '&pn=' . rawurlencode($cleanPn) . ($upiAmt > 0 ? '&am=' . $upiAmt : '') . '&cu=INR&tn=' . rawurlencode($cleanTn);
                $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&margin=4&data=' . rawurlencode($upiUri);
            @endphp
            <img src="{{ $qrUrl }}" style="width:82px; height:82px; border:1px solid #000; padding:3px; background:#fff;" alt="UPI QR">
            <div class="fs-7 bold mt-2">Scan & Pay via UPI</div>
        </div>
        @endif

        <div class="text-center fs-7 mt-4" style="border-top: 1px dashed #000; padding-top: 4px;">
            Thank you for your visit!<br>
            TaxKrit GST ERP &bull; 80mm POS Slip
        </div>
    </div>

@elseif($isEway)
    {{-- ========================================================================= --}}
    {{-- THEME 1 & 2: OFFICIAL GOVERNMENT OF INDIA NIC E-WAY BILL LAYOUT          --}}
    {{-- ========================================================================= --}}
    <div class="invoice-sheet" style="border: 2px solid #0f172a; padding: 4mm;">
        <div class="eway-banner clearfix">
            <div class="fl" style="width:15%;">
                <div style="font-size: 22pt; font-weight: 900; color:#0f172a;">GOI</div>
                <div class="fs-7 bold">Govt. of India</div>
            </div>
            <div class="fl text-center" style="width:70%;">
                <div class="bold fs-12 uppercase" style="letter-spacing:1px;">e-Way Bill System</div>
                <div class="fs-9 bold uppercase color-primary">{{ $themeKey === 'eway_bill_detailed' ? 'Tax Invoice with E-Way Bill Consignment' : 'e-Way Bill' }}</div>
            </div>
            <div class="fr text-right" style="width:15%;">
                <div class="fs-7 bold uppercase">{{ $copyLabel }}</div>
            </div>
        </div>

        {{-- E-Way Bill Summary Table --}}
        <table class="eway-grid mb-4">
            <tr>
                <td style="width:25%; font-weight:bold; background:#f8fafc;">e-Way Bill No:</td>
                <td style="width:25%;" class="mono bold color-primary">{{ $invoice->eway_bill_number ?: ('EWB' . date('Ymd') . $invoice->id) }}</td>
                <td style="width:25%; font-weight:bold; background:#f8fafc;">Generated Date:</td>
                <td style="width:25%;">{{ $invoice->document_date->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td style="font-weight:bold; background:#f8fafc;">Generated By:</td>
                <td>{{ $business->gstin ?: $business->business_name }}</td>
                <td style="font-weight:bold; background:#f8fafc;">Valid Until:</td>
                <td class="bold color-dark">{{ $invoice->due_date ? $invoice->due_date->format('d/m/Y 23:59') : now()->addDays(3)->format('d/m/Y 23:59') }}</td>
            </tr>
            <tr>
                <td style="font-weight:bold; background:#f8fafc;">Mode of Transport:</td>
                <td>Road (Vehicle {{ $invoice->transport_details ?: 'Standard' }})</td>
                <td style="font-weight:bold; background:#f8fafc;">Approx Distance:</td>
                <td>{{ rand(80, 450) }} KMs</td>
            </tr>
        </table>

        {{-- PART-A: Transaction & Party Details --}}
        <div class="eway-section-title">PART - A (Supplier, Recipient & Goods Manifest)</div>
        <table class="eway-grid">
            <tr>
                <td style="width:50%; vertical-align:top; background:#fdfdfd;">
                    <div class="fs-7 bold uppercase color-muted mb-2">1. Details of Supplier (Dispatch From)</div>
                    <div class="bold fs-9">{{ $sellerName }}</div>
                    @if($branchSubtitle) <div class="fs-7 bold">({{ $branchSubtitle }})</div> @endif
                    <div class="fs-8">GSTIN: <span class="mono bold">{{ $sellerGstin ?: 'N/A' }}</span></div>
                    <div class="fs-8">Address: {{ $sellerAddress }}, {{ $sellerCity }}</div>
                    <div class="fs-8">Place of Dispatch: {{ $sellerCity }}, {{ $sellerStateName }} ({{ $sellerStateCode }})</div>
                </td>
                <td style="width:50%; vertical-align:top; background:#fdfdfd;">
                    <div class="fs-7 bold uppercase color-muted mb-2">2. Details of Recipient (Ship To)</div>
                    <div class="bold fs-9">{{ $invoice->party?->name }}</div>
                    <div class="fs-8">GSTIN: <span class="mono bold">{{ $invoice->party?->gstin ?: 'URP (Unregistered)' }}</span></div>
                    <div class="fs-8">Address: {{ $invoice->shipping_address ?: $invoice->billing_address }}</div>
                    <div class="fs-8">Place of Delivery: {{ $invoice->place_of_supply_name }} ({{ $invoice->place_of_supply_state_code }})</div>
                </td>
            </tr>
            <tr>
                <td><span class="bold">3. Document No. & Date:</span> <span class="mono bold">{{ $invoice->document_number }}</span> ({{ $invoice->document_date->format('d/m/Y') }})</td>
                <td><span class="bold">4. Transaction Type:</span> Regular B2B Outward Supply</td>
            </tr>
            <tr>
                <td><span class="bold">5. Total Taxable Value:</span> <span class="mono bold">₹{{ number_format($invoice->taxable_amount, 2) }}</span></td>
                <td><span class="bold">6. Total Invoice Value:</span> <span class="mono bold color-primary">₹{{ number_format($invoice->grand_total, 2) }}</span></td>
            </tr>
            <tr>
                <td colspan="2"><span class="bold">7. HSN Summary:</span> {{ $invoice->items->pluck('hsn_sac_code')->unique()->implode(', ') }}</td>
            </tr>
        </table>

        {{-- PART-B: Vehicle & Transporter Details --}}
        <div class="eway-section-title">PART - B (Transportation & Vehicle Movement Details)</div>
        <table class="eway-grid mb-4">
            <thead>
                <tr style="background:#f1f5f9; font-size:7pt; font-weight:bold;">
                    <th>Mode</th>
                    <th>Vehicle / Vessel No.</th>
                    <th>From</th>
                    <th>Entered Date</th>
                    <th>Entered By</th>
                    <th>Transporter Doc No & Date</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">Road</td>
                    <td class="text-center mono bold">{{ $invoice->transport_details ?: 'KA-01-EA-8842' }}</td>
                    <td class="text-center">{{ $business->city }}</td>
                    <td class="text-center">{{ $invoice->document_date->format('d/m/Y') }}</td>
                    <td class="text-center mono">{{ substr($business->gstin, 0, 15) ?: 'SUPPLIER' }}</td>
                    <td class="text-center mono">{{ $invoice->document_number }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Detailed Item Matrix (if eway_bill_detailed) --}}
        @if($themeKey === 'eway_bill_detailed')
        <div class="eway-section-title">CONSIGNMENT LINE-ITEM BREAKDOWN MATRIX</div>
        <table class="item-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th style="text-align:left;">Item & Description</th>
                    <th>HSN</th>
                    <th>Qty</th>
                    <th>Rate</th>
                    <th>Taxable</th>
                    <th>Tax Rate</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><span class="bold">{{ $item->item_name }}</span></td>
                    <td class="text-center mono">{{ $item->hsn_sac_code }}</td>
                    <td class="text-center">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} {{ $item->unit_short_name }}</td>
                    <td class="text-right mono">₹{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right mono">₹{{ number_format($item->taxable_value, 2) }}</td>
                    <td class="text-center mono">{{ number_format($item->gst_rate, 1) }}%</td>
                    <td class="text-right mono bold">₹{{ number_format($item->line_total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        {{-- E-Way Bill Footer & Signatures --}}
        <div class="clearfix mt-4">
            <div class="fl w50">
                <div class="fs-7 bold uppercase color-muted">Amount in Words:</div>
                <div class="fs-8 bold">{{ numberToIndianWords((float) $invoice->grand_total) }}</div>
                <div class="fs-7 color-muted mt-2">Declaration: This e-Way Bill is generated as per statutory rules under Goods and Services Tax Act.</div>
            </div>
            <div class="fr w50 text-right">
                <div class="fs-8 bold">{{ $business->business_name }}</div>
                <div class="sig-line">
                    <span class="fs-7 uppercase color-muted bold">Authorized Consignor Signature / Seal</span>
                </div>
            </div>
        </div>
    </div>

@else
    {{-- ========================================================================= --}}
    {{-- THEMES 3, 5, 6, 7, 8, 9 & CLASSIC: STANDARD A4 GST INVOICE LAYOUTS       --}}
    {{-- ========================================================================= --}}
    <div class="invoice-sheet">

        {{-- Header Band --}}
        <div class="header-band" style="{{ $isDark ? 'background:#0f172a; padding:8px; color:#fff; border-bottom:3px solid #d97706;' : '' }}">
            <table style="width:100%; border:0; border-collapse:collapse;">
                <tr>
                    <td style="width:72%; vertical-align:top; padding:0; border:0;">
                        <table style="width:100%; border:0; border-collapse:collapse;">
                            <tr>
                                @if(!empty($pdfLogoSrc))
                                <td style="width:54px; vertical-align:top; padding:0 8px 0 0; border:0;">
                                    <img src="{{ $pdfLogoSrc }}" alt="Logo" style="width:46px; height:46px; object-fit:contain; background:#fff; border:1px solid #cbd5e1; border-radius:6px; padding:2px; display:block;">
                                </td>
                                @endif
                                <td style="vertical-align:top; padding:0; border:0;">
                                    <div class="company-name" style="{{ $isDark ? 'color:#f8fafc;' : '' }}">{{ $sellerName }}</div>
                                    @if($branchSubtitle)
                                        <div class="fs-8 bold" style="{{ $isDark ? 'color:#fbbf24;' : 'color:#1e40af;' }}">Branch: {{ $branchSubtitle }}</div>
                                    @elseif($business->trade_name && $business->trade_name !== $business->business_name)
                                        <div class="fs-8 bold" style="{{ $isDark ? 'color:#fbbf24;' : 'color:#475569;' }}">({{ $business->trade_name }})</div>
                                    @endif
                                    <div class="fs-8 {{ $isDark ? 'color-white' : 'color-muted' }} mt-2">
                                        {{ $sellerAddress }}<br>
                                        {{ $sellerCity }}, {{ $sellerStateName }} - {{ $sellerPincode }}<br>
                                        Phone: {{ $sellerPhone }}@if(!empty($sellerEmailsText))<br>Email: {{ $sellerEmailsText }}@endif
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="width:28%; vertical-align:top; text-align:right; padding:0; border:0;">
                        <div class="doc-badge" style="{{ $isDark ? 'background:#d97706; color:#0f172a;' : '' }}">{{ $invoice->document_type_label }}</div>
                        <div class="fs-8 color-muted mt-4 uppercase bold">{{ $copyLabel }}</div>
                        @if($isExport)
                            <div class="fs-7 bold uppercase color-primary mt-2">Commercial Export Invoice (DGFT/Customs)</div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        {{-- Statutory Identification Bar --}}
        <div class="clearfix mb-4" style="border-bottom: 1px solid #e2e8f0; padding-bottom: 3px;">
            <span class="fs-8 bold">GSTIN: <span class="mono color-primary">{{ $sellerGstin ?: 'N/A' }}</span></span>
            @if($business->pan_number)
                <span class="fs-8 bold" style="margin-left: 15px;">PAN: <span class="mono">{{ $business->pan_number }}</span></span>
            @endif
            @if($business->cin_number)
                <span class="fs-8 bold" style="margin-left: 15px;">CIN: <span class="mono">{{ $business->cin_number }}</span></span>
            @endif
            @if($business->iec_code || $isExport)
                <span class="fs-8 bold" style="margin-left: 15px;">IEC CODE: <span class="mono color-primary">{{ $business->iec_code ?: '0512000000' }}</span></span>
            @endif
        </div>

        {{-- Document Info + Buyer / Bill To --}}
        <div class="clearfix mb-4">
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
                        @if($isExport)
                        <tr>
                            <td class="fs-8" style="border:0;"><span class="label">Port of Loading:</span><br><span class="value">Nhava Sheva (INNSA)</span></td>
                            <td class="fs-8" style="border:0;"><span class="label">Port of Discharge:</span><br><span class="value">Port of Destination</span></td>
                        </tr>
                        @endif
                        @if($invoice->eway_bill_number)
                        <tr>
                            <td colspan="2" class="fs-8" style="border:0;">
                                <span class="label">E-Way Bill No.</span><br>
                                <span class="value mono">{{ $invoice->eway_bill_number }}</span>
                            </td>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>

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
                    <div class="fs-8"><span class="bold">State:</span> {{ $invoice->party?->billing_state_code }}-{{ $invoice->party?->billing_state_name }}</div>
                </div>
            </div>
        </div>

        {{-- Line Items Table --}}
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

        {{-- Financial Breakdown, Bank Settlement & Signatures --}}
        <div class="clearfix mt-4">
            <div class="fl" style="width: 58%; padding-right: 6px;">
                <table class="hsn-table">
                    <thead>
                        <tr>
                            <th style="text-align:left;">HSN/SAC</th>
                            <th>Taxable</th>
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

                <div style="border: 1px solid #cbd5e1; padding: 3px 5px; margin-top: 4px; background: #fffbeb;">
                    <span class="fs-7 bold uppercase color-muted">Total Amount in Words:</span><br>
                    <span class="fs-8 bold color-dark">{{ numberToIndianWords((float) $invoice->grand_total) }}</span>
                </div>

                {{-- Bank Settlement Details --}}
                <div class="bank-box mt-4">
                    <table style="width:100%; border:0;">
                        <tr>
                            <td style="border:0; vertical-align:top;">
                                <div class="fs-7 bold uppercase color-muted mb-2">Settlement Account (NEFT / RTGS / IMPS)</div>
                                <div class="fs-8"><span class="color-muted">Bank:</span> <span class="bold">{{ $bankDetails['bank_name'] }}</span> ({{ $bankDetails['branch'] }})</div>
                                <div class="fs-8"><span class="color-muted">A/c No:</span> <span class="mono bold">{{ $bankDetails['account_number'] }}</span> &bull; IFSC: <span class="mono bold">{{ $bankDetails['ifsc_code'] }}</span></div>
                                @if(!empty($upiVpa))
                                <div class="fs-8 mt-2"><span class="color-muted">UPI VPA:</span> <span class="mono bold color-primary">{{ $upiVpa }}</span></div>
                                @endif
                                @if((float) $invoice->balance_due > 0 && in_array($invoice->document_type, ['sales_invoice', 'proforma_invoice', 'quotation']))
                                <div class="fs-8 mt-2">
                                    <span class="color-muted">Pay Online:</span>
                                    <a href="{{ $invoice->getPublicPaymentUrl() }}" style="color:#2563eb; font-weight:bold; text-decoration:underline;">Click Here to Pay Online (Card / UPI / NetBanking)</a>
                                </div>
                                @endif
                            </td>
                            @if(!empty($upiVpa))
                            <td style="border:0; width:96px; text-align:center; vertical-align:middle;">
                                @php
                                    $upiAmt = number_format($invoice->balance_due > 0 ? $invoice->balance_due : $invoice->grand_total, 2, '.', '');
                                    $cleanPa = preg_replace('/\s+/', '', trim($upiVpa));
                                    $cleanPn = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 ]/', '', $bankDetails['account_name'] ?: $business->business_name))) ?: 'Merchant';
                                    $cleanTn = preg_replace('/[^A-Za-z0-9\-]/', '', $invoice->document_number);
                                    $upiUri = 'upi://pay?pa=' . $cleanPa . '&pn=' . rawurlencode($cleanPn) . ($upiAmt > 0 ? '&am=' . $upiAmt : '') . '&cu=INR&tn=' . rawurlencode($cleanTn);
                                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&margin=4&data=' . rawurlencode($upiUri);
                                @endphp
                                <img src="{{ $qrUrl }}" style="width:86px; height:86px; border:1px solid #cbd5e1; padding:4px; background:#fff;" alt="UPI QR">
                                <div style="font-size:6pt; color:#64748b; font-weight:bold;">Scan & Pay</div>
                            </td>
                            @endif
                        </tr>
                    </table>
                </div>

                <div class="mt-4 fs-7 color-muted">
                    {{ $invoice->terms_and_conditions ?: ($business->terms_and_conditions ?: '1. Goods once sold will not be returned. 2. Interest @ 18% p.a. applicable after due date.') }}
                </div>
            </div>

            <div class="fr" style="width: 40%; padding-left: 6px;">
                <table style="width:100%; border-collapse:collapse;">
                    <tr class="totals-row">
                        <td class="fs-9" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">Taxable Value:</td>
                        <td class="fs-9 mono text-right bold" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">{{ $currSym }}{{ number_format($invoice->taxable_amount, 2) }}</td>
                    </tr>
                    @if($invoice->is_inter_state)
                    <tr class="totals-row">
                        <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">IGST:</td>
                        <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">{{ $currSym }}{{ number_format($invoice->igst_amount, 2) }}</td>
                    </tr>
                    @else
                    <tr class="totals-row">
                        <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">CGST:</td>
                        <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">{{ $currSym }}{{ number_format($invoice->cgst_amount, 2) }}</td>
                    </tr>
                    <tr class="totals-row">
                        <td class="fs-8" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">SGST:</td>
                        <td class="fs-8 mono text-right" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">{{ $currSym }}{{ number_format($invoice->sgst_amount, 2) }}</td>
                    </tr>
                    @endif
                    @if($invoice->round_off != 0)
                    <tr class="totals-row">
                        <td class="fs-7 color-muted" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">Round Off:</td>
                        <td class="fs-7 mono text-right color-muted" style="padding:2px 4px; border-bottom:1px solid #e2e8f0;">{{ $invoice->round_off > 0 ? '+' : '' }}{{ $currSym }}{{ number_format($invoice->round_off, 2) }}</td>
                    </tr>
                    @endif
                </table>

                <div class="totals-row grand" style="margin-top: 2px;">
                    <table style="width:100%; border:0;">
                        <tr>
                            <td style="border:0; color:#fff; font-weight:900; font-size:10pt;">GRAND TOTAL ({{ $currCode }}):</td>
                            <td class="text-right mono" style="border:0; color:#fff; font-weight:900; font-size:11pt;">{{ $currSym }}{{ number_format($invoice->grand_total, 2) }}</td>
                        </tr>
                    </table>
                </div>

                @if($isForeignCurr)
                <table style="width:100%; border-collapse:collapse; margin-top:3px; background:#eff6ff; border:1px solid #bfdbfe;">
                    <tr>
                        <td class="fs-7 bold" style="padding:2px 5px; color:#1e40af;">Exch. Rate (1 {{ $currCode }} = ₹{{ number_format($exchRate, 2) }}):</td>
                        <td class="fs-8 mono text-right bold" style="padding:2px 5px; color:#1e3a8a;">₹{{ number_format($invoice->inr_equivalent_total, 2) }} INR</td>
                    </tr>
                </table>
                @endif

                @if($invoice->balance_due > 0)
                <table style="width:100%; border-collapse:collapse; margin-top:3px;">
                    <tr>
                        <td class="fs-8" style="padding:2px 4px; color:#059669;">Paid:</td>
                        <td class="fs-8 mono text-right" style="color:#059669;">{{ $currSym }}{{ number_format($invoice->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="fs-9 bold" style="padding:2px 4px; color:#dc2626;">Balance Due:</td>
                        <td class="fs-9 mono text-right bold" style="color:#dc2626;">{{ $currSym }}{{ number_format($invoice->balance_due, 2) }}</td>
                    </tr>
                </table>
                @endif

                @php
                    $pdfSuccessPayments = ($invoice->payments ?? collect())->filter(fn($p) => $p->status === 'Success');
                @endphp
                @if($pdfSuccessPayments->isNotEmpty())
                <table style="width:100%; border-collapse:collapse; margin-top:4px; background:#f8fafc; border:1px solid #e2e8f0;">
                    @foreach($pdfSuccessPayments as $pp)
                    <tr>
                        <td class="fs-7 color-muted" style="padding:2px 5px;">
                            Txn ID ({{ strtoupper(str_replace('_', ' ', $pp->payment_mode)) }}):
                        </td>
                        <td class="fs-7 mono text-right bold color-dark" style="padding:2px 5px;">
                            {{ $pp->gateway_transaction_id ?: ($pp->gateway_order_id ?: $pp->payment_number) }}
                        </td>
                    </tr>
                    @endforeach
                </table>
                @endif

                @if($invoiceSettings['show_signature'] ?? true)
                <div class="sig-box" style="margin-top: 12px; text-align: right;">
                    <div class="fs-8 bold color-dark">{{ $invoiceSettings['authorized_signatory_label'] ?? ('For ' . $business->business_name) }}</div>
                    @if(!empty($pdfSignSrc))
                        <div style="margin: 4px 0 2px 0; text-align: right;">
                            <img src="{{ $pdfSignSrc }}" alt="Authorized Signature" style="max-height: 42px; max-width: 140px; object-fit: contain; display: inline-block;">
                        </div>
                    @else
                        <div style="height: 24px;"></div>
                    @endif
                    <div class="sig-line" style="margin-top: 2px;">
                        <span class="fs-7 uppercase color-muted bold">Authorized Signatory</span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <div class="text-center mt-4" style="border-top: 1px solid #e2e8f0; padding-top: 3px;">
            <span class="fs-7 color-muted">This is a computer-generated tax invoice &bull; TaxKrit GST ERP &bull; Simplify Tax. Empower Tomorrow.</span>
        </div>
    </div>
@endif

</body>
</html>
