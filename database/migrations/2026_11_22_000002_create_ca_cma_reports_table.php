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
        if (!Schema::hasTable('ca_cma_reports')) {
            Schema::create('ca_cma_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ca_user_id');
                $table->unsignedBigInteger('ca_client_id')->nullable();
                $table->string('company_name', 200);
                $table->string('constitution', 100)->default('Company');
                $table->decimal('proposed_wc_limit', 15, 2)->default(0.00);
                $table->string('currency_unit', 30)->default('Rs. in Lacs');
                $table->json('years_json')->nullable();
                $table->longText('data_json')->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('status', 30)->default('active');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('ca_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('ca_client_id')->references('id')->on('ca_clients')->onDelete('set null');
                $table->index(['ca_user_id', 'company_name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ca_cma_reports');
    }
};
