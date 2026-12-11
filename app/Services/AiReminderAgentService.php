<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CommunicationConfig;
use App\Models\Invoice;
use App\Models\NotificationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * AI Automated Receivables & GST Compliance Reminder Agent
 * Proactively checks:
 *  - Invoices due in 7 days
 *  - Invoices due today
 *  - Invoices overdue by 15 days
 *  - GSTR-1 compliance deadline (11th) & GSTR-3B compliance deadline (20th)
 * Dispatches automated alerts via Gupshup WhatsApp & Transactional Email
 */
class AiReminderAgentService
{
    public function __construct(
        protected GupshupWhatsAppService $whatsAppService
    ) {}

    /**
     * Run all automated compliance and receivables reminder checks
     */
    public function runAllReminders(?int $businessId = null): array
    {
        $today = Carbon::today();
        $date7DaysOut = $today->copy()->addDays(7)->toDateString();
        $date15DaysAgo = $today->copy()->subDays(15)->toDateString();
        $todayStr = $today->toDateString();

        $query = Invoice::where('balance_due', '>', 0)
            ->where(function ($q) {
                $q->whereIn('payment_status', ['unpaid', 'partial'])
                  ->orWhere('payment_status', '!=', 'paid');
            })
            ->with(['party', 'business']);

        if ($businessId) {
            $query->where('business_id', $businessId);
        }

        $allInvoices = $query->get();

        $stats = [
            'checked_at'       => now()->toDateTimeString(),
            'due_in_7_days'    => 0,
            'due_today'        => 0,
            'overdue_15_days'  => 0,
            'gst_alerts'       => 0,
            'total_dispatched' => 0,
            'logs'             => [],
        ];

        // 1. Process 7-day upcoming due dates
        $dueIn7 = $allInvoices->filter(fn($inv) => $inv->due_date && $inv->due_date->toDateString() === $date7DaysOut);
        foreach ($dueIn7 as $invoice) {
            $this->dispatchReceivableReminder($invoice, 'due_in_7_days', $stats);
            $stats['due_in_7_days']++;
        }

        // 2. Process Due Today
        $dueToday = $allInvoices->filter(fn($inv) => $inv->due_date && $inv->due_date->toDateString() === $todayStr);
        foreach ($dueToday as $invoice) {
            $this->dispatchReceivableReminder($invoice, 'due_today', $stats);
            $stats['due_today']++;
        }

        // 3. Process 15-day overdue invoices
        $overdue15 = $allInvoices->filter(fn($inv) => $inv->due_date && $inv->due_date->toDateString() <= $date15DaysAgo);
        foreach ($overdue15 as $invoice) {
            $this->dispatchReceivableReminder($invoice, 'overdue_15_days', $stats);
            $stats['overdue_15_days']++;
        }

        // 4. Process GST Return Deadlines (GSTR-1 on 11th, GSTR-3B on 20th)
        $gstStats = $this->checkGstDeadlines($businessId);
        $stats['gst_alerts'] = $gstStats['sent'];
        $stats['total_dispatched'] += $stats['due_in_7_days'] + $stats['due_today'] + $stats['overdue_15_days'] + $stats['gst_alerts'];
        $stats['gst_details'] = $gstStats['details'];

        return $stats;
    }

    /**
     * Dispatch reminder for a single invoice across WhatsApp and Email
     */
    protected function dispatchReceivableReminder(Invoice $invoice, string $type, array &$stats): void
    {
        $party = $invoice->party;
        if (!$party) {
            return;
        }

        $commCfg = CommunicationConfig::first();
        $sendWhatsapp = $commCfg?->ai_reminder_whatsapp ?? true;
        $sendEmail    = $commCfg?->ai_reminder_email ?? true;

        $phone = $party->phone ?: $party->mobile;
        $email = $party->email;

        // WhatsApp Dispatch via Gupshup
        if ($sendWhatsapp && $phone) {
            $waRes = $this->whatsAppService->sendPaymentReminder($invoice, $type);
            $stats['logs'][] = [
                'type'      => $type,
                'channel'   => 'whatsapp',
                'recipient' => $phone,
                'invoice'   => $invoice->document_number,
                'status'    => $waRes['status'] ?? 'sent',
            ];
        }

        // Email Dispatch
        if ($sendEmail && $email) {
            $this->sendReminderEmail($invoice, $type, $email);
            $stats['logs'][] = [
                'type'      => $type,
                'channel'   => 'email',
                'recipient' => $email,
                'invoice'   => $invoice->document_number,
                'status'    => 'sent',
            ];
        }
    }

