<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CommunicationConfig;
use App\Models\Invoice;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

/**
 * Gupshup Enterprise WhatsApp Messaging Gateway
 * Official REST API v1 for transactional notifications, payment reminders & invoices
 */
class GupshupWhatsAppService
{
    protected ?string $apiKey;
    protected ?string $appName;
    protected ?string $sourceNumber;
    protected bool $enabled;

    public function __construct()
    {
        $config = CommunicationConfig::first();

        $this->apiKey       = $config?->gupshup_api_key ?: env('GUPSHUP_API_KEY', '');
        $this->appName      = $config?->gupshup_app_name ?: env('GUPSHUP_APP_NAME', 'TaxKritBilling');
        $this->sourceNumber = $config?->gupshup_source_number ?: env('GUPSHUP_SOURCE_NUMBER', '');
        $this->enabled      = (bool) ($config?->gupshup_enabled ?? env('GUPSHUP_ENABLED', false));
    }

    /**
     * Check if Gupshup integration is configured & active
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey) && !empty($this->appName) && !empty($this->sourceNumber);
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->isConfigured();
    }

    /**
     * Send plain text or structured message via Gupshup WhatsApp API
     */
    public function sendMessage(string $recipientPhone, string $message, ?int $businessId = null): array
    {
        // Sanitize phone number (strip spaces, dashes, plus sign; ensure Indian 91 prefix if 10 digits)
        $cleanPhone = preg_replace('/[^0-9]/', '', $recipientPhone);
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '91' . $cleanPhone;
        }

        if (!$this->isConfigured()) {
            $response = [
                'success' => false,
                'status'  => 'simulated_fallback',
                'message' => 'Gupshup WhatsApp API not fully configured. Stored in notification log.',
                'phone'   => $cleanPhone,
            ];
            $this->logNotification($businessId, $cleanPhone, 'whatsapp', $message, $response, 'simulated');
            return $response;
        }

        $endpoint = 'https://api.gupshup.io/wa/api/v1/msg';

        // Gupshup text payload format
        $msgJson = json_encode([
            'type' => 'text',
            'text' => $message,
        ], JSON_UNESCAPED_UNICODE);

        $postFields = http_build_query([
            'channel'     => 'whatsapp',
            'source'      => $this->sourceNumber,
            'destination' => $cleanPhone,
            'message'     => $msgJson,
            'src.name'    => $this->appName,
        ]);

        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $endpoint,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $postFields,
                CURLOPT_HTTPHEADER     => [
                    'Cache-Control: no-cache',
                    'Content-Type: application/x-www-form-urlencoded',
                    'apikey: ' . $this->apiKey,
                ],
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if ($err) {
                throw new \Exception("cURL error: {$err}");
            }

            $decoded = json_decode($result, true) ?? ['raw_response' => $result];
            $isSuccess = ($httpCode >= 200 && $httpCode < 300) && ($decoded['status'] ?? '') !== 'error';

            $responseStatus = $isSuccess ? 'sent' : 'failed';
            $this->logNotification($businessId, $cleanPhone, 'whatsapp', $message, $decoded, $responseStatus);

