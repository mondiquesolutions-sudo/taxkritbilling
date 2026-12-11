<?php

/**
 * TaxKrit GST ERP — Web-Based cPanel Deployment & Diagnostic Utility
 * 
 * Developed by Mondique Solutions (OPC) Private Limited
 * Usage: Access via browser at https://yourdomain.com/cpanel-deploy.php?key=mondique2026
 * For security, delete or rename this file after production deployment is confirmed.
 */

$securityKey = $_GET['key'] ?? '';
if ($securityKey !== 'mondique2026') {
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Access Restricted</h2><p>Please provide the deployment security key in the URL: <code>?key=mondique2026</code></p></div>');
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$results = [];
$status = 'success';

// Determine base directory dynamically (whether script is in root or /public/)
$baseDir = file_exists(__DIR__ . '/vendor/autoload.php') ? __DIR__ : dirname(__DIR__);

// Auto-heal .env and APP_KEY
$envFile = $baseDir . '/.env';
$defaultKey = 'base64:bkoY7gESnO6/OcrKjc8Eqp+pwntJ3L7Nunmqj/lTTC4=';

if (!file_exists($envFile)) {
    if (file_exists($baseDir . '/.env.cpanel.example')) {
        @copy($baseDir . '/.env.cpanel.example', $envFile);
        $results['Environment File (.env)'] = [
            'ok' => true,
            'val' => 'Created .env automatically from .env.cpanel.example.'
        ];
    } else {
        @file_put_contents($envFile, "APP_NAME=\"TaxKrit GST ERP\"\nAPP_ENV=production\nAPP_KEY={$defaultKey}\nAPP_DEBUG=false\nAPP_URL=https://taxkritbilling.info\n\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=\nDB_USERNAME=\nDB_PASSWORD=\n");
        $results['Environment File (.env)'] = [
            'ok' => true,
            'val' => 'Created clean production .env template.'
        ];
    }
}

if (file_exists($envFile)) {
    $envContent = file_get_contents($envFile);
    if (!preg_match('/^APP_KEY=base64:[A-Za-z0-9+\/]+=*/m', $envContent)) {
        if (preg_match('/^APP_KEY=.*/m', $envContent)) {
            $envContent = preg_replace('/^APP_KEY=.*/m', "APP_KEY={$defaultKey}", $envContent);
        } else {
            $envContent = "APP_KEY={$defaultKey}\n" . $envContent;
        }
        @file_put_contents($envFile, $envContent);
        $results['Application Encryption Key'] = [
            'ok' => true,
            'val' => 'Pre-configured 256-bit AES APP_KEY in .env automatically.'
        ];
    } else {
        $results['Application Encryption Key'] = [
            'ok' => true,
            'val' => 'Valid AES-256 APP_KEY detected in .env.'
        ];
    }
}

// 1. PHP Version & Required Extensions Check
$requiredExtensions = ['pdo', 'pdo_mysql', 'openssl', 'mbstring', 'tokenizer', 'xml', 'curl', 'gd', 'fileinfo', 'bcmath'];
$missingExtensions = [];
foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}
$results['PHP Version'] = [
    'ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'val' => PHP_VERSION . (version_compare(PHP_VERSION, '8.2.0', '>=') ? ' (Compatible)' : ' (Requires PHP 8.2 or higher in cPanel Select PHP Version)')
];
$results['PHP Extensions'] = [
    'ok' => empty($missingExtensions),
    'val' => empty($missingExtensions) ? 'All required extensions loaded (' . implode(', ', $requiredExtensions) . ')' : 'Missing: ' . implode(', ', $missingExtensions)
];

// 2. Writable Storage & Cache Directories
$storageDirs = [
    $baseDir . '/storage',
    $baseDir . '/storage/app',
    $baseDir . '/storage/app/public',
    $baseDir . '/storage/app/public/vendor_bills',
    $baseDir . '/storage/framework',
    $baseDir . '/storage/framework/cache',
    $baseDir . '/storage/framework/sessions',
    $baseDir . '/storage/framework/views',
    $baseDir . '/storage/logs',
    $baseDir . '/bootstrap/cache',
];

