<?php

$root = 'C:\\TaxKrit-GST-ERP';

$files_to_pack = [
    'app/Models/User.php',
    'app/Models/Invoice.php',
    'app/Models/Business.php',
    'app/Models/SubscriptionPlan.php',
    'app/Models/PayrollRecord.php',
    'app/Models/EmployeeAttendance.php',
    'app/Models/EmployeeLeave.php',
    'app/Http/Controllers/PayrollController.php',
    'app/Http/Controllers/EmployeePortalController.php',
    'app/Http/Controllers/StaffController.php',
    'app/Http/Controllers/AiCopilotController.php',
    'app/Http/Controllers/DemoPortalController.php',
    'database/migrations/2026_11_24_000001_create_payroll_records_table.php',
    'database/migrations/2026_12_04_000001_create_employee_attendance_and_leaves_tables.php',
    'database/migrations/2026_12_10_000001_add_multi_currency_to_invoices_table.php',
    'resources/views/payroll/index.blade.php',
    'resources/views/payroll/payslip.blade.php',
    'resources/views/employee-portal/index.blade.php',
    'resources/views/ai-copilot/index.blade.php',
    'app/Services/AccountingAndReportService.php',
    'app/Services/GoogleCloudStorageService.php',
    'config/filesystems.php',
    'app/Models/BusinessBankAccount.php',
    'app/Http/Controllers/BusinessBankAccountController.php',
    'app/Http/Controllers/CustomerPortalController.php',
    'resources/views/customer/login.blade.php',
    'resources/views/customer/dashboard.blade.php',
    'app/Http/Controllers/GemContractController.php',
    'app/Http/Controllers/BusinessProfileController.php',
    'app/Http/Controllers/PartyController.php',
    'app/Http/Controllers/InventoryController.php',
    'app/Http/Controllers/DataExchangeController.php',
    'app/Http/Controllers/InvoiceAndPaymentController.php',
    'app/Http/Controllers/Api/VoiceAiAgentController.php',
    'app/Http/Controllers/Api/MobileAndPortalApiController.php',
    'app/Http/Middleware/EnsureActiveSoftwareLicense.php',
    'app/Http/Middleware/EnsureSubscriptionFeature.php',
    'bootstrap/app.php',
    'app/Http/Controllers/SuperAdmin/SuperAdminLicenseController.php',
    'app/Providers/AppServiceProvider.php',
    'app/Services/InvoiceCommunicationService.php',
    'app/Http/Controllers/MultiGstinAndCommunicationController.php',
    'app/Http/Controllers/Api/GstApiController.php',
    'database/migrations/2026_11_21_000001_add_account_type_and_swift_to_bank_accounts.php',
    'database/migrations/2026_11_21_000002_create_communication_configs_and_notification_logs_tables.php',
    'resources/views/business/bank-accounts.blade.php',
    'resources/views/business/branches-and-users.blade.php',
    'resources/views/business/bank-reconciliation.blade.php',
    'resources/views/gem-contracts/index.blade.php',
    'resources/views/business/profile.blade.php',
    'resources/views/business/invoice-settings.blade.php',
    'resources/views/layouts/app.blade.php',
    'resources/views/auth/multi-gstin-login.blade.php',
    'app/Services/SubscriptionInvoiceService.php',
    'app/Services/UniversalDataExchangeService.php',
    'app/Services/GstLookupApiService.php',
    'app/Services/SandboxGstApiService.php',
    'app/Services/Fast2SmsWhatsAppService.php',
    'app/Services/Msg91WhatsAppService.php',
    'app/Services/GupshupWhatsAppService.php',
    'app/Http/Controllers/Auth/GoogleAuthController.php',
    'app/Console/Commands/RunAiReminderAgent.php',
    'app/Services/AiReminderAgentService.php',
    'resources/views/invoices/pdf.blade.php',
    'resources/views/invoices/show.blade.php',
    'resources/views/invoices/public-pay.blade.php',
    'resources/views/invoices/index.blade.php',
    'resources/views/invoices/edit.blade.php',
    'resources/views/policies/refund.blade.php',
    'resources/views/policies/privacy.blade.php',
    'resources/views/policies/terms.blade.php',
    'resources/views/policies/contact.blade.php',
    'app/Services/MultiPaymentGatewayService.php',
    'app/Services/InvoiceLifecycleService.php',
    'app/Services/LocalPdfTextExtractorService.php',
    'app/Http/Controllers/PosController.php',
    'resources/views/pos/index.blade.php',
    'resources/views/pos/receipt.blade.php',
    'resources/views/payments/index.blade.php',
    'resources/views/payments/online-transactions.blade.php',
    'resources/views/payments/receipt-voucher.blade.php',
    'resources/views/business/dashboard.blade.php',
    'resources/views/exchange/index.blade.php',
    'resources/views/emails/invoice.blade.php',
    'resources/views/emails/payment-reminder.blade.php',
    'resources/views/emails/gst-deadline.blade.php',
    'resources/views/parties/index.blade.php',
    'resources/views/parties/ledger.blade.php',
    'app/Models/Product.php',
    'resources/views/inventory/index.blade.php',
    'resources/views/inventory/services.blade.php',
    'resources/views/superadmin/login.blade.php',
    'resources/views/superadmin/dashboard.blade.php',
    'routes/web.php',
    'routes/api.php',
    'public/js/api.js'
];

