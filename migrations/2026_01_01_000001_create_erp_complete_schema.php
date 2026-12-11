<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /**
     * Run the migrations by executing the comprehensive ERP schema.sql.
     */
    public function up(): void
    {
        $sqlPath = database_path('schema.sql');
        if (File::exists($sqlPath)) {
            DB::unprepared(File::get($sqlPath));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        $tables = [
            'gst_return_filings',
            'journal_entry_lines',
            'journal_entries',
            'accounts',
            'payments',
            'payment_gateway_configs',
            'invoice_items',
            'invoices',
            'stock_movements',
            'product_unit_conversions',
            'products',
            'units',
            'product_groups',
            'parties',
            'users',
            'licenses',
            'businesses',
            'subscription_plans',
        ];
        foreach ($tables as $table) {
            DB::statement("DROP TABLE IF EXISTS `{$table}`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }
};