$dirIssues = [];
foreach ($storageDirs as $d) {
    if (!is_dir($d)) {
        @mkdir($d, 0755, true);
    }
    if (!is_writable($d)) {
        @chmod($d, 0755);
        if (!is_writable($d)) {
            $dirIssues[] = basename($d);
        }
    }
}
$results['Directory Permissions'] = [
    'ok' => empty($dirIssues),
    'val' => empty($dirIssues) ? 'Storage and cache directories writable (0755)' : 'Permissions needed for: ' . implode(', ', $dirIssues)
];

// 3. Bootstrap Laravel & Run Safe Artisan Tasks
$artisanLogs = [];
if (file_exists($baseDir . '/vendor/autoload.php') && file_exists($baseDir . '/bootstrap/app.php')) {
    try {
        require_once $baseDir . '/vendor/autoload.php';
        $app = require_once $baseDir . '/bootstrap/app.php';
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();

        // Test Database Connection
        try {
            Illuminate\Support\Facades\DB::connection()->getPdo();
            $dbName = Illuminate\Support\Facades\DB::connection()->getDatabaseName();
            $results['Database Connection'] = [
                'ok' => true,
                'val' => "Connected to MySQL database '{$dbName}' successfully."
            ];

            // Run Migrations
            Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $artisanLogs[] = "Database migrations executed.";

            // Ensure personal_access_tokens table exists for Sanctum mobile auth
            if (!Illuminate\Support\Facades\Schema::hasTable('personal_access_tokens')) {
                Illuminate\Support\Facades\Schema::create('personal_access_tokens', function ($table) {
                    $table->id();
                    $table->morphs('tokenable');
                    $table->text('name');
                    $table->string('token', 64)->unique();
                    $table->text('abilities')->nullable();
                    $table->timestamp('last_used_at')->nullable();
                    $table->timestamp('expires_at')->nullable()->index();
                    $table->timestamps();
                });
                $artisanLogs[] = "Sanctum personal_access_tokens table created.";
            }

            // Ensure business_bank_accounts table exists for Multi-Bank Accounts & Invoice Switching
            if (!Illuminate\Support\Facades\Schema::hasTable('business_bank_accounts')) {
                Illuminate\Support\Facades\Schema::create('business_bank_accounts', function ($table) {
                    $table->id();
                    $table->unsignedBigInteger('business_id');
                    $table->string('bank_name', 150);
                    $table->string('account_name', 150);
                    $table->string('account_number', 50);
                    $table->string('ifsc_code', 20);
                    $table->string('branch', 150)->nullable();
                    $table->string('upi_id', 100)->nullable();
                    $table->boolean('is_default')->default(false);
                    $table->boolean('is_active')->default(true);
                    $table->timestamps();
                    $table->foreign('business_id')->references('id')->on('businesses')->onDelete('cascade');
                });
                $artisanLogs[] = "business_bank_accounts table created.";
            }

            // Ensure bank_account_id exists in invoices table
            if (Illuminate\Support\Facades\Schema::hasTable('invoices') && !Illuminate\Support\Facades\Schema::hasColumn('invoices', 'bank_account_id')) {
                Illuminate\Support\Facades\Schema::table('invoices', function ($table) {
                    $table->unsignedBigInteger('bank_account_id')->nullable()->after('branch_id');
                });
                $artisanLogs[] = "invoices.bank_account_id column added.";
            }

            // Auto-populate initial default bank account for businesses with existing bank details
            if (Illuminate\Support\Facades\Schema::hasTable('business_bank_accounts')) {
                $bizList = \App\Models\Business::all();
                foreach ($bizList as $bz) {
                    if (!\App\Models\BusinessBankAccount::where('business_id', $bz->id)->exists() && !empty($bz->bank_account_number)) {
                        \App\Models\BusinessBankAccount::create([
                            'business_id'    => $bz->id,
                            'bank_name'      => $bz->bank_name ?: 'Bank of Baroda',
                            'account_name'   => $bz->bank_account_name ?: $bz->business_name,
                            'account_number' => $bz->bank_account_number,
                            'ifsc_code'      => $bz->bank_ifsc_code ?: 'BARB0MIDC',
                            'branch'         => $bz->bank_branch ?: 'MIDC Branch',
                            'upi_id'         => $bz->upi_id,
                            'is_default'     => true,
                            'is_active'      => true,
                        ]);
                    }
                }
            }

            // Ensure payments and licenses tables support offline subscription payments and pending statuses
            try {
                Illuminate\Support\Facades\DB::statement("ALTER TABLE `payments` MODIFY COLUMN `party_id` BIGINT UNSIGNED NULL");
                Illuminate\Support\Facades\DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_type` VARCHAR(50) NOT NULL DEFAULT 'payment_received'");
                Illuminate\Support\Facades\DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'upi_qr'");
                Illuminate\Support\Facades\DB::statement("ALTER TABLE `payments` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Success'");
                Illuminate\Support\Facades\DB::statement("ALTER TABLE `licenses` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'active'");
                $artisanLogs[] = "payments and licenses table columns updated for subscription payments & pending status.";
            } catch (\Throwable $alte) {
                $artisanLogs[] = "Notice on column alter: " . $alte->getMessage();
            }

            // Ensure base business and users exist
            $baseBiz = \App\Models\Business::firstOrCreate(
                ['email' => 'business@taxkritbilling.info'],
                [
                    'business_name' => 'TaxKrit Global Enterprises',
                    'trade_name'    => 'TaxKrit GST ERP',
                    'phone'         => '+91 9820000001',
                    'state_code'    => '27',
                    'state_name'    => 'Maharashtra',
                    'city'          => 'Mumbai',
                    'pincode'       => '400001',
                    'address_line1' => 'Headquarters, TaxKrit Plaza',
                ]
            );

            // Seed / Update SuperAdmin
            \App\Models\User::updateOrCreate(
                ['email' => 'taxkritbilling@gmail.com'],
                [
                    'name'        => 'SuperAdmin',
                    'phone'       => '+91 9820000001',
                    'password'    => Illuminate\Support\Facades\Hash::make('Adminsuper@123'),
                    'role'        => 'superadmin',
                    'business_id' => $baseBiz->id,
                    'is_active'   => true,
                ]
            );

            // Seed / Update Business Admins
            \App\Models\User::updateOrCreate(
                ['email' => 'business@taxkritbilling.info'],
                [
                    'name'        => 'Business Admin',
                    'phone'       => '+91 9820000001',
                    'password'    => Illuminate\Support\Facades\Hash::make('Adminsuper@123'),
                    'role'        => 'business_admin',
                    'business_id' => $baseBiz->id,
                    'is_active'   => true,
                ]
            );

            \App\Models\User::updateOrCreate(
                ['email' => 'customercaremsopl@gmail.com'],
                [
                    'name'        => 'Customer Care Admin',
                    'phone'       => '+91 9820000001',
                    'password'    => Illuminate\Support\Facades\Hash::make('Adminsuper@123'),
                    'role'        => 'business_admin',
                    'business_id' => $baseBiz->id,
                    'is_active'   => true,
                ]
            );

            // Ensure Enterprise license is active
            $enterprisePlan = \App\Models\SubscriptionPlan::firstOrCreate(
                ['code' => 'ENTERPRISE_ERP'],
                [
                    'name'                   => 'Enterprise Multi-User ERP & GST Suite',
                    'description'            => 'Unlimited GST 1/2/3B, Full Accounting, Multi-Unit Inventory & Multi-Branch Management',
                    'price_monthly'          => 2499.00,
                    'price_yearly'           => 24999.00,
                    'duration_days'          => 365,
                    'max_users'              => 25,
                    'max_invoices_per_month' => 50000,
                    'max_products'           => 100000,
                    'web_access'             => true,
                    'android_app_access'     => true,
                    'multi_payment_gateway'  => true,
                    'gst_reports_enabled'    => true,
                ]
            );

            \App\Models\License::updateOrCreate(
                ['business_id' => $baseBiz->id],
                [
                    'subscription_plan_id' => $enterprisePlan->id,
                    'license_key'          => 'VYPR-ENTERPRISE-MASTER-KEY-2026',
                    'status'               => 'active',
                    'starts_at'            => now(),
                    'expires_at'           => now()->addYears(10),
                    'max_android_devices'  => 50,
                ]
            );

            // Run Seeds if needed
            try {
                Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
                $artisanLogs[] = "Database seeders updated.";
            } catch (\Throwable $se) {
                $artisanLogs[] = "Seed notice: " . $se->getMessage();
            }
        } catch (\Throwable $dbe) {
            $results['Database Connection'] = [
                'ok' => false,
                'val' => 'Could not connect: ' . $dbe->getMessage() . '. Please verify DB credentials in .env file.'
            ];
        }

        // Storage Link
        try {
            Illuminate\Support\Facades\Artisan::call('storage:link');
            $artisanLogs[] = "Storage symlink created.";
        } catch (\Throwable $e) {}

        // Cache Clears
        Illuminate\Support\Facades\Artisan::call('config:clear');
        Illuminate\Support\Facades\Artisan::call('view:clear');
        Illuminate\Support\Facades\Artisan::call('route:clear');
        $artisanLogs[] = "Configuration, view and route caches cleared.";

        $results['Laravel Framework'] = [
            'ok' => true,
            'val' => 'Laravel 11 booted successfully. ' . implode(' | ', $artisanLogs)
        ];
    } catch (\Throwable $e) {
        $results['Laravel Framework'] = [
            'ok' => false,
            'val' => 'Bootstrap Error: ' . $e->getMessage()
        ];
    }
} else {
    $results['Vendor & Autoload'] = [
        'ok' => false,
        'val' => 'vendor/autoload.php not found at ' . $baseDir . '/vendor/autoload.php.'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TaxKrit GST ERP — cPanel Production Deployment Dashboard</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0b0f19; color: #e2e8f0; padding: 30px; margin: 0; }
        .card { max-width: 780px; margin: 0 auto; background: #111827; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); padding: 32px; border: 1px solid #1f2937; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #1f2937; padding-bottom: 20px; margin-bottom: 24px; }
        h1 { margin: 0; font-size: 22px; color: #f9fafb; }
        .subtitle { font-size: 13px; color: #9ca3af; margin-top: 4px; }
        .badge { background: #3b82f6; color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .item { display: flex; align-items: flex-start; justify-content: space-between; padding: 14px; border-radius: 10px; margin-bottom: 10px; border: 1px solid #1f2937; }
        .item.ok { background: #064e3b26; border-color: #05966955; }
        .item.fail { background: #7f1d1d26; border-color: #dc262655; }
        .label { font-weight: 600; font-size: 14px; color: #f3f4f6; }
        .val { font-size: 12px; color: #9ca3af; margin-top: 4px; }
        .status-icon { font-size: 16px; font-weight: bold; }
        .ok .status-icon { color: #10b981; }
        .fail .status-icon { color: #ef4444; }
        .actions { margin-top: 24px; padding-top: 20px; border-top: 1px solid #1f2937; text-align: right; }
        .btn { display: inline-block; background: #2563eb; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600; margin-left: 8px; }
        .btn-outline { background: #1f2937; border: 1px solid #374151; color: #e5e7eb; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div>
                <h1>TaxKrit GST ERP — Deployment Dashboard</h1>
                <div class="subtitle">cPanel Cloud Production Verification & Diagnostics</div>
            </div>
            <span class="badge">v2.0 Production</span>
        </div>

        <?php foreach ($results as $title => $r): ?>
            <div class="item <?= $r['ok'] ? 'ok' : 'fail' ?>">
                <div>
                    <div class="label"><?= htmlspecialchars($title) ?></div>
                    <div class="val"><?= htmlspecialchars($r['val']) ?></div>
                </div>
                <div class="status-icon"><?= $r['ok'] ? '&#10004;' : '&#10008;' ?></div>
            </div>
        <?php endforeach; ?>

        <div class="actions">
            <a href="/superadmin/login" class="btn">Open SuperAdmin Console &rarr;</a>
            <a href="/login" class="btn btn-outline">Open Business ERP &rarr;</a>
        </div>
    </div>
</body>
</html>
