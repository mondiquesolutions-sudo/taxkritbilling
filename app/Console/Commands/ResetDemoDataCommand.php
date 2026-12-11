<?php

namespace App\Console\Commands;

use App\Services\DemoDataResetService;
use Illuminate\Console\Command;

class ResetDemoDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:reset {--force : Force reset immediately regardless of elapsed time}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset the demo business environment back to original clean sample data (runs every 30 minutes)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');

        if (!$force && !DemoDataResetService::shouldReset()) {
            $status = DemoDataResetService::getResetStatus();
            $this->info("Demo data reset is not overdue yet. Remaining: {$status['remaining_minutes']} minutes.");
            return 0;
        }

        $this->info("Resetting Demo Business and Sample Data to original clean state...");
        $result = DemoDataResetService::resetDemoData();

        $this->info("SUCCESS: {$result['message']}");
        $this->info("Last Reset At: {$result['last_reset_at']}");
        $this->info("Next Reset At: {$result['next_reset_at']}");

        return 0;
    }
}
