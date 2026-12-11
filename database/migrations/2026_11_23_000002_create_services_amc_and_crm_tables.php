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
        // 1. Services Catalog Table
        if (!Schema::hasTable('business_services')) {
            Schema::create('business_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->string('service_name', 200);
                $table->string('service_code', 50)->nullable();
                $table->string('sac_code', 20)->default('9987');
                $table->string('category', 100)->default('Maintenance');
                $table->string('billing_type', 50)->default('one_time'); // one_time, monthly, quarterly, annually, amc
                $table->decimal('price', 15, 2)->default(0.00);
                $table->decimal('gst_rate', 5, 2)->default(18.00);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['business_id', 'is_active']);
                $table->index('sac_code');
            });
        }

        // 2. AMC Contracts Table
        if (!Schema::hasTable('amc_contracts')) {
            Schema::create('amc_contracts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('party_id')->nullable()->constrained('parties')->onDelete('set null');
                $table->string('contract_number', 50);
                $table->string('title', 200);
                $table->string('contract_type', 100)->default('Comprehensive'); // Comprehensive, Non-Comprehensive, Preventive, Labor Only
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('contract_value', 15, 2)->default(0.00);
                $table->decimal('tax_amount', 15, 2)->default(0.00);
                $table->decimal('total_amount', 15, 2)->default(0.00);
                $table->string('payment_status', 30)->default('unpaid'); // paid, partial, unpaid
                $table->string('billing_frequency', 50)->default('Annually'); // Annually, Half-Yearly, Quarterly, Monthly
                $table->integer('visits_per_year')->default(4);
                $table->integer('visits_completed')->default(0);
                $table->string('status', 30)->default('active'); // active, expiring_soon, expired, renewed, cancelled
                $table->text('terms_and_conditions')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'status']);
                $table->index('end_date');
            });
        }

        // 3. Service Visits & Tickets Table
        if (!Schema::hasTable('service_visits')) {
            Schema::create('service_visits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('amc_contract_id')->nullable()->constrained('amc_contracts')->onDelete('cascade');
                $table->foreignId('party_id')->nullable()->constrained('parties')->onDelete('set null');
                $table->string('ticket_number', 50);
                $table->date('service_date');
                $table->string('visit_type', 50)->default('routine_amc'); // routine_amc, breakdown, installation, audit
                $table->string('assigned_technician', 150)->nullable();
                $table->text('issue_description')->nullable();
                $table->text('resolution_notes')->nullable();
                $table->string('status', 30)->default('scheduled'); // scheduled, in_progress, completed, cancelled
                $table->decimal('cost', 15, 2)->default(0.00);
                $table->timestamps();

                $table->index(['business_id', 'status']);
                $table->index('service_date');
            });
        }

        // 4. CRM Leads Table
        if (!Schema::hasTable('crm_leads')) {
            Schema::create('crm_leads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('party_id')->nullable()->constrained('parties')->onDelete('set null');
                $table->string('lead_name', 150);
                $table->string('company_name', 200)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('lead_source', 100)->default('Direct'); // Website, Referral, Social Media, Cold Call, Exhibition, WhatsApp, Direct
                $table->string('stage', 50)->default('new'); // new, contacted, qualified, proposal, negotiation, won, lost
                $table->string('priority', 20)->default('warm'); // hot, warm, cold
                $table->decimal('estimated_value', 15, 2)->default(0.00);
                $table->date('expected_close_date')->nullable();
                $table->string('assigned_to', 150)->nullable();
                $table->text('notes')->nullable();
                $table->string('lost_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['business_id', 'stage']);
                $table->index(['business_id', 'priority']);
            });
        }

        // 5. CRM Activities & Follow-ups Table
        if (!Schema::hasTable('crm_activities')) {
            Schema::create('crm_activities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('crm_lead_id')->constrained('crm_leads')->onDelete('cascade');
                $table->string('activity_type', 50); // call, meeting, email, note, whatsapp, follow_up
                $table->string('subject', 200);
                $table->text('description')->nullable();
                $table->dateTime('due_date')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->string('status', 30)->default('pending'); // pending, completed
                $table->string('created_by', 150)->nullable();
                $table->timestamps();

                $table->index(['business_id', 'crm_lead_id']);
                $table->index('due_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('service_visits');
        Schema::dropIfExists('amc_contracts');
        Schema::dropIfExists('business_services');
    }
};
