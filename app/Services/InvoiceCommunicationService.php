<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Business;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

/**
 * Invoice Communication Service
 * Handles: Email, WhatsApp deep-link, SMS sending of invoices to customers.
 */
class InvoiceCommunicationService
{
    /**
     * Send invoice via Email (SMTP configured in .env)
     */
    public function sendByEmail(Business $business, Invoice $invoice, string $toEmail, ?string $toName = null, ?string $customMessage = null): array
    {
        try {
            \App\Http\Controllers\SuperAdmin\SuperAdminLicenseController::applyRuntimeMailConfig();
            $invoice->load(['party', 'items.unit', 'payments', 'branch']);
            $invoiceSettings = $business->resolved_invoice_settings;
            $primaryColor    = $invoiceSettings['primary_color'] ?? '#1e3a8a';

            // Generate PDF bytes
            $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'business', 'invoiceSettings', 'primaryColor'))
                ->setPaper('a4', 'portrait')
                ->setOption('defaultFont', 'DejaVu Sans')
                ->setOption('isRemoteEnabled', true)
                ->setOption('isHtml5ParserEnabled', true);

            $pdfContent  = $pdf->output();
            $pdfFilename = str_replace(['/', ' ', '#'], '-', $invoice->document_number) . '.pdf';

            $subject = $this->buildEmailSubject($business, $invoice);
            $pdfUrl  = $invoice->getPublicPdfUrl();
            $body    = view()->exists('emails.invoice')
                ? view('emails.invoice', compact('business', 'invoice', 'invoiceSettings', 'primaryColor', 'customMessage', 'pdfUrl'))->render()
                : $this->buildEmailBody($business, $invoice, $customMessage);
            $from     = config('mail.from.address', $business->email ?: 'noreply@taxkrit.in');
            $fromName = trim((string) ($business->business_name ?: (auth()->user()?->name ?: config('mail.from.name', 'Business Billing'))));
            $replyTo  = trim((string) ($business->email ?: ''));

