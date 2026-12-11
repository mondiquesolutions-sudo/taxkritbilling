<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('communication_configs')) {
            Schema::create('communication_configs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->nullable()->index();
                $table->string('mail_mailer', 50)->default('smtp');
                $table->string('mail_host', 191)->nullable()->default('smtp.gmail.com');
                $table->integer('mail_port')->default(587);
                $table->string('mail_username', 191)->nullable();
                $table->string('mail_password', 255)->nullable();
                $table->string('mail_encryption', 20)->nullable()->default('tls');
                $table->string('mail_from_address', 150)->nullable()->default('care.mondique@gmail.com');
                $table->string('mail_from_name', 150)->nullable()->default('TaxKrit GST & License Desk');
                $table->string('mail_reply_to_address', 150)->nullable();
                $table->string('mail_cc_admin_address', 150)->nullable();
                $table->boolean('mail_enabled')->default(true);
                $table->boolean('mail_send_on_license_issue')->default(true);
                $table->boolean('mail_send_on_invoice')->default(true);
                $table->text('mail_footer_signature')->nullable();

                // Gupshup WhatsApp Integration
                $table->string('gupshup_api_key', 255)->nullable();
                $table->string('gupshup_app_name', 100)->nullable();
                $table->string('gupshup_source_number', 50)->nullable();
                $table->boolean('gupshup_enabled')->default(false);

                // gstinapi.in Integration
                $table->string('gstinapi_key', 255)->nullable();
                $table->boolean('gstinapi_enabled')->default(false);

                // AI Reminder Agent
                $table->boolean('ai_reminder_enabled')->default(true);
                $table->boolean('ai_reminder_whatsapp')->default(true);
                $table->boolean('ai_reminder_email')->default(true);

                // Google OAuth Sign-in & Sign-up
                $table->string('google_client_id', 255)->nullable();
                $table->string('google_client_secret', 255)->nullable();
                $table->boolean('google_auth_enabled')->default(true);

                $table->timestamps();
            });
        }

        if (!Schema::hasTable('notification_logs')) {
            Schema::create('notification_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->nullable()->index();
                $table->string('channel', 50)->default('email');
                $table->string('recipient', 150);
                $table->string('template_or_event', 200)->nullable();
                $table->text('message_payload')->nullable();
                $table->json('provider_response')->nullable();
                $table->string('status', 50)->default('sent');
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('communication_configs');
    }
};
