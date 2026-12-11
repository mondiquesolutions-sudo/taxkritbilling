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
        // 1. CA Practice Staff & Article Assistant Task Management
        if (!Schema::hasTable('ca_tasks')) {
            Schema::create('ca_tasks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ca_user_id');
                $table->unsignedBigInteger('ca_client_id')->nullable();
                $table->string('title', 255);
                $table->string('category', 50)->default('gst_filing'); // gst_filing, tax_audit, income_tax, cma_report, roc_mca, general
                $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
                $table->enum('status', ['todo', 'in_progress', 'review', 'completed'])->default('todo');
                $table->string('assigned_to', 150)->nullable(); // Name of Article Assistant / Staff
                $table->date('due_date')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();

                $table->foreign('ca_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('ca_client_id')->references('id')->on('ca_clients')->onDelete('set null');
                $table->index(['ca_user_id', 'status']);
            });
        }

        // 2. ICAI UDIN (Unique Document Identification Number) Register
        if (!Schema::hasTable('ca_udins')) {
            Schema::create('ca_udins', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ca_user_id');
                $table->unsignedBigInteger('ca_client_id')->nullable();
                $table->string('udin_number', 30);
                $table->string('document_type', 100); // Tax Audit 44AB, GST Audit, Certificate, CMA Report, Balance Sheet
                $table->date('generated_date');
                $table->string('partner_name', 150)->nullable();
                $table->string('icai_reg_no', 30)->nullable();
                $table->string('status', 30)->default('active'); // active, revoked
                $table->text('document_description')->nullable();
                $table->timestamps();

                $table->foreign('ca_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('ca_client_id')->references('id')->on('ca_clients')->onDelete('set null');
                $table->index(['ca_user_id', 'udin_number']);
            });
        }

        // 3. CA Professional Fee Invoices & Retainerships
        if (!Schema::hasTable('ca_invoices')) {
            Schema::create('ca_invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ca_user_id');
                $table->unsignedBigInteger('ca_client_id')->nullable();
                $table->string('invoice_number', 50);
                $table->date('invoice_date');
                $table->date('due_date')->nullable();
                $table->string('service_category', 100); // Annual Audit, Monthly GST Retainership, ITR Filing, CMA Bank Advisory
                $table->decimal('subtotal', 15, 2)->default(0.00);
                $table->decimal('cgst_amount', 15, 2)->default(0.00);
                $table->decimal('sgst_amount', 15, 2)->default(0.00);
                $table->decimal('igst_amount', 15, 2)->default(0.00);
                $table->decimal('total_fee', 15, 2)->default(0.00);
                $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
                $table->decimal('paid_amount', 15, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('ca_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('ca_client_id')->references('id')->on('ca_clients')->onDelete('set null');
                $table->index(['ca_user_id', 'payment_status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ca_invoices');
        Schema::dropIfExists('ca_udins');
        Schema::dropIfExists('ca_tasks');
    }
};