            Mail::send([], [], function ($message) use (
                $toEmail, $toName, $from, $fromName, $replyTo, $subject, $body, $pdfContent, $pdfFilename
            ) {
                $message->to($toEmail, $toName ?? $toEmail)
                    ->from($from, $fromName)
                    ->subject($subject)
                    ->html($body)
                    ->attachData($pdfContent, $pdfFilename, ['mime' => 'application/pdf']);
                if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                    $message->replyTo($replyTo, $fromName);
                }
            });

            return ['success' => true, 'channel' => 'email', 'message' => "Invoice emailed to {$toEmail} successfully."];
        } catch (\Throwable $e) {
            Log::error('Invoice email failed: ' . $e->getMessage());
            return ['success' => false, 'channel' => 'email', 'message' => 'Email failed: ' . $e->getMessage()];
        }
    }

    /**
     * Generate a WhatsApp deep-link to send invoice link + summary to customer.
     */
    public function buildWhatsAppLink(Business $business, Invoice $invoice, string $phone, string $pdfUrl, ?string $customMessage = null): string
    {
        $invoice->load(['party']);
        if (!empty($customMessage)) {
            $msg = $customMessage;
            $payUrl = $invoice->getPublicPaymentUrl();
            if ((float) $invoice->balance_due > 0 && !str_contains($msg, $payUrl)) {
                $msg .= "\n\n💳 *Pay Online Now:*\n{$payUrl}";
            }
            if (!str_contains($msg, $pdfUrl)) {
                $msg .= "\n\n📄 *Download Invoice PDF:*\n{$pdfUrl}";
            }
        } else {
            $msg = $this->buildWhatsAppMessage($business, $invoice, $pdfUrl);
        }
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (!str_starts_with($phone, '91') && strlen($phone) === 10) {
            $phone = '91' . $phone;
        }
        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg);
    }

    /**
     * Build WhatsApp message text
     */
    protected function buildWhatsAppMessage(Business $business, Invoice $invoice, string $pdfUrl): string
    {
        $paySection = '';
        if ((float) $invoice->balance_due > 0 && in_array($invoice->document_type, ['sales_invoice', 'proforma_invoice', 'quotation'], true)) {
            $payUrl = $invoice->getPublicPaymentUrl();
            $paySection = "💳 *Pay Online Now (UPI / Card / NetBanking):*\n{$payUrl}\n\n";
        }

        $upiLine = !empty($business->upi_id) ? "📲 *UPI ID:* {$business->upi_id}\n" : '';

        return "Dear {$invoice->party?->name},\n\n"
            . "Greetings from *{$business->business_name}*!\n\n"
            . "Please find your *{$invoice->document_type_label}* details below:\n"
            . "📄 *Invoice No:* {$invoice->document_number}\n"
            . "📅 *Date:* " . ($invoice->document_date?->format('d-M-Y') ?? date('d-M-Y')) . "\n"
            . "💰 *Grand Total:* ₹" . number_format((float)$invoice->grand_total, 2) . "\n"
            . "💳 *Balance Due:* ₹" . number_format((float)$invoice->balance_due, 2) . "\n\n"
            . $paySection
            . $upiLine
            . "🔗 *Download Invoice PDF:*\n{$pdfUrl}\n\n"
            . "For any queries, please contact us:\n"
            . "📞 {$business->phone}\n"
            . ($business->email ? "✉ {$business->email}\n" : '')
            . "\nPowered by TaxKrit GST ERP";
    }

    /**
     * Build HTML email body
     */
    protected function buildEmailBody(Business $business, Invoice $invoice, ?string $customMessage): string
    {
        $partyName  = $invoice->party?->name ?? 'Valued Customer';
        $customMsg  = $customMessage ? nl2br(htmlspecialchars($customMessage)) : '';
        $grandTotal = '₹' . number_format((float)$invoice->grand_total, 2);
        $balanceDue = '₹' . number_format((float)$invoice->balance_due, 2);
        $invoiceNum = htmlspecialchars($invoice->document_number);
        $docLabel   = htmlspecialchars($invoice->document_type_label);
        $date       = $invoice->document_date->format('d-M-Y');
        $bname      = htmlspecialchars($business->business_name);
        $bphone     = htmlspecialchars($business->phone ?? '');
        $bemail     = htmlspecialchars($business->email ?? '');
        $bgstin     = htmlspecialchars($business->gstin ?? 'N/A');

        $balanceDueHtml = (float)$invoice->balance_due > 0
            ? "<div style='font-size:13px;color:#dc2626;margin-top:6px;'>Balance Due: <strong>$balanceDue</strong></div>"
            : "<div style='font-size:13px;color:#059669;margin-top:6px;'>✅ Fully Paid</div>";

        return <<<HTML
<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>
  body { font-family: Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 0; color: #1e293b; }
  .wrap { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
  .header { background: #1e3a8a; color: white; padding: 24px 30px; }
  .header h1 { margin: 0; font-size: 22px; }
  .header p { margin: 4px 0 0; font-size: 13px; opacity: 0.85; }
  .body { padding: 28px 30px; }
  .amount-box { background: #f8fafc; border: 2px solid #1e3a8a; border-radius: 10px; padding: 16px 20px; margin: 20px 0; text-align: center; }
  .amount-box .label { font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
  .amount-box .value { font-size: 28px; font-weight: 900; color: #1e3a8a; margin-top: 4px; }
  .detail-row { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
  .detail-row .lbl { color: #64748b; }
  .detail-row .val { font-weight: 700; }
  .footer { background: #f8fafc; padding: 18px 30px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
  .pdf-btn { display: inline-block; background: #dc2626; color: white !important; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 15px; text-decoration: none; margin: 20px 0; }
  .custom-msg { background: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 6px; font-size: 14px; color: #78350f; margin: 16px 0; }
</style></head><body>
<div class="wrap">
  <div class="header">
    <h1>$bname</h1>
    <p>GSTIN: $bgstin &nbsp;|&nbsp; $bphone &nbsp;|&nbsp; $bemail</p>
  </div>
  <div class="body">
    <p style="font-size:16px;">Dear <strong>$partyName</strong>,</p>
    <p style="color:#475569;">Please find your <strong>$docLabel</strong> attached as a PDF to this email.</p>
    {$customMsg}
    <div class="amount-box">
      <div class="label">Grand Total</div>
      <div class="value">$grandTotal</div>
      {$balanceDueHtml}
    </div>
    <div class="detail-row"><span class="lbl">Invoice Number</span><span class="val">$invoiceNum</span></div>
    <div class="detail-row"><span class="lbl">Document Type</span><span class="val">$docLabel</span></div>
    <div class="detail-row"><span class="lbl">Invoice Date</span><span class="val">$date</span></div>
    <div class="detail-row"><span class="lbl">Grand Total</span><span class="val">$grandTotal</span></div>
    <div class="detail-row"><span class="lbl">Balance Due</span><span class="val" style="color:#dc2626;">$balanceDue</span></div>
    <p style="margin-top:20px;font-size:14px;color:#475569;">The invoice PDF is attached. If you have any questions, please contact us.</p>
    <p style="margin-top:16px;font-size:13px;color:#94a3b8;">This is a system-generated email from TaxKrit GST ERP. Please do not reply to this email.</p>
  </div>
  <div class="footer">
    <strong>$bname</strong> &nbsp;|&nbsp; Powered by <strong>TaxKrit GST ERP</strong> — SIMPLIFY TAX. EMPOWER TOMORROW.
  </div>
</div>
</body></html>
HTML;
    }

    /**
     * Build Email Subject line
     */
    protected function buildEmailSubject(Business $business, Invoice $invoice): string
    {
        return "[{$business->business_name}] {$invoice->document_type_label} #{$invoice->document_number} — ₹" . number_format((float)$invoice->grand_total, 2);
    }

    /**
     * Send invoice via Fast2SMS WhatsApp API.
     */
    public function sendByFast2SmsWhatsApp(Business $business, Invoice $invoice, string $phone, ?string $pdfUrl = null): array
    {
        $fast2sms = app(Fast2SmsWhatsAppService::class);
        $url = $pdfUrl ?: $invoice->getPublicPdfUrl();
        return $fast2sms->sendInvoiceWhatsApp($business, $invoice, $phone, $url);
    }

    /**
     * Send payment reminder email using responsive HTML template.
     */
    public function sendPaymentReminderEmail(
        Business $business,
        $party,
        float $amount,
        string $toEmail,
        ?string $dueDate = null,
        ?string $invoiceNumber = null,
        ?string $pdfUrl = null,
        bool $isOverdue = false
    ): array {
        try {
            \App\Http\Controllers\SuperAdmin\SuperAdminLicenseController::applyRuntimeMailConfig();
            $clientName = is_object($party) ? ($party->name ?? 'Valued Client') : 'Valued Client';
            $subject = ($isOverdue ? '🚨 OVERDUE: ' : 'Payment Reminder: ') . "Outstanding Balance from {$business->business_name}";

            $body = view()->exists('emails.payment-reminder')
                ? view('emails.payment-reminder', compact('business', 'clientName', 'amount', 'dueDate', 'invoiceNumber', 'pdfUrl', 'isOverdue'))->render()
                : "<p>Dear {$clientName}, please pay ₹{$amount} due on {$dueDate}.</p>";

            $from     = config('mail.from.address', $business->email ?: 'noreply@taxkrit.in');
            $fromName = trim((string) ($business->business_name ?: (auth()->user()?->name ?: config('mail.from.name', 'Business Billing'))));
            $replyTo  = trim((string) ($business->email ?: ''));

            Mail::send([], [], function ($message) use ($toEmail, $clientName, $from, $fromName, $replyTo, $subject, $body) {
                $message->to($toEmail, $clientName)
                    ->from($from, $fromName)
                    ->subject($subject)
                    ->html($body);
                if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                    $message->replyTo($replyTo, $fromName);
                }
            });

            return ['success' => true, 'channel' => 'email', 'message' => "Payment reminder emailed to {$toEmail} successfully."];
        } catch (\Throwable $e) {
            Log::error('Payment reminder email failed: ' . $e->getMessage());
            return ['success' => false, 'channel' => 'email', 'message' => 'Email failed: ' . $e->getMessage()];
        }
    }
}