            return [
                'success'   => $isSuccess,
                'status'    => $responseStatus,
                'http_code' => $httpCode,
                'response'  => $decoded,
            ];
        } catch (\Throwable $e) {
            Log::error("Gupshup WhatsApp dispatch error: " . $e->getMessage());
            $errorData = ['error' => $e->getMessage()];
            $this->logNotification($businessId, $cleanPhone, 'whatsapp', $message, $errorData, 'error');

            return [
                'success' => false,
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send Tax Invoice notification with PDF download link
     */
    public function sendInvoiceNotification(Invoice $invoice, ?string $pdfUrl = null): array
    {
        $party = $invoice->party;
        $phone = $party?->phone ?: $party?->mobile;
        if (!$phone) {
            return ['success' => false, 'message' => 'Recipient phone number is missing.'];
        }

        $biz = $invoice->business ?? Business::find($invoice->business_id);
        $bizName = $biz?->business_name ?? 'TaxKrit GST ERP';
        $docType = $invoice->document_type_label ?? 'Tax Invoice';
        $docNo   = $invoice->document_number;
        $total   = number_format($invoice->total_amount, 2);
        $due     = number_format($invoice->balance_due, 2);

        $pdfLink = $pdfUrl ?: url("/invoices/{$invoice->id}/pdf?token=" . ($biz?->id ?? '1'));

        $msg = "📋 *{$docType} from {$bizName}*\n\n"
             . "Dear {$party->name},\n"
             . "Your {$docType} *#{$docNo}* has been generated.\n"
             . "💰 *Total Amount:* ₹{$total}\n"
             . "⏳ *Balance Due:* ₹{$due}\n"
             . ($invoice->due_date ? "📅 *Due Date:* " . $invoice->due_date->format('d-M-Y') . "\n" : "")
             . "\n🔗 *Download PDF Invoice:*\n{$pdfLink}\n\n"
             . "Thank you for your business!\n_{$bizName}_";

        return $this->sendMessage($phone, $msg, $biz?->id);
    }

    /**
     * Send Automated Payment Reminder (e.g. 7 days before, due today, or 15 days overdue)
     */
    public function sendPaymentReminder(Invoice $invoice, string $reminderType = 'overdue_15_days'): array
    {
        $party = $invoice->party;
        $phone = $party?->phone ?: $party?->mobile;
        if (!$phone) {
            return ['success' => false, 'message' => 'Customer phone number not available.'];
        }

        $biz = $invoice->business ?? Business::find($invoice->business_id);
        $bizName = $biz?->business_name ?? 'TaxKrit Billing';
        $due = number_format($invoice->balance_due, 2);
        $dueDateStr = $invoice->due_date ? $invoice->due_date->format('d-M-Y') : 'immediately';

        $header = match ($reminderType) {
            'due_in_7_days'    => "⏳ *Upcoming Payment Reminder (7 Days Left)*",
            'due_today'        => "🔔 *Payment Due Today Alert*",
            'overdue_15_days'  => "⚠️ *URGENT: Payment Overdue by 15 Days*",
            default            => "🔔 *Payment Reminder*",
        };

        $msg = "{$header}\n\n"
             . "Dear {$party->name},\n"
             . "This is a reminder regarding outstanding {$invoice->document_type_label} *#{$invoice->document_number}*.\n\n"
             . "📌 *Pending Balance:* ₹{$due}\n"
             . "📅 *Due Date:* {$dueDateStr}\n"
             . "🏢 *Payable To:* {$bizName}\n\n"
             . "Kindly arrange the settlement at the earliest to maintain uninterrupted services.\n"
             . "If payment has already been remitted, please ignore this notice.\n\n"
             . "Regards,\n*{$bizName} Accounts Department*";

        return $this->sendMessage($phone, $msg, $biz?->id);
    }

    /**
     * Send GST Return Filing Deadline Reminder (GSTR-1 by 11th, GSTR-3B by 20th)
     */
    public function sendGstDeadlineAlert(string $phone, string $bizName, string $returnType, string $deadlineDate, ?int $bizId = null): array
    {
        $msg = "🏛️ *IMPORTANT: GST Filing Compliance Deadline Notice*\n\n"
             . "Hello {$bizName},\n"
             . "This is an automated compliance alert from TaxKrit GST ERP.\n\n"
             . "📋 *Return Form:* {$returnType}\n"
             . "⏰ *Filing Due Date:* {$deadlineDate}\n\n"
             . "Avoid statutory late fees (₹50/day) and interest on output tax by reconciling your sales invoices, input tax credits (ITC), and filing before the cutoff date.\n\n"
             . "🔗 Login to TaxKrit ERP to verify your GSTR summary.\n"
             . "_TaxKrit AI Compliance Automation_";

        return $this->sendMessage($phone, $msg, $bizId);
    }

    /**
     * Save record to NotificationLog
     */
    protected function logNotification(?int $businessId, string $recipient, string $channel, string $message, array $response, string $status): void
    {
        try {
            NotificationLog::create([
                'business_id'       => $businessId,
                'channel'           => $channel,
                'recipient'         => $recipient,
                'template_or_event' => 'gupshup_whatsapp_dispatch',
                'message_payload'   => $message,
                'provider_response' => $response,
                'status'            => $status,
            ]);
        } catch (\Throwable $e) {
            Log::warning("NotificationLog insert failed: " . $e->getMessage());
        }
    }
}
