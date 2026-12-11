<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('business_bank_accounts')) {
            Schema::table('business_bank_accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('business_bank_accounts', 'account_type')) {
                    $table->string('account_type', 50)->default('Current Account')->after('account_name');
                }
                if (!Schema::hasColumn('business_bank_accounts', 'swift_code')) {
                    $table->string('swift_code', 30)->nullable()->after('ifsc_code');
                }
                if (!Schema::hasColumn('business_bank_accounts', 'opening_balance')) {
                    $table->decimal('opening_balance', 15, 2)->default(0)->after('upi_id');
                }
                if (!Schema::hasColumn('business_bank_accounts', 'notes')) {
                    $table->text('notes')->nullable()->after('is_active');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('business_bank_accounts')) {
            Schema::table('business_bank_accounts', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('business_bank_accounts', 'account_type')) $columns[] = 'account_type';
                if (Schema::hasColumn('business_bank_accounts', 'swift_code')) $columns[] = 'swift_code';
                if (Schema::hasColumn('business_bank_accounts', 'opening_balance')) $columns[] = 'opening_balance';
                if (Schema::hasColumn('business_bank_accounts', 'notes')) $columns[] = 'notes';
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
