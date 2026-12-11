<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payroll_records')) {
            Schema::create('payroll_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('pay_month', 7)->index(); // YYYY-MM
                $table->unsignedSmallInteger('working_days')->default(26);
                $table->decimal('present_days', 5, 1)->default(26.0);
                $table->decimal('leave_days', 5, 1)->default(0.0);
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('hra', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('bonus', 12, 2)->default(0);
                $table->decimal('gross_salary', 12, 2)->default(0);
                $table->decimal('pf_deduction', 12, 2)->default(0);
                $table->decimal('esi_deduction', 12, 2)->default(0);
                $table->decimal('professional_tax', 12, 2)->default(0);
                $table->decimal('tds_deduction', 12, 2)->default(0);
                $table->decimal('advance_deduction', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('pending'); // pending, paid
                $table->string('payment_mode', 30)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'user_id', 'pay_month'], 'payroll_biz_user_month_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_records');
    }
};
