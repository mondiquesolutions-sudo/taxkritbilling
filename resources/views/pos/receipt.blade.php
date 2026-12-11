<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #{{ $invoice->document_number }} - {{ $sellerName }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace, -apple-system, sans-serif;
        }

        body {
            background: #f1f5f9;
            color: #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
        }

        /* Printable Receipt Box */
        .receipt-container {
            background: #fff;
            width: {{ $paperWidth === '58mm' ? '58mm' : '80mm' }};
            max-width: 100%;
            padding: 10px 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            font-size: {{ $paperWidth === '58mm' ? '10px' : '11px' }};
            line-height: 1.25;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }

        .header-title {
            font-size: {{ $paperWidth === '58mm' ? '13px' : '15px' }};
            font-weight: 900;
            line-height: 1.2;
            margin-bottom: 2px;
        }

        .dashed-line {
            border-bottom: 1px dashed #000;
            margin: 6px 0;
        }

        .double-line {
            border-bottom: 2px solid #000;
            margin: 6px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: inherit;
        }

        th {
            text-align: left;
            border-bottom: 1px dashed #000;
            padding: 3px 0;
        }

        td {
            padding: 2.5px 0;
            vertical-align: top;
        }

        .receipt-summary td {
            padding: 2px 0;
        }

        .no-print {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .btn {
            background: #0f172a;
            color: #fff;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-green { background: #059669; }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt-container {
                box-shadow: none;
                width: 100%;
                padding: 2mm 1mm;
            }
            @page {
                size: {{ $paperWidth === '58mm' ? '58mm' : '80mm' }} auto;
                margin: 0mm;
            }
        }
    </style>
