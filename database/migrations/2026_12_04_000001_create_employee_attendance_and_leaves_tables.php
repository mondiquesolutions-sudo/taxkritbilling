<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_attendances')) {
            Schema::create('employee_attendances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('attendance_date')->index();
                $table->string('check_in_time', 10)->nullable();
                $table->string('check_out_time', 10)->nullable();
                $table->decimal('work_hours', 5, 2)->default(0);
                $table->string('status', 20)->default('present'); // present, absent, half_day, on_leave, holiday
                $table->string('approval_status', 20)->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('remarks', 500)->nullable();
                $table->string('admin_remarks', 500)->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'user_id', 'attendance_date'], 'emp_att_biz_user_date_unique');
            });
        }

        if (!Schema::hasTable('employee_leaves')) {
            Schema::create('employee_leaves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('leave_type', 30)->default('casual'); // casual, sick, earned, unpaid, other
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('total_days', 5, 1)->default(1.0);
                $table->string('reason', 500)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('admin_remarks', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_leaves');
        Schema::dropIfExists('employee_attendances');
    }
};
