<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\CommunicationConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fast2SMS WhatsApp & Messaging API Service
 * Official Portal: https://www.fast2sms.com/
 * 
 * Provides automated WhatsApp and transactional messaging for:
 * 1. Tax Invoices & Sales Bills (with instant PDF link)
 * 2. 15-Day, 7-Day & Overdue Payment Reminders
 * 3. GST Filing Deadline Alerts (GSTR-1, GSTR-3B)
 */
class Fast2SmsWhatsAppService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected string $whatsappMessageId;
    protected int $whatsappVarCount;
    protected bool $enabled;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null)
    {
        $config = null;
        try {
            if (class_exists(CommunicationConfig::class)) {
                $config = CommunicationConfig::first();
            }
        } catch (\Throwable $e) {
            // DB table not yet migrated
        }

        $this->apiKey = $apiKey
            ?: ($config?->fast2sms_api_key
                ?: config('services.fast2sms.api_key', env('FAST2SMS_API_KEY', '')));

        $this->baseUrl = rtrim($baseUrl ?: env('FAST2SMS_BASE_URL', 'https://www.fast2sms.com/dev'), '/');
        $this->whatsappMessageId = (string) ($config?->fast2sms_whatsapp_message_id ?? env('FAST2SMS_WHATSAPP_MESSAGE_ID', ''));
        $this->whatsappVarCount = max(0, (int) env('FAST2SMS_WHATSAPP_VAR_COUNT', 0));
        $this->enabled = $config?->fast2sms_enabled ?? (bool) env('FAST2SMS_ENABLED', true);
    }

    /**
     * Check if Fast2SMS API Key is present and enabled.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Send generic WhatsApp message via Fast2SMS with SMS fallback.
     *
     * @param string $mobile 10-digit or 12-digit Indian mobile number
     * @param string $message Formatted text message
     * @param string|null $mediaUrl Optional direct PDF/Image link
     * @return array ['success' => bool, 'message' => string, 'response' => array|null]
     */
    public function sendWhatsAppMessage(string $mobile, string $message, ?string $mediaUrl = null, array $templateVars = []): array
    {
        $phone = preg_replace('/[^0-9]/', '', $mobile);
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }
        if (strlen($phone) !== 10) {
            return [
                'success'  => false,
                'message'  => "Invalid mobile number: {$mobile}. Fast2SMS requires a valid 10-digit Indian mobile number.",
                'response' => null,
            ];
        }

        if (empty($this->apiKey)) {
            Log::info("Fast2SMS WhatsApp (Simulated): To: {$phone} | Msg: " . substr($message, 0, 80) . "...");
            return [
                'success'   => true,
                'simulated' => true,
                'message'   => "Fast2SMS API key not configured. Message simulated successfully to {$phone}.",
                'response'  => ['status' => 'simulated', 'phone' => $phone],
            ];
        }

        try {
            $whatsappError = null;

            // 1. Primary: Fast2SMS WhatsApp endpoint (requires approved template message_id)
            if ($this->whatsappMessageId !== '') {
                $url = $this->baseUrl . '/whatsapp';

                // Meta WhatsApp (#132018) forbids newlines/tabs inside template parameters and requires pipe-separated values matching template {{1}}, {{2}}...
                $rawVars = !empty($templateVars) ? $templateVars : [$message];
                $cleanVars = array_map(function ($v) {
                    $s = str_replace(["\r\n", "\r", "\n", "\t", '|'], ' ', (string) $v);
                    $s = trim(preg_replace('/\s+/', ' ', $s) ?? $s);
                    return mb_substr($s !== '' ? $s : '-', 0, 500);
                }, $rawVars);

                if ($this->whatsappVarCount > 0) {
                    $cleanVars = array_slice(array_pad($cleanVars, $this->whatsappVarCount, '-'), 0, $this->whatsappVarCount);
                }

                $payload = [
                    'message_id'       => $this->whatsappMessageId,
                    'numbers'          => $phone,
                    'variables_values' => implode('|', $cleanVars),
                ];
                if (!empty($mediaUrl)) {
                    $payload['media_url'] = $mediaUrl;
                }

                $response = Http::timeout(10)
                    ->withHeaders([
                        'authorization' => $this->apiKey,
                        'Content-Type'  => 'application/json',
                        'Accept'        => 'application/json',
                    ])
                    ->post($url, $payload);

                $data = $response->json();
                if ($response->successful() && (($data['return'] ?? true) === true)) {
                    $returnMsg = $data['message'][0] ?? ($data['message'] ?? 'WhatsApp message sent successfully.');
                    return [
                        'success'  => true,
                        'message'  => "Fast2SMS WhatsApp sent: {$returnMsg}",
                        'response' => $data,
                    ];
                }
                $whatsappError = $response->body();
            }

            // 2. Secondary: Fast2SMS Quick/Transactional SMS Fallback (POST bulkV2)
            $bulkUrl = $this->baseUrl . '/bulkV2';
            $smsResponse = Http::timeout(10)
                ->withHeaders([
                    'authorization' => $this->apiKey,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])
                ->post($bulkUrl, [
                    'route'   => 'q',
                    'message' => mb_substr($message, 0, 900),
                    'numbers' => $phone,
                ]);

            $smsData = $smsResponse->json();
            if ($smsResponse->successful() && (($smsData['return'] ?? false) === true)) {
                return [
                    'success'  => true,
                    'message'  => "Dispatched via Fast2SMS SMS to {$phone}.",
                    'response' => $smsData,
                ];
            }

            $errDetail = $whatsappError ?: $smsResponse->body();
            return [
                'success'  => false,
                'message'  => 'Fast2SMS error: ' . $errDetail . ($this->whatsappMessageId === '' ? ' (Tip: set FAST2SMS_WHATSAPP_MESSAGE_ID in .env for WhatsApp templates, or enable Quick SMS route in Fast2SMS.)' : ''),
                'response' => $smsData ?? null,
            ];
        } catch (\Throwable $e) {
            Log::error('Fast2SMS Dispatch Exception: ' . $e->getMessage());
            return [
                'success'  => false,
                'message'  => 'Fast2SMS connection error: ' . $e->getMessage(),
                'response' => null,
            ];
        }
    }

    /**
     * Send Tax Invoice via Fast2SMS WhatsApp.
     */
    public function sendInvoiceWhatsApp(Business $business, Invoice $invoice, string $mobile, ?string $pdfUrl = null): array
    {
        $bizName    = $business->business_name;
        $docType    = $invoice->document_type_label ?? 'Tax Invoice';
        $docNo      = $invoice->document_number;
        $docDate    = $invoice->document_date ? \Carbon\Carbon::parse($invoice->document_date)->format('d-M-Y') : date('d-M-Y');
        $total      = number_format((float) $invoice->grand_total, 2);
        $dueAmount  = number_format((float) $invoice->balance_due, 2);
        $dueDate    = $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d-M-Y') : 'Due on Receipt';
        $clientName = $invoice->party?->name ?? 'Valued Customer';
        $pdfLink    = $pdfUrl ?: $invoice->getPublicPdfUrl();
        $payLink    = $invoice->getPublicPaymentUrl();

        $msg = "🧾 *TAX INVOICE FROM {$bizName}*\n\n"
             . "Dear *{$clientName}*,\n"
             . "Thank you for your business. Your invoice *{$docNo}* is ready.\n\n"
             . "▪ *Invoice No:* {$docNo}\n"
             . "▪ *Date:* {$docDate}\n"
             . "▪ *Total Amount:* ₹{$total}\n"
             . "▪ *Amount Due:* ₹{$dueAmount}\n"
             . "▪ *Due Date:* {$dueDate}\n\n";

        if ((float) $invoice->balance_due > 0) {
            $msg .= "💳 *Pay Online Now (UPI / Card / NetBanking):*\n{$payLink}\n\n";
        }
        if (!empty($business->upi_id)) {
            $msg .= "📲 *Pay via UPI:* {$business->upi_id}\n";
        }
        if (!empty($business->bank_account_number)) {
            $msg .= "🏦 *Bank:* {$business->bank_name} | *A/C:* {$business->bank_account_number} | *IFSC:* {$business->bank_ifsc_code}\n\n";
        }

        $msg .= "🔗 *Download Invoice PDF:*\n{$pdfLink}\n\n"
              . "Warm Regards,\n*{$bizName}*";

        $templateVars = [
            $clientName,
            $bizName,
            $docType,
            $docNo,
            $docDate,
            $total,
            $dueAmount,
            $pdfLink,
            $business->phone ?: '-',
            $business->email ?: '-',
        ];

        return $this->sendWhatsAppMessage($mobile, $msg, $pdfLink, $templateVars);
    }

    /**
     * Send Outstanding Payment Reminder via Fast2SMS WhatsApp.
     */
    public function sendPaymentReminderWhatsApp(
        Business $business,
        $party,
        float $amount,
        ?string $dueDate = null,
        ?string $invoiceNumber = null,
        ?string $pdfUrl = null
    ): array {
        $bizName    = $business->business_name;
        $clientName = is_object($party) ? ($party->name ?? 'Valued Client') : 'Valued Client';
        $mobile     = is_object($party) ? ($party->phone ?? '') : '';
        $formattedAmt = number_format($amount, 2);

        $msg = "⏰ *PAYMENT REMINDER — {$bizName}*\n\n"
             . "Dear *{$clientName}*,\n"
             . "This is a friendly reminder regarding your outstanding payment balance of *₹{$formattedAmt}*";

        if (!empty($invoiceNumber)) {
            $msg .= " against Invoice *{$invoiceNumber}*";
        }
        if (!empty($dueDate)) {
            $msg .= " (Due Date: *{$dueDate}*)";
        }
        $msg .= ".\n\n";

        if (!empty($business->upi_id)) {
            $msg .= "📲 *Instant UPI Payment:* {$business->upi_id}\n";
        }
        if (!empty($business->bank_account_number)) {
            $msg .= "🏦 *Bank Transfer:* {$business->bank_name} | A/C: {$business->bank_account_number} | IFSC: {$business->bank_ifsc_code}\n\n";
        }

        if (!empty($pdfUrl)) {
            $msg .= "📄 *View Invoice Statement:*\n{$pdfUrl}\n\n";
        }

        $msg .= "Please settle the balance at your earliest convenience. If already paid, kindly disregard this notice.\n\n"
              . "Thank you,\n*{$bizName}*";

        return $this->sendWhatsAppMessage($mobile, $msg, $pdfUrl);
    }

    /**
     * Send GST Filing Deadline Alert via Fast2SMS WhatsApp.
     */
    public function sendGstFilingReminderWhatsApp(string $mobile, string $businessName, string $returnType, string $dueDate): array
    {
        $msg = "🚨 *GST COMPLIANCE REMINDER — {$businessName}*\n\n"
             . "Reminder: The statutory filing deadline for *{$returnType}* is *{$dueDate}*.\n\n"
             . "▪ Please reconcile Outward Supplies & Inward ITC in TaxKrit ERP.\n"
             . "▪ Generate your GSTR JSON / Excel summary to avoid late fees & interest.\n\n"
             . "Login to TaxKrit: " . url('/login') . "\n\n"
             . "TaxKrit GST & Automated Compliance Desk";

        return $this->sendWhatsAppMessage($mobile, $msg);
    }

    /**
     * Send 6-digit Login OTP via Fast2SMS WhatsApp or SMS.
     */
    public function sendLoginOtp(string $mobile, string $otp, string $channel = 'whatsapp'): array
    {
        $phone = preg_replace('/[^0-9]/', '', $mobile);
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }
        if (strlen($phone) !== 10) {
            return ['success' => false, 'message' => 'Please enter a valid 10-digit mobile number.'];
        }

        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'Fast2SMS API key is not configured.'];
        }

        $otpText = "Your TaxKrit ERP login OTP is {$otp}. Valid for 5 minutes. Do not share this code.";

        if ($channel === 'whatsapp') {
            $otpTemplateId = (string) env('FAST2SMS_OTP_WHATSAPP_MESSAGE_ID', $this->whatsappMessageId);
            if ($otpTemplateId !== '') {
                try {
                    $waRes = Http::timeout(10)
                        ->withHeaders([
                            'authorization' => $this->apiKey,
                            'Content-Type'  => 'application/json',
                            'Accept'        => 'application/json',
                        ])
                        ->post($this->baseUrl . '/whatsapp', [
                            'message_id'       => $otpTemplateId,
                            'numbers'          => $phone,
                            'variables_values' => $otp,
                        ]);

                    $waData = $waRes->json();
                    if ($waRes->successful() && (($waData['return'] ?? false) === true)) {
                        return [
                            'success' => true,
                            'channel' => 'whatsapp',
                            'message' => "OTP sent to WhatsApp (+91 {$phone}).",
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning('Fast2SMS WhatsApp OTP fallback to SMS: ' . $e->getMessage());
                }
            }
        }

        try {
            $otpRes = Http::timeout(10)
                ->withHeaders([
                    'authorization' => $this->apiKey,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])
                ->post($this->baseUrl . '/bulkV2', [
                    'route'            => 'otp',
                    'variables_values' => $otp,
                    'numbers'          => $phone,
                ]);

            $otpData = $otpRes->json();
            if ($otpRes->successful() && (($otpData['return'] ?? false) === true)) {
                return [
                    'success' => true,
                    'channel' => 'sms',
                    'message' => "OTP sent via SMS to +91 {$phone}.",
                ];
            }

            $qRes = Http::timeout(10)
                ->withHeaders([
                    'authorization' => $this->apiKey,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])
                ->post($this->baseUrl . '/bulkV2', [
                    'route'   => 'q',
                    'message' => $otpText,
                    'numbers' => $phone,
                ]);

            $qData = $qRes->json();
            if ($qRes->successful() && (($qData['return'] ?? false) === true)) {
                return [
                    'success' => true,
                    'channel' => 'sms',
                    'message' => "OTP sent via SMS to +91 {$phone}.",
                ];
            }

            return [
                'success' => false,
                'message' => 'Fast2SMS OTP error: ' . ($qData['message'] ?? $otpData['message'] ?? $qRes->body()),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Fast2SMS connection error: ' . $e->getMessage()];
        }
    }
}
