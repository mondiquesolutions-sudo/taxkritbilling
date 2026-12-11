<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Reminder — {{ $business->business_name }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #334155; -webkit-font-smoothing: antialiased; }
        .wrapper { max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .header { background: #0f172a; color: #ffffff; padding: 32px 24px; text-align: center; }
        .badge { display: inline-block; background: #fef3c7; color: #92400e; padding: 4px 14px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; }
        .badge-overdue { background: #fee2e2; color: #991b1b; }
        .header h2 { margin: 0; font-size: 22px; font-weight: 800; }
        .content { padding: 32px 28px; }
        .greeting { font-size: 15px; margin-top: 0; margin-bottom: 14px; color: #1e293b; }
        .desc { font-size: 14px; line-height: 1.6; color: #475569; margin-bottom: 24px; }
        .amount-box { background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 14px; padding: 22px; text-align: center; margin-bottom: 24px; }
        .amount-box.overdue { background: #fef2f2; border-color: #fecaca; }
        .amount-title { font-size: 11px; text-transform: uppercase; color: #b45309; font-weight: 800; letter-spacing: 1px; margin-bottom: 6px; }
        .amount-box.overdue .amount-title { color: #dc2626; }
        .amount-val { font-size: 34px; font-weight: 900; color: #b45309; line-height: 1; margin-bottom: 8px; }
        .amount-box.overdue .amount-val { color: #b91c1c; }
        .sub-details { font-size: 12px; color: #64748b; }
        .sub-details strong { color: #1e293b; }
        .btn { display: block; text-align: center; background: #0f172a; color: #ffffff !important; padding: 14px 28px; border-radius: 12px; font-weight: 700; text-decoration: none; font-size: 14px; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(15,23,42,0.2); }
        .bank-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; font-size: 12px; line-height: 1.6; color: #334155; margin-bottom: 24px; }
        .bank-box strong { color: #0f172a; }
        .footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px; text-align: center; font-size: 11px; color: #94a3b8; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            @if(!empty($isOverdue))
                <span class="badge badge-overdue">Payment Overdue Alert</span>
            @else
                <span class="badge">Payment Reminder Notice</span>
            @endif
            <h2>{{ $business->business_name }}</h2>
        </div>

        <div class="content">
            <p class="greeting">Dear <strong>{{ $clientName ?? 'Valued Client' }}</strong>,</p>
            <p class="desc">
                We hope this email finds you well. This is a gentle reminder regarding the outstanding balance pending on your account.
            </p>

            <div class="amount-box {{ !empty($isOverdue) ? 'overdue' : '' }}">
                <div class="amount-title">Outstanding Payment Balance</div>
                <div class="amount-val">&#8377;{{ number_format($amount, 2) }}</div>
                <div class="sub-details">
                    @if(!empty($invoiceNumber))
                        Invoice Ref: <strong>{{ $invoiceNumber }}</strong> &bull;
                    @endif
                    @if(!empty($dueDate))
                        Due Date: <strong>{{ $dueDate }}</strong>
                    @else
                        Status: <strong>Immediate Settlement Requested</strong>
                    @endif
                </div>
            </div>

            @if(!empty($pdfUrl))
                <a href="{{ $pdfUrl }}" class="btn" target="_blank">View / Download Invoice Statement</a>
            @endif

            @if(!empty($business->bank_account_number) || !empty($business->upi_id))
            <div class="bank-box">
                <div style="font-weight: 800; text-transform: uppercase; font-size: 11px; color: #475569; margin-bottom: 6px;">Direct Settlement Options:</div>
                @if(!empty($business->upi_id))
                    Instant UPI ID: <strong>{{ $business->upi_id }}</strong><br>
                @endif
                @if(!empty($business->bank_account_number))
                    Bank: <strong>{{ $business->bank_name }}</strong><br>
                    Account No: <strong>{{ $business->bank_account_number }}</strong> &bull; IFSC: <strong>{{ $business->bank_ifsc_code }}</strong>
                @endif
            </div>
            @endif

            <p style="font-size: 12px; color: #64748b; line-height: 1.5; margin-bottom: 0;">
                If you have already processed this payment, kindly disregard this notification. For any reconciliation or billing inquiries, please contact our accounts team at <strong>{{ $business->email }}</strong>.
            </p>
        </div>

        <div class="footer">
            <strong>{{ $business->business_name }} &bull; Accounts & Billing Desk</strong><br>
            Phone: {{ $business->phone }} &bull; Email: {{ $business->email }}
        </div>
    </div>
</body>
</html>
