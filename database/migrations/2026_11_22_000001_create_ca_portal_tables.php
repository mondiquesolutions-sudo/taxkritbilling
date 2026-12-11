<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. CA Clients Table
        if (!Schema::hasTable('ca_clients')) {
            Schema::create('ca_clients', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ca_user_id');
                $table->unsignedBigInteger('linked_business_id')->nullable();
                $table->string('client_name', 150);
                $table->string('trade_name', 150)->nullable();
                $table->string('contact_person', 100)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('phone', 25)->nullable();
                $table->string('gstin', 20)->nullable();
                $table->string('pan_number', 15)->nullable();
                $table->string('business_type', 50)->default('proprietorship');
                $table->decimal('annual_turnover', 15, 2)->default(0.00);
                $table->string('state_code', 10)->nullable();
                $table->string('state_name', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->text('address')->nullable();
                $table->enum('filing_frequency', ['monthly', 'quarterly', 'yearly'])->default('monthly');
                $table->enum('gstr1_status', ['pending', 'filed', 'overdue'])->default('pending');
                $table->enum('gstr3b_status', ['pending', 'filed', 'overdue'])->default('pending');
                $table->boolean('tax_audit_required')->default(false);
                $table->enum('status', ['active', 'inactive', 'on_hold'])->default('active');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('ca_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('linked_business_id')->references('id')->on('businesses')->onDelete('set null');
                $table->index(['ca_user_id', 'status']);
                $table->index('gstin');
            });
        }

        // 2. CA AI Documents Table
        if (!Schema::hasTable('ca_documents')) {
            Schema::create('ca_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ca_user_id');
                $table->unsignedBigInteger('ca_client_id')->nullable();
                $table->string('document_name', 255);
                $table->string('document_type', 50)->default('tax_invoice'); // tax_invoice, purchase_bill, bank_statement, form_26as, gstr_summary, balance_sheet
                $table->string('file_path', 255)->nullable();
                $table->bigInteger('file_size')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->longText('extracted_data')->nullable();
                $table->longText('analysis_result')->nullable();
                $table->string('risk_level', 30)->default('low'); // low, medium, high, verified
                $table->string('ai_provider_used', 50)->default('local_rule_engine');
                $table->string('status', 30)->default('processed'); // pending, processed, flagged, verified
                $table->timestamps();

                $table->foreign('ca_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('ca_client_id')->references('id')->on('ca_clients')->onDelete('set null');
                $table->index(['ca_user_id', 'ca_client_id']);
                $table->index('document_type');
            });
        }

        // 3. Seed Default CA Subscription Plans if not already present
        $now = now();
        $plans = [
            [
                'code' => 'CA_STARTER',
                'name' => 'CA Practice Starter',
                'description' => 'For individual Chartered Accountants & tax practitioners managing up to 25 clients.',
                'price_monthly' => 999.00,
                'price_3_months' => 2799.00,
                'price_6_months' => 5299.00,
                'price_yearly' => 9999.00,
                'duration_days' => 365,
                'max_users' => 2,
                'max_invoices_per_month' => 500,
                'max_products' => 2000,
                'web_access' => true,
                'android_app_access' => true,
                'multi_payment_gateway' => true,
                'gst_reports_enabled' => true,
                'features_json' => json_encode([
                    'max_clients' => 25,
                    'ai_scans_per_month' => 100,
                    'gst_reconciliation' => true,
                    'client_vault' => true,
                    'multi_staff' => 2,
                    'priority_audit' => false,
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'CA_PRO',
                'name' => 'CA Firm Professional',
                'description' => 'For growing CA firms & audit practices managing up to 100 active business clients.',
                'price_monthly' => 2499.00,
                'price_3_months' => 6999.00,
                'price_6_months' => 12999.00,
                'price_yearly' => 24999.00,
                'duration_days' => 365,
                'max_users' => 5,
                'max_invoices_per_month' => 5000,
                'max_products' => 10000,
                'web_access' => true,
                'android_app_access' => true,
                'multi_payment_gateway' => true,
                'gst_reports_enabled' => true,
                'features_json' => json_encode([
                    'max_clients' => 100,
                    'ai_scans_per_month' => 1000,
                    'gst_reconciliation' => true,
                    'client_vault' => true,
                    'multi_staff' => 5,
                    'priority_audit' => true,
                    'article_assistants' => true,
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'CA_ENTERPRISE',
                'name' => 'CA Enterprise Firm',
                'description' => 'For large audit partnerships, multi-branch CA firms, and corporate tax consultancies.',
                'price_monthly' => 4999.00,
                'price_3_months' => 13999.00,
                'price_6_months' => 25999.00,
                'price_yearly' => 49999.00,
                'duration_days' => 365,
                'max_users' => 20,
                'max_invoices_per_month' => 50000,
                'max_products' => 50000,
                'web_access' => true,
                'android_app_access' => true,
                'multi_payment_gateway' => true,
                'gst_reports_enabled' => true,
                'features_json' => json_encode([
                    'max_clients' => 9999,
                    'ai_scans_per_month' => 9999,
                    'gst_reconciliation' => true,
                    'client_vault' => true,
                    'multi_staff' => 20,
                    'priority_audit' => true,
                    'article_assistants' => true,
                    'unlimited_scans' => true,
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($plans as $plan) {
            $existing = DB::table('subscription_plans')->where('code', $plan['code'])->first();
            if (!$existing) {
                DB::table('subscription_plans')->insert($plan);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ca_documents');
        Schema::dropIfExists('ca_clients');
    }
};