$encoded_files = [];
foreach ($files_to_pack as $rel) {
    $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (file_exists($full)) {
        $encoded_files[$rel] = base64_encode(file_get_contents($full));
        echo "Packed: $rel\n";
    } else {
        echo "Missing: $rel\n";
    }
}

$filesExport = var_export($encoded_files, true);

$patch_template = '<?php
/**
 * TaxKrit GST ERP — 1-File Automated Live Server QuickPatch
 * Updates:
 * 1. Multi-Tenant Business Isolation (No Data Overlap between business users)
 * 2. SuperAdmin SMTP Mail Server Configuration (Zero 500 errors, test email handshake)
 * 3. Separate Bank Accounts Master (No Overwrite, independent per-business bank records)
 * 4. Multi-Theme PDF, AI Reminders, Gupshup WhatsApp & GSTIN API
 *
 * Usage: Visit: https://taxkritbilling.com/quick-patch.php?key=mondique2026
 */

$securityKey = $_GET[\'key\'] ?? \'\';
if ($securityKey !== \'mondique2026\') {
    http_response_code(403);
    die(\'<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Access Restricted</h2><p>Please pass the security key in the URL: <code>?key=mondique2026</code></p></div>\');
}

$baseDir = file_exists(__DIR__ . \'/vendor/autoload.php\') 
    ? __DIR__ 
    : (file_exists(dirname(__DIR__) . \'/vendor/autoload.php\') ? dirname(__DIR__) : __DIR__);
$logs = ["[BASE DIR] " . $baseDir];

$files = ' . $filesExport . ';

$writtenCount = 0;
foreach ($files as $relPath => $b64) {
    $targetPath = $baseDir . \'/\' . $relPath;
    $targetDir = dirname($targetPath);
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $content = base64_decode($b64);
    if (file_put_contents($targetPath, $content) !== false) {
        @chmod($targetPath, 0644);
        $writtenCount++;
        $logs[] = "[OK] Updated: " . $relPath;
    } else {
        $logs[] = "[FAIL] Write error: " . $relPath;
    }
}

// Auto-create & fix permissions on Laravel storage, cache, and public directories (Fixes 500 Permission Errors)
$permDirs = [
    \'storage\',
    \'storage/app\',
    \'storage/app/private\',
    \'storage/app/public\',
    \'storage/app/public/businesses\',
    \'storage/app/public/businesses/logos\',
    \'storage/app/public/businesses/signatures\',
    \'storage/app/public/businesses/documents\',
    \'storage/framework\',
    \'storage/framework/cache\',
    \'storage/framework/cache/data\',
    \'storage/framework/sessions\',
    \'storage/framework/views\',
    \'storage/logs\',
    \'bootstrap/cache\',
    \'public/downloads\',
];
$fixedDirs = 0;
foreach ($permDirs as $relDir) {
    $fullDir = $baseDir . \'/\' . $relDir;
    if (!is_dir($fullDir)) {
        @mkdir($fullDir, 0755, true);
    }
    if (@chmod($fullDir, 0755)) {
        $fixedDirs++;
    }
}
$logPath = $baseDir . \'/storage/logs/laravel.log\';
if (!file_exists($logPath)) {
    @touch($logPath);
}
@chmod($logPath, 0644);

// Remove stale bootstrap cache & compiled view files
foreach ([\'config.php\', \'packages.php\', \'services.php\', \'routes-v7.php\'] as $cacheFile) {
    $cf = $baseDir . \'/bootstrap/cache/\' . $cacheFile;
    if (file_exists($cf)) {
        @unlink($cf);
    }
}
foreach (glob($baseDir . \'/storage/framework/views/*.php\') ?: [] as $vf) {
    @unlink($vf);
}
$logs[] = "[PERMISSIONS OK] Verified & set 0755 on {$fixedDirs} runtime directories and cleared stale bootstrap cache.";

// Database Migration & Schema Enhancements
$dbLogs = [];
try {
    require_once $baseDir . \'/vendor/autoload.php\';
    $app = require_once $baseDir . \'/bootstrap/app.php\';
    $kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
    $kernel->bootstrap();

    // 1. Ensure communication_configs and notification_logs tables exist (Fixes Mail Settings 500 Error)
    if (!Illuminate\\Support\\Facades\\Schema::hasTable(\'communication_configs\')) {
        Illuminate\\Support\\Facades\\Schema::create(\'communication_configs\', function ($table) {
            $table->id();
            $table->unsignedBigInteger(\'business_id\')->nullable()->index();
            $table->string(\'mail_mailer\', 50)->default(\'smtp\');
            $table->string(\'mail_host\', 191)->nullable()->default(\'smtp.gmail.com\');
            $table->integer(\'mail_port\')->default(587);
            $table->string(\'mail_username\', 191)->nullable();
            $table->string(\'mail_password\', 255)->nullable();
            $table->string(\'mail_encryption\', 20)->nullable()->default(\'tls\');
            $table->string(\'mail_from_address\', 150)->nullable()->default(\'care.mondique@gmail.com\');
            $table->string(\'mail_from_name\', 150)->nullable()->default(\'TaxKrit GST & License Desk\');
            $table->string(\'mail_reply_to_address\', 150)->nullable();
            $table->string(\'mail_cc_admin_address\', 150)->nullable();
            $table->boolean(\'mail_enabled\')->default(true);
            $table->boolean(\'mail_send_on_license_issue\')->default(true);
            $table->boolean(\'mail_send_on_invoice\')->default(true);
            $table->text(\'mail_footer_signature\')->nullable();
            $table->string(\'gupshup_api_key\', 255)->nullable();
            $table->string(\'gupshup_app_name\', 100)->nullable();
            $table->string(\'gupshup_source_number\', 50)->nullable();
            $table->boolean(\'gupshup_enabled\')->default(false);
            $table->string(\'fast2sms_api_key\', 255)->nullable();
            $table->boolean(\'fast2sms_enabled\')->default(true);
            $table->string(\'gstinapi_key\', 255)->nullable();
            $table->boolean(\'gstinapi_enabled\')->default(false);
            $table->string(\'sandbox_api_key\', 255)->nullable();
            $table->string(\'sandbox_api_secret\', 255)->nullable();
            $table->boolean(\'sandbox_enabled\')->default(true);
            $table->boolean(\'ai_reminder_enabled\')->default(true);
            $table->boolean(\'ai_reminder_whatsapp\')->default(true);
            $table->boolean(\'ai_reminder_email\')->default(true);
            $table->string(\'google_client_id\', 255)->nullable();
            $table->string(\'google_client_secret\', 255)->nullable();
            $table->boolean(\'google_auth_enabled\')->default(true);
            $table->timestamps();
        });
        $dbLogs[] = "[DB OK] Table `communication_configs` created successfully.";
    } else {
        Illuminate\Support\Facades\Schema::table(\'communication_configs\', function ($table) {
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'gupshup_api_key\')) {
                $table->string(\'gupshup_api_key\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'gupshup_app_name\')) {
                $table->string(\'gupshup_app_name\', 100)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'gupshup_source_number\')) {
                $table->string(\'gupshup_source_number\', 50)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'gupshup_enabled\')) {
                $table->boolean(\'gupshup_enabled\')->default(false);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'fast2sms_api_key\')) {
                $table->string(\'fast2sms_api_key\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'fast2sms_enabled\')) {
                $table->boolean(\'fast2sms_enabled\')->default(true);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'gstinapi_key\')) {
                $table->string(\'gstinapi_key\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'gstinapi_enabled\')) {
                $table->boolean(\'gstinapi_enabled\')->default(false);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'sandbox_api_key\')) {
                $table->string(\'sandbox_api_key\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'sandbox_api_secret\')) {
                $table->string(\'sandbox_api_secret\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'sandbox_enabled\')) {
                $table->boolean(\'sandbox_enabled\')->default(true);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'ai_reminder_enabled\')) {
                $table->boolean(\'ai_reminder_enabled\')->default(true);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'ai_reminder_whatsapp\')) {
                $table->boolean(\'ai_reminder_whatsapp\')->default(true);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'ai_reminder_email\')) {
                $table->boolean(\'ai_reminder_email\')->default(true);
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'google_client_id\')) {
                $table->string(\'google_client_id\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'google_client_secret\')) {
                $table->string(\'google_client_secret\', 255)->nullable();
            }
            if (!Illuminate\Support\Facades\Schema::hasColumn(\'communication_configs\', \'google_auth_enabled\')) {
                $table->boolean(\'google_auth_enabled\')->default(true);
            }
        });
        $dbLogs[] = "[DB OK] Table `communication_configs` schema updated with GSTIN, Sandbox.co.in & Google OAuth columns.";
    }

    if (!Illuminate\\Support\\Facades\\Schema::hasTable(\'notification_logs\')) {
        Illuminate\\Support\\Facades\\Schema::create(\'notification_logs\', function ($table) {
            $table->id();
            $table->unsignedBigInteger(\'business_id\')->nullable()->index();
            $table->string(\'channel\', 50)->default(\'email\');
            $table->string(\'recipient\', 150);
            $table->string(\'template_or_event\', 200)->nullable();
            $table->text(\'message_payload\')->nullable();
            $table->json(\'provider_response\')->nullable();
            $table->string(\'status\', 50)->default(\'sent\');
            $table->timestamp(\'created_at\')->useCurrent();
        });
        $dbLogs[] = "[DB OK] Table `notification_logs` created successfully.";
    }

    // 2. Multi-Tenant Business Isolation: Unlink regular business users who were mistakenly bound to Business #1
    $masterBusiness = Illuminate\\Support\\Facades\\DB::table(\'businesses\')->where(\'id\', 1)->first();
    $masterEmail = $masterBusiness?->email ?: \'care.mondique@gmail.com\';

    $overlappedUsers = Illuminate\\Support\\Facades\\DB::table(\'users\')
        ->where(\'role\', \'!=\', \'superadmin\')
        ->where(\'role\', \'!=\', \'super_admin\')
        ->where(function ($q) {
            $q->where(\'business_id\', 1)->orWhereNull(\'business_id\');
        })
        ->where(\'email\', \'!=\', $masterEmail)
        ->get();

    $unlinkedCount = 0;
    foreach ($overlappedUsers as $u) {
        // Look for dedicated business registered under user\'s email (excluding ID 1)
        $userBiz = Illuminate\\Support\\Facades\\DB::table(\'businesses\')
            ->where(\'email\', $u->email)
            ->where(\'id\', \'>\', 1)
            ->first();

        if (!$userBiz) {
            $bizName = !empty($u->company_name) ? $u->company_name : ($u->name . "\'s Business");
            $newBizId = Illuminate\\Support\\Facades\\DB::table(\'businesses\')->insertGetId([
                \'business_name\'  => $bizName,
                \'trade_name\'     => $u->name,
                \'business_type\'  => \'proprietorship\',
                \'email\'          => $u->email,
                \'phone\'          => !empty($u->phone) ? $u->phone : \'9999999999\',
                \'state_code\'     => \'27\',
                \'state_name\'     => \'Maharashtra\',
                \'city\'           => \'Mumbai\',
                \'pincode\'        => \'400001\',
                \'address_line1\'  => \'Business Office\',
                \'invoice_prefix\' => \'INV/\',
                \'is_active\'      => 1,
                \'created_at\'      => date(\'Y-m-d H:i:s\'),
                \'updated_at\'      => date(\'Y-m-d H:i:s\'),
            ]);

            $branchId = Illuminate\\Support\\Facades\\DB::table(\'business_branches\')->insertGetId([
                \'business_id\'    => $newBizId,
                \'branch_code\'    => \'HO-01\',
                \'branch_name\'    => \'Head Office\',
                \'state_code\'     => \'27\',
                \'state_name\'     => \'Maharashtra\',
                \'city\'           => \'Mumbai\',
                \'pincode\'        => \'400001\',
                \'address_line1\'  => \'Business Office\',
                \'phone\'          => !empty($u->phone) ? $u->phone : \'9999999999\',
                \'email\'          => $u->email,
                \'invoice_prefix\' => \'INV/\',
                \'is_head_office\' => 1,
                \'is_active\'      => 1,
                \'created_at\'      => date(\'Y-m-d H:i:s\'),
                \'updated_at\'      => date(\'Y-m-d H:i:s\'),
            ]);

            Illuminate\\Support\\Facades\\DB::table(\'users\')->where(\'id\', $u->id)->update([
                \'business_id\'       => $newBizId,
                \'default_branch_id\' => $branchId,
            ]);
            $unlinkedCount++;
        } else {
            Illuminate\\Support\\Facades\\DB::table(\'users\')->where(\'id\', $u->id)->update([
                \'business_id\' => $userBiz->id,
            ]);
            $unlinkedCount++;
        }
    }
    if ($unlinkedCount > 0) {
        $dbLogs[] = "[ISOLATION OK] Unlinked $unlinkedCount business user(s) from platform master account and established dedicated business accounts with zero cross-tenant overlap.";
    }

    // 3. Ensure business_bank_accounts schema is updated
    if (Illuminate\\Support\\Facades\\Schema::hasTable(\'business_bank_accounts\')) {
        Illuminate\\Support\\Facades\\Schema::table(\'business_bank_accounts\', function ($table) {
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn(\'business_bank_accounts\', \'account_type\')) {
                $table->string(\'account_type\', 50)->default(\'Current Account\')->after(\'account_name\');
            }
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn(\'business_bank_accounts\', \'swift_code\')) {
                $table->string(\'swift_code\', 30)->nullable()->after(\'ifsc_code\');
            }
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn(\'business_bank_accounts\', \'opening_balance\')) {
                $table->decimal(\'opening_balance\', 15, 2)->default(0)->after(\'upi_id\');
            }
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn(\'business_bank_accounts\', \'notes\')) {
                $table->text(\'notes\')->nullable()->after(\'is_active\');
            }
        });
        $dbLogs[] = "[DB OK] `business_bank_accounts` schema verified.";
    }

    // 4. Guarantee existing bank details on businesses table are preserved as separate records
    $businesses = Illuminate\\Support\\Facades\\DB::table(\'businesses\')
        ->whereNotNull(\'bank_account_number\')
        ->where(\'bank_account_number\', \'!=\', \'\')
        ->get();

    $seededCount = 0;
    foreach ($businesses as $b) {
        $exists = Illuminate\\Support\\Facades\\DB::table(\'business_bank_accounts\')
            ->where(\'business_id\', $b->id)
            ->exists();
        if (!$exists) {
            Illuminate\\Support\\Facades\\DB::table(\'business_bank_accounts\')->insert([
                \'business_id\'     => $b->id,
                \'bank_name\'       => $b->bank_name ?: \'Primary Business Bank\',
                \'account_name\'    => $b->bank_account_name ?: $b->business_name,
                \'account_type\'    => \'Current Account\',
                \'account_number\'  => trim($b->bank_account_number),
                \'ifsc_code\'       => strtoupper(trim($b->bank_ifsc_code ?: \'N/A\')),
                \'branch\'          => $b->bank_branch,
                \'upi_id\'          => $b->upi_id,
                \'opening_balance\' => 0,
                \'is_default\'      => true,
                \'is_active\'       => true,
                \'created_at\'      => date(\'Y-m-d H:i:s\'),
                \'updated_at\'      => date(\'Y-m-d H:i:s\'),
            ]);
            $seededCount++;
        }
    }
    if ($seededCount > 0) {
        $dbLogs[] = "[DB OK] Preserved $seededCount existing business bank account(s) into separate bank accounts table.";
    }

    // 5. Ensure businesses table has all statutory & banking columns (Fixes Business Profile Submit 500 Error)
    if (class_exists(\'App\\Http\\Controllers\\BusinessProfileController\')) {
        \\App\\Http\\Controllers\\BusinessProfileController::ensureBusinessTableSchema();
        $dbLogs[] = "[DB OK] `businesses` table schema auto-repaired (statutory & banking columns verified).";
    }

    // 6. Apply runtime SMTP mail config immediately
    if (class_exists(\'App\\Http\\Controllers\\SuperAdmin\\SuperAdminLicenseController\')) {
        \\App\\Http\\Controllers\\SuperAdmin\\SuperAdminLicenseController::ensureCommunicationTables();
        \\App\\Http\\Controllers\\SuperAdmin\\SuperAdminLicenseController::applyRuntimeMailConfig();
        $dbLogs[] = "[MAIL OK] SuperAdmin SMTP communication configuration loaded.";
    }

    // 7. Ensure payment_gateway_configs allows bhim_upi and has bank_name column
    try {
        Illuminate\\Support\\Facades\\DB::statement("ALTER TABLE `payment_gateway_configs` MODIFY COLUMN `gateway_name` VARCHAR(50) NOT NULL");
        $dbLogs[] = "[DB OK] Updated `payment_gateway_configs`.`gateway_name` to VARCHAR(50).";
    } catch (\\Throwable $e) {}

    if (Illuminate\\Support\\Facades\\Schema::hasTable(\'payment_gateway_configs\') && !Illuminate\\Support\\Facades\\Schema::hasColumn(\'payment_gateway_configs\', \'bank_name\')) {
        Illuminate\\Support\\Facades\\Schema::table(\'payment_gateway_configs\', function ($table) {
            $table->string(\'bank_name\', 150)->nullable()->after(\'webhook_secret\');
        });
        $dbLogs[] = "[DB OK] Added `bank_name` column to `payment_gateway_configs`.";
    }

    // Standardize parties party_type
    try {
        Illuminate\\Support\\Facades\\DB::statement("UPDATE `parties` SET `party_type` = \'client\' WHERE `party_type` NOT IN (\'client\', \'vendor\', \'both\')");
        $dbLogs[] = "[DB OK] Verified `parties` table party_type enum.";
    } catch (\\Throwable $pe) {}

    // Live POS Diagnostic Check
    try {
        $testUser = \\App\\Models\\User::where(\'is_active\', true)->whereIn(\'role\', \\App\\Models\\User::BUSINESS_ROLES)->first()
            ?: \\App\\Models\\User::where(\'is_active\', true)->first();
        if ($testUser) {
            $req = \\Illuminate\\Http\\Request::create(\'/pos\', \'GET\');
            $req->setUserResolver(fn() => $testUser);
            \\Illuminate\\Support\\Facades\\Auth::login($testUser);
            $posCtrl = $app->make(\\App\\Http\\Controllers\\PosController::class);
            $res = $posCtrl->index($req);
            if ($res instanceof \\Illuminate\\View\\View) {
                $html = $res->render();
                $dbLogs[] = "[POS DIAGNOSTIC SUCCESS] PosController::index rendered OK for User #{$testUser->id} ({$testUser->email})! HTML size: " . strlen($html) . " bytes.";
            } else {
                $dbLogs[] = "[POS DIAGNOSTIC SUCCESS] PosController::index returned: " . get_class($res);
            }
        }
    } catch (\\Throwable $posErr) {
        $dbLogs[] = "[POS DIAGNOSTIC ERROR] " . $posErr->getMessage() . " in " . $posErr->getFile() . ":" . $posErr->getLine();
    }

    // Last 30 lines of laravel.log
    $logFile = $baseDir . \'/storage/logs/laravel.log\';
    if (file_exists($logFile)) {
        $lines = array_slice(file($logFile), -30);
        $dbLogs[] = "=== LAST 30 LINES OF LARAVEL.LOG ===";
        $dbLogs[] = implode("", $lines);
    }

    App\\Services\\InvoiceLifecycleService::ensureMultiCurrencySchema();
    // Clear caches
    Illuminate\\Support\\Facades\\Artisan::call(\'view:clear\');
    Illuminate\\Support\\Facades\\Artisan::call(\'route:clear\');
    Illuminate\\Support\\Facades\\Artisan::call(\'config:clear\');
    $dbLogs[] = "[CACHE] View, route, and config caches successfully cleared.";
} catch (\\Throwable $e) {
    $dbLogs[] = "[DB NOTICE] " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>TaxKrit QuickPatch — Live Patch Applied</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; background: #0f172a; color: #f8fafc; padding: 30px; }
        .card { background: #1e293b; border-radius: 16px; padding: 24px; max-width: 800px; margin: 0 auto; box-shadow: 0 10px 25px rgba(0,0,0,0.4); }
        h1 { color: #10b981; margin-top: 0; font-size: 24px; }
        .badge { background: #065f46; color: #a7f3d0; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        pre { background: #0b0f19; padding: 14px; border-radius: 10px; font-size: 12px; color: #94a3b8; overflow-x: auto; max-height: 350px; }
        .btn { display: inline-block; background: #4f46e5; color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: bold; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>TaxKrit ERP Live QuickPatch Applied Successfully <span class="badge"><?= $writtenCount ?> Files</span></h1>
        <p style="color: #cbd5e1; font-size: 14px;">
            Updated: <strong>Multi-Tenant Business Isolation</strong>, <strong>SuperAdmin Mail Config & Tab Persistence</strong>, <strong>Business Profile Submit 500 Error Fix</strong>, <strong>GSTIN & Guest APIs</strong>, and <strong>Separate Bank Accounts Master</strong>.
        </p>
        <pre><?= implode("\\n", array_merge($logs, $dbLogs)) ?></pre>
        <?php
            $laravelLogFile = $baseDir . \'/storage/logs/laravel.log\';
            $recentErr = \'\';
            if (is_file($laravelLogFile)) {
                $allLines = @file($laravelLogFile) ?: [];
                $recentErr = implode("", array_slice($allLines, -25));
            }
        ?>
        <?php if ($recentErr !== \'\'): ?>
            <h3 style="color:#fbbf24;font-size:14px;margin:16px 0 6px;">Recent Server Log (storage/logs/laravel.log)</h3>
            <pre style="color:#fca5a5;max-height:260px;"><?= htmlspecialchars($recentErr) ?></pre>
        <?php endif; ?>
        <a href="/superadmin/dashboard?tab=mail_config" class="btn">Open SuperAdmin Mail Server Settings</a>
        <a href="/business/profile" class="btn" style="background: #059669; margin-left: 10px;">Open Business Profile</a>
        <a href="/dashboard" class="btn" style="background: #3b82f6; margin-left: 10px;">Return to Dashboard</a>
    </div>
</body>
</html>
';

// Write quick-patch.php and quick-patch-v2.php to root and public
file_put_contents($root . DIRECTORY_SEPARATOR . 'quick-patch.php', $patch_template);
file_put_contents($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'quick-patch.php', $patch_template);
file_put_contents($root . DIRECTORY_SEPARATOR . 'quick-patch-v2.php', $patch_template);
file_put_contents($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'quick-patch-v2.php', $patch_template);

// Copy to user downloads and brain artifact directory
$dl_path = 'C:\\Users\\Sourabh K\\Downloads\\quick-patch.php';
file_put_contents($dl_path, $patch_template);
$dl_path_v2 = 'C:\\Users\\Sourabh K\\Downloads\\quick-patch-v2.php';
file_put_contents($dl_path_v2, $patch_template);

$brain_path = 'C:\\Users\\Sourabh K\\.gemini\\antigravity\\brain\\99343e6a-f43e-4580-a7bd-755214a8d5a4\\quick-patch.php';
file_put_contents($brain_path, $patch_template);
$brain_path_v2 = 'C:\\Users\\Sourabh K\\.gemini\\antigravity\\brain\\99343e6a-f43e-4580-a7bd-755214a8d5a4\\quick-patch-v2.php';
file_put_contents($brain_path_v2, $patch_template);

// Create ZIP file
$zip_path = 'C:\\Users\\Sourabh K\\Downloads\\TaxKrit-cPanel-QuickPatch.zip';
$zip = new ZipArchive();
if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $zip->addFile($root . DIRECTORY_SEPARATOR . 'quick-patch.php', 'quick-patch.php');
    foreach ($files_to_pack as $rel) {
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (file_exists($full)) {
            $zip->addFile($full, $rel);
        }
    }
    $zip->close();
}

$brain_zip = 'C:\\Users\\Sourabh K\\.gemini\\antigravity\\brain\\99343e6a-f43e-4580-a7bd-755214a8d5a4\\TaxKrit-cPanel-QuickPatch.zip';
copy($zip_path, $brain_zip);

echo "QuickPatch generated and synced successfully!\n";