</head>
<body>

    <!-- On-screen Action Toolbar (Hidden in Print) -->
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-green">🖨️ Print Receipt</button>
        <a href="?width={{ $paperWidth === '58mm' ? '80mm' : '58mm' }}" class="btn">
            Switch to {{ $paperWidth === '58mm' ? '80mm Standard' : '58mm Mini' }}
        </a>
        <button onclick="window.close()" class="btn">❌ Close</button>
    </div>

    <!-- Printable Thermal Receipt Sheet -->
    <div class="receipt-container">

        <!-- Store / Branch Header -->
        <div class="text-center">
            <div class="header-title uppercase">{{ $sellerName }}</div>
            @if($branchSubtitle)
                <div class="bold">({{ $branchSubtitle }})</div>
            @endif
            <div>{{ $sellerAddress }}, {{ $sellerCity }}</div>
            <div>{{ $sellerStateName }} ({{ $sellerStateCode }}) - {{ $sellerPincode }}</div>
            <div class="bold">GSTIN: {{ $sellerGstin ?: 'URP / Not Registered' }}</div>
            <div>Phone: {{ $sellerPhone }}</div>
        </div>

        <div class="dashed-line"></div>

        <!-- Receipt Meta -->
        <div class="text-center bold uppercase" style="font-size: 12px; margin-bottom: 3px;">
            TAX INVOICE / CASH MEMO
        </div>
        <table>
            <tr>
                <td><strong>Bill No:</strong> {{ $invoice->document_number }}</td>
                <td class="text-right"><strong>Date:</strong> {{ $invoice->document_date->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td><strong>Time:</strong> {{ $invoice->created_at ? $invoice->created_at->format('H:i') : now()->format('H:i') }}</td>
                <td class="text-right"><strong>Cashier:</strong> POS Terminal</td>
            </tr>
            @if($invoice->party && $invoice->party->name !== 'Cash Customer / Walk-in')
                <tr>
                    <td colspan="2"><strong>Customer:</strong> {{ $invoice->party->name }}</td>
                </tr>
                @if($invoice->party->phone)
                    <tr>
                        <td colspan="2"><strong>Phone:</strong> {{ $invoice->party->phone }}</td>
                    </tr>
                @endif
                @if($invoice->party->gstin)
                    <tr>
                        <td colspan="2"><strong>Cust GSTIN:</strong> {{ $invoice->party->gstin }}</td>
                    </tr>
                @endif
            @endif
        </table>

        <div class="dashed-line"></div>

        <!-- Items Table -->
        <table>
            <thead>
                <tr>
                    <th style="width: 45%;">Item</th>
                    <th class="text-right" style="width: 15%;">Qty</th>
                    <th class="text-right" style="width: 20%;">Rate</th>
                    <th class="text-right" style="width: 20%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                    <tr>
                        <td colspan="4" class="bold" style="padding-top: 4px;">{{ $item->product?->name ?? 'Item' }}</td>
                    </tr>
                    <tr>
                        <td style="font-size: 9px; color: #333;">HSN: {{ $item->hsn_sac_code ?: 'N/A' }}</td>
                        <td class="text-right">{{ (float) $item->quantity }} {{ $item->unit?->symbol ?? '' }}</td>
                        <td class="text-right">₹{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-right bold">₹{{ number_format($item->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="dashed-line"></div>

        <!-- Totals & Taxes Summary -->
        <table class="receipt-summary">
            <tr>
                <td>Total Items:</td>
                <td class="text-right bold">{{ $invoice->items->count() }} ({{ $invoice->items->sum('quantity') }} pcs)</td>
            </tr>
            <tr>
                <td>Taxable Value:</td>
                <td class="text-right">₹{{ number_format($invoice->taxable_amount, 2) }}</td>
            </tr>
            @if($invoice->is_inter_state)
                <tr>
                    <td>IGST:</td>
                    <td class="text-right">₹{{ number_format($invoice->igst_amount, 2) }}</td>
                </tr>
            @else
                <tr>
                    <td>CGST:</td>
                    <td class="text-right">₹{{ number_format($invoice->cgst_amount, 2) }}</td>
                </tr>
                <tr>
                    <td>SGST:</td>
                    <td class="text-right">₹{{ number_format($invoice->sgst_amount, 2) }}</td>
                </tr>
            @endif
            @if($invoice->discount_amount > 0)
                <tr>
                    <td>Discount:</td>
                    <td class="text-right">-₹{{ number_format($invoice->discount_amount, 2) }}</td>
                </tr>
            @endif
            @if($invoice->round_off != 0)
                <tr>
                    <td>Round Off:</td>
                    <td class="text-right">₹{{ number_format($invoice->round_off, 2) }}</td>
                </tr>
            @endif
        </table>

        <div class="double-line"></div>

        <!-- Grand Total -->
        <table style="font-size: 13px;">
            <tr class="bold">
                <td>GRAND TOTAL:</td>
                <td class="text-right">₹{{ number_format($invoice->grand_total, 2) }}</td>
            </tr>
        </table>

        <div class="double-line"></div>

        <!-- Payment Settlement & Change -->
        @if($latestPayment)
            <table style="font-size: 10px;">
                <tr>
                    <td>Payment Mode:</td>
                    <td class="text-right bold uppercase">{{ $latestPayment->payment_mode }}</td>
                </tr>
                <tr>
                    <td>Amount Paid:</td>
                    <td class="text-right bold">₹{{ number_format($latestPayment->amount, 2) }}</td>
                </tr>
                @if($latestPayment->reference_notes && str_contains($latestPayment->reference_notes, 'Change:'))
                    <tr>
                        <td colspan="2" class="text-right" style="font-size: 9px; color: #444;">
                            {{ $latestPayment->reference_notes }}
                        </td>
                    </tr>
                @endif
            </table>
            <div class="dashed-line"></div>
        @endif

        <!-- Dynamic QR Code for UPI or Invoice Verification -->
        @if(!empty($upiId))
            @php
                $upiUri = "upi://pay?pa={$upiId}&pn=" . urlencode($sellerName) . "&am=" . number_format($invoice->grand_total, 2, '.', '') . "&cu=INR";
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($upiUri);
            @endphp
            <div class="text-center" style="margin: 6px 0;">
                <img src="{{ $qrUrl }}" alt="UPI QR Code" style="width: 90px; height: 90px; display: inline-block;">
                <div style="font-size: 9px; color: #555;">Scan & Pay / Verify Invoice</div>
            </div>
            <div class="dashed-line"></div>
        @endif

        <!-- Footer Thank You Note -->
        <div class="text-center" style="margin-top: 4px; font-size: 9.5px;">
            <div class="bold">THANK YOU FOR YOUR VISIT!</div>
            <div>Goods once sold cannot be returned without original receipt.</div>
            <div style="font-size: 8px; color: #666; margin-top: 3px;">
                Powered by TaxKrit GST ERP &bull; taxkritbilling.com
            </div>
        </div>

    </div>

    <!-- Auto-Print on Load -->
    <script>
        window.addEventListener('load', () => {
            setTimeout(() => {
                window.print();
            }, 400);
        });
    </script>
</body>
</html>
