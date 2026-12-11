<?php

namespace App\Console\Commands;

use App\Services\AiReminderAgentService;
use Illuminate\Console\Command;

class RunAiReminderAgent extends Command
{
    protected $signature = 'taxkrit:ai-reminders {--business= : Filter by Business ID}';
    protected $description = 'AI Reminder Agent: Checks 7-day upcoming, due today, 15-day overdue receivables & GST filing compliance deadlines';

    public function handle(AiReminderAgentService $agent): int
    {
        $this->info("Starting TaxKrit AI Reminder Agent...");

        $businessId = $this->option('business') ? (int) $this->option('business') : null;
        $stats = $agent->runAllReminders($businessId);

        $this->line("--------------------------------------------------");
        $this->info("Due in 7 Days:   " . $stats['due_in_7_days']);
        $this->info("Due Today:       " . $stats['due_today']);
        $this->info("15 Days Overdue: " . $stats['overdue_15_days']);
        $this->info("GST Alerts Sent: " . $stats['gst_alerts']);
        $this->info("Total Messages:  " . $stats['total_dispatched']);
        $this->line("--------------------------------------------------");

        $this->info("AI Reminder check completed successfully at " . $stats['checked_at']);
        return Command::SUCCESS;
    }
}
