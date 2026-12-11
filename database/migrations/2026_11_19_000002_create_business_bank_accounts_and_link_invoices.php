<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('business_bank_accounts')) {
            Schema::create('business_bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->string('bank_name', 150);
                $table->string('account_name', 150);
                $table->string('account_number', 50);
                $table->string('ifsc_code', 20);
                $table->string('branch', 150)->nullable();
                $table->string('upi_id', 100)->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('invoices') && !Schema::hasColumn('invoices', 'bank_account_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreignId('bank_account_id')
                    ->nullable()
                    ->after('branch_id')
                    ->constrained('business_bank_accounts')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'bank_account_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropForeign(['bank_account_id']);
                $table->dropColumn('bank_account_id');
            });
        }

        Schema::dropIfExists('business_bank_accounts');
    }
};
