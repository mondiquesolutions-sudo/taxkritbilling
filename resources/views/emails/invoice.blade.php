<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice {{ $invoice->document_number }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f1f5f9; margin: 0; padding: 24px; color: #334155; -webkit-font-smoothing: antialiased; }
        .email-wrapper { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #1e3a8a, #2563eb); color: #ffffff; padding: 32px 24px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .header .subtitle { margin: 6px 0 0; opacity: 0.9; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .body-content { padding: 32px 28px; }
        .greeting { font-size: 15px; margin-top: 0; margin-bottom: 16px; color: #1e293b; }
        .intro-text { font-size: 14px; line-height: 1.6; color: #475569; margin-bottom: 24px; }
        .info-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; margin-bottom: 24px; }
        .info-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 8px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #64748b; font-weight: 500; }
        .info-value { color: #0f172a; font-weight: 700; text-align: right; }
        .total-banner { background: #eff6ff; border: 1.5px solid #bfdbfe; border-radius: 14px; padding: 20px; text-align: center; margin-bottom: 24px; }
        .total-title { font-size: 11px; text-transform: uppercase; color: #1e40af; font-weight: 800; letter-spacing: 1px; margin-bottom: 4px; }
        .total-amount { font-size: 32px; font-weight: 900; color: #1e3a8a; line-height: 1; }
        .cta-button { display: block; text-align: center; background: #2563eb; color: #ffffff !important; padding: 14px 28px; border-radius: 12px; font-weight: 700; text-decoration: none; font-size: 14px; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(37,99,235,0.25); }
        .bank-details { background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; border-radius: 8px; padding: 16px; font-size: 12px; line-height: 1.6; color: #166534; margin-bottom: 24px; }
        .bank-title { font-weight: 800; text-transform: uppercase; color: #14532d; margin-bottom: 6px; display: block; font-size: 11px; letter-spacing: 0.5px; }
        .footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 24px; text-align: center; font-size: 11px; color: #94a3b8; line-height: 1.6; }
        .footer strong { color: #64748b; }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="header">
            <h1>{{ $business->business_name }}</h1>
            <div class="subtitle">{{ $invoice->document_type_label }} &bull; {{ $invoice->document_number }}</div>
        </div>

        <div class="body-content">
            <p class="greeting">Dear <strong>{{ $invoice->party?->name ?? 'Valued Customer' }}</strong>,</p>
            <p class="intro-text">
                Thank you for your business. Please find below the summary of your {{ strtolower($invoice->document_type_label) }}. A formal copy is attached to this email as a PDF.
            </p>

            <div class="info-card">
                <div class="info-row">
                    <span class="info-label">Document Number:</span>
                    <span class="info-value">{{ $invoice->document_number }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Document Date:</span>
                    <span class="info-value">{{ \Carbon\Carbon::parse($invoice->document_date)->format('d-M-Y') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Grand Total:</span>
                    <span class="info-value">&#8377;{{ number_format((float) $invoice->grand_total, 2) }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Terms:</span>
                    <span class="info-value">{{ $invoice->due_date ? 'Due on ' . \Carbon\Carbon::parse($invoice->due_date)->format('d-M-Y') : 'Due upon Receipt' }}</span>
                </div>
                @if(!empty($business->gstin))
                <div class="info-row">
                    <span class="info-label">Seller GSTIN:</span>
                    <span class="info-value font-mono">{{ $business->gstin }}</span>
                </div>
                @endif
                @if(!empty($invoice->party?->gstin))
                <div class="info-row">
                    <span class="info-label">Buyer GSTIN:</span>
                    <span class="info-value font-mono">{{ $invoice->party->gstin }}</span>
                </div>
                @endif
            </div>

            <div class="total-banner">
                @if((float) $invoice->balance_due > 0)
                    <div class="total-title">Total Amount Due</div>
                    <div class="total-amount">&#8377;{{ number_format((float) $invoice->balance_due, 2) }}</div>
                @else
                    <div class="total-title">Total {{ $invoice->document_type_label }} Amount</div>
                    <div class="total-amount">&#8377;{{ number_format((float) $invoice->grand_total, 2) }}</div>
                @endif
            </div>

            @if((float) $invoice->balance_due > 0 && in_array($invoice->document_type, ['sales_invoice', 'proforma_invoice', 'quotation']))
                <a href="{{ $invoice->getPublicPaymentUrl() }}" class="cta-button" style="background: #059669; margin-bottom: 12px;" target="_blank">Pay &#8377;{{ number_format((float) $invoice->balance_due, 2) }} Online Now (Card / UPI / NetBanking)</a>
            @endif

            @if(!empty($pdfUrl))
                <a href="{{ $pdfUrl }}" class="cta-button" target="_blank">View / Download {{ $invoice->document_type_label }} PDF</a>
            @endif

            @if(!empty($business->bank_account_number) || !empty($business->upi_id))
            <div class="bank-details">
                <span class="bank-title">Bank Transfer & UPI Settlement Information</span>
                @if(!empty($business->upi_id))
                    Instant UPI ID: <strong>{{ $business->upi_id }}</strong><br>
                @endif
                @if(!empty($business->bank_account_number))
                    Bank: <strong>{{ $business->bank_name }}</strong><br>
                    Account Name: <strong>{{ $business->bank_account_name ?: $business->business_name }}</strong><br>
                    Account No: <strong>{{ $business->bank_account_number }}</strong> &bull; IFSC: <strong>{{ $business->bank_ifsc_code }}</strong>
                @endif
            </div>
            @endif

            @if(!empty($customMessage))
                <div style="background: #fdf4ff; border: 1px solid #f5d0fe; border-radius: 8px; padding: 14px; font-size: 13px; color: #86198f; margin-bottom: 20px;">
                    <strong>Special Note from Billing Desk:</strong><br>
                    {{ $customMessage }}
                </div>
            @endif
        </div>

        <div class="footer">
            <strong>{{ $business->business_name }}</strong><br>
            {{ $business->address_line1 ?: 'Commercial Office' }}{{ $business->city ? ', ' . $business->city : '' }}{{ $business->state_name ? ', ' . $business->state_name : '' }}<br>
            Phone: {{ $business->phone }} &bull; Email: {{ $business->email }}<br>
            <span style="font-size: 10px; color: #cbd5e1; display: inline-block; margin-top: 8px;">Generated securely via TaxKrit Enterprise GST ERP</span>
        </div>
    </div>
</body>
</html>
