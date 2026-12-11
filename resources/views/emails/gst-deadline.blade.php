<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GST Compliance Alert — {{ $returnType }} Deadline</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f1f5f9; margin: 0; padding: 24px; color: #334155; }
        .wrapper { max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #0f766e, #0d9488); color: #ffffff; padding: 30px 24px; text-align: center; }
        .header h2 { margin: 0; font-size: 22px; font-weight: 800; }
        .badge { display: inline-block; background: #ccfbf1; color: #0f766e; padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase; margin-bottom: 10px; }
        .content { padding: 30px 24px; }
        .alert-card { background: #f0fdfa; border: 1.5px solid #99f6e4; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 24px; }
        .return-name { font-size: 26px; font-weight: 900; color: #0f766e; margin-bottom: 4px; }
        .due-date { font-size: 14px; font-weight: 700; color: #115e59; }
        .checklist { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; margin-bottom: 24px; font-size: 13px; line-height: 1.8; color: #475569; }
        .checklist strong { color: #0f172a; }
        .btn { display: block; text-align: center; background: #0d9488; color: #ffffff !important; padding: 14px 24px; border-radius: 10px; font-weight: 700; text-decoration: none; font-size: 14px; margin-bottom: 20px; }
        .footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px; text-align: center; font-size: 11px; color: #94a3b8; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <span class="badge">Statutory GST Filing Notice</span>
            <h2>{{ $business->business_name }}</h2>
        </div>

        <div class="content">
            <p style="font-size: 15px; margin-top: 0; color: #1e293b;">Dear <strong>Tax & Compliance Officer</strong>,</p>
            <p style="font-size: 14px; line-height: 1.6; color: #475569;">
                This is an automated compliance alert from TaxKrit GST ERP regarding the upcoming GST return filing cutoff date.
            </p>

            <div class="alert-card">
                <div class="return-name">{{ $returnType }}</div>
                <div class="due-date">Statutory Deadline: {{ $dueDate }}</div>
            </div>

            <div class="checklist">
                <strong>Recommended Compliance Checklist:</strong><br>
                &bull; Reconcile all Outward Invoices and Credit Notes.<br>
                &bull; Verify Inward Supplies & Eligible Input Tax Credit (ITC).<br>
                &bull; Generate GSTR Summary / JSON file directly in TaxKrit.<br>
                &bull; File before the cutoff to prevent late fees and interest under Section 50.
            </div>

            <a href="{{ url('/gst/reports') }}" class="btn">Open TaxKrit GST Compliance Desk</a>
        </div>

        <div class="footer">
            <strong>TaxKrit Enterprise GST & Automated Compliance Desk</strong><br>
            Automated Statutory Notification for GSTIN: {{ $business->gstin ?: 'Registered Business' }}
        </div>
    </div>
</body>
</html>
