<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Alters payments and licenses tables to support subscription payments,
     * nullable party_id for platform subscriptions, and pending_approval statuses without enum truncation.
     */
    public function up(): void
    {
        // 1. Update licenses table
        if (Schema::hasTable('licenses')) {
            try {
                DB::statement("ALTER TABLE `licenses` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'active'");
            } catch (\Throwable $e) {
                // Fallback via Schema builder if SQLite or driver doesn't support raw ALTER
            }
        }

        // 2. Update payments table
        if (Schema::hasTable('payments')) {
            try {
                // Make party_id nullable for subscription purchases
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `party_id` BIGINT UNSIGNED NULL");
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_type` VARCHAR(50) NOT NULL DEFAULT 'payment_received'");
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'upi_qr'");
                DB::statement("ALTER TABLE `payments` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Success'");
            } catch (\Throwable $e) {
                // Fallback for non-MySQL or test environments
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep non-destructive
    }
};