    /**
     * Send email reminder
     */
    protected function sendReminderEmail(Invoice $invoice, string $type, string $recipientEmail): void
    {
        try {
            $biz = $invoice->business ?? Business::find($invoice->business_id);
            $bizName = $biz?->business_name ?? 'TaxKrit GST ERP';
            $due = number_format($invoice->balance_due, 2);
            $dueDateStr = $invoice->due_date ? $invoice->due_date->format('d-M-Y') : 'immediately';

            $subject = match ($type) {
                'due_in_7_days'   => "Payment Reminder: 7 Days Remaining for Invoice #{$invoice->document_number}",
                'due_today'       => "Payment Due Today: Invoice #{$invoice->document_number} ({$bizName})",
                'overdue_15_days' => "URGENT OVERDUE NOTICE (15 Days): Invoice #{$invoice->document_number}",
                default           => "Payment Reminder for Invoice #{$invoice->document_number}",
            };

            $body = "Dear {$invoice->party?->name},\n\n"
                  . "This is an automated notification from {$bizName}.\n\n"
                  . "Invoice Number: {$invoice->document_number}\n"
                  . "Invoice Date: {$invoice->document_date?->format('d-M-Y')}\n"
                  . "Due Date: {$dueDateStr}\n"
                  . "Outstanding Balance: INR {$due}\n\n"
                  . "Please remit the balance due at your earliest convenience.\n"
                  . "Thank you,\n{$bizName} Accounts Team";

            $config = CommunicationConfig::first();
            if ($config && $config->mail_enabled) {
                Config::set('mail.default', $config->mail_mailer ?: 'smtp');
                Config::set('mail.mailers.smtp.host', $config->mail_host ?: 'smtp.gmail.com');
                Config::set('mail.mailers.smtp.port', $config->mail_port ?: 587);
                Config::set('mail.mailers.smtp.username', $config->mail_username);
                Config::set('mail.mailers.smtp.password', $config->mail_password);
                Config::set('mail.mailers.smtp.encryption', $config->mail_encryption ?: 'tls');
                $fromAddress = $config->mail_from_address ?: 'billing@taxkrit.com';
                $fromName    = $bizName;
                $replyTo     = trim((string) ($biz?->email ?: ''));

                Mail::raw($body, function ($msg) use ($recipientEmail, $subject, $fromAddress, $fromName, $replyTo) {
                    $msg->to($recipientEmail)
                        ->from($fromAddress, $fromName)
                        ->subject($subject);
                    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                        $msg->replyTo($replyTo, $fromName);
                    }
                });
            }

            NotificationLog::create([
                'business_id'       => $biz?->id,
                'channel'           => 'email',
                'recipient'         => $recipientEmail,
                'template_or_event' => $type,
                'message_payload'   => $body,
                'status'            => 'sent',
            ]);
        } catch (\Throwable $e) {
            Log::warning("AI Reminder email failed: " . $e->getMessage());
        }
    }

    /**
     * Check upcoming GST return filing deadlines (GSTR-1 by 11th, GSTR-3B by 20th)
     */
    public function checkGstDeadlines(?int $businessId = null): array
    {
        $today = Carbon::today();
        $dayOfMonth = (int) $today->format('j');
        $currentMonthName = $today->format('F Y');

        $deadlines = [
            'GSTR-1'  => [
                'day'         => 11,
                'description' => 'Outward Supplies & Sales Return',
                'alert_days'  => [7, 9, 10, 11],
            ],
            'GSTR-3B' => [
                'day'         => 20,
                'description' => 'Monthly Summary Return & Tax Settlement',
                'alert_days'  => [15, 18, 19, 20],
            ],
        ];

        $sentCount = 0;
        $details = [];

        $bizQuery = Business::where('is_active', true);
        if ($businessId) {
            $bizQuery->where('id', $businessId);
        }
        $businesses = $bizQuery->get();

        foreach ($deadlines as $returnCode => $meta) {
            $dueDay = $meta['day'];
            $deadlineDate = Carbon::create($today->year, $today->month, $dueDay)->format('d-M-Y');

            // Check if today matches any trigger window or force alert
            $isTriggerDay = in_array($dayOfMonth, $meta['alert_days'], true);

            foreach ($businesses as $biz) {
                $phone = $biz->phone ?: $biz->alternate_phone;
                $details[] = [
                    'return'       => $returnCode,
                    'business'     => $biz->business_name,
                    'deadline'     => $deadlineDate,
                    'is_active'    => $isTriggerDay,
                ];

                if ($isTriggerDay && $phone) {
                    $this->whatsAppService->sendGstDeadlineAlert(
                        $phone,
                        $biz->business_name,
                        "{$returnCode} ({$meta['description']})",
                        $deadlineDate,
                        $biz->id
                    );
                    $sentCount++;
                }
            }
        }

        return ['sent' => $sentCount, 'details' => $details];
    }
}
