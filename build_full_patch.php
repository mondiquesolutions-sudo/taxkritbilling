<?php

$baseDir = __DIR__;

$filesToInclude = [
    'app/Models/CommunicationConfig.php',
    'app/Models/User.php',
    'app/Models/Business.php',
    'app/Services/GstLookupApiService.php',
    'app/Services/GupshupWhatsAppService.php',
    'app/Services/AiReminderAgentService.php',
    'app/Services/SubscriptionInvoiceService.php',
    'app/Services/UniversalDataExchangeService.php',
    'app/Services/VoiceAccountingAiService.php',
    'app/Http/Controllers/SuperAdmin/SuperAdminLicenseController.php',
    'app/Http/Controllers/MultiGstinAndCommunicationController.php',
    'app/Http/Controllers/Auth/GoogleAuthController.php',
    'app/Http/Controllers/DataExchangeController.php',
    'app/Http/Controllers/Api/VoiceAiAgentController.php',
    'app/Console/Commands/RunAiReminderAgent.php',
    'resources/views/invoices/pdf.blade.php',
    'resources/views/superadmin/dashboard.blade.php',
    'resources/views/exchange/index.blade.php',
    'resources/views/auth/multi-gstin-login.blade.php',
    'resources/views/auth/signup.blade.php',
    'resources/views/layouts/app.blade.php',
    'routes/web.php',
    'routes/api.php',
];

echo "Building TaxKrit QuickPatch Zip & 1-File Patch...\n";

// 1. Build Zip Archive
$zipPath = $baseDir . '/TaxKrit-cPanel-QuickPatch.zip';
if (file_exists($zipPath)) {
    unlink($zipPath);
}

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Error creating zip archive: {$zipPath}\n");
}

$fileMap = [];
foreach ($filesToInclude as $relPath) {
    $fullPath = $baseDir . '/' . $relPath;
    if (!file_exists($fullPath)) {
        echo "WARNING: File not found: {$fullPath}\n";
        continue;
    }
    $content = file_get_contents($fullPath);
    $zip->addFromString($relPath, $content);
    $fileMap[$relPath] = base64_encode($content);
    echo "Added: {$relPath} (" . strlen($content) . " bytes)\n";
}
$zip->close();
echo "Zip archive built successfully: {$zipPath} (" . filesize($zipPath) . " bytes)\n";

// 2. Build quick-patch.php
$filesExport = var_export($fileMap, true);

$patchScript = <<<PHP
<?php

/**
 * TaxKrit GST ERP — 1-File Automated Live Server QuickPatch
 * Enterprise Rollout: Demo Purge, AI Voice Agent, 9 Themes (E-Way Bill),
 * Gupshup WhatsApp, gstinapi.in, Subscription Tax Invoice, Tally Bridge, Google Auth.
 * 
 * Developed by Mondique Solutions (OPC) Private Limited
 * Usage: Upload to cPanel web root and visit:
 *        https://taxkritbilling.info/quick-patch.php?key=mondique2026
 */

\$securityKey = \$_GET['key'] ?? '';
if (\$securityKey !== 'mondique2026') {
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Access Restricted</h2><p>Please pass the security key in the URL: <code>?key=mondique2026</code></p></div>');
}

\$baseDir = __DIR__;
\$logs = [];

\$files = {$filesExport};

foreach (\$files as \$relPath => \$base64Content) {
    \$targetPath = \$baseDir . '/' . \$relPath;
    \$targetDir = dirname(\$targetPath);
    if (!is_dir(\$targetDir)) {
        @mkdir(\$targetDir, 0755, true);
    }
    \$decoded = base64_decode(\$base64Content);
    \$result = @file_put_contents(\$targetPath, \$decoded);
    if (\$result !== false) {
        \$logs[] = "✓ Patched: {\$relPath} (" . strlen(\$decoded) . " bytes)";
    } else {
        \$logs[] = "✗ Failed to write: {\$relPath}";
    }
}

// Database Schema Migrations & Alterations
\$envFile = \$baseDir . '/.env';
if (file_exists(\$envFile)) {
    \$envContent = file_get_contents(\$envFile);
    \$lines = explode("\\n", \$envContent);
    \$env = [];
    foreach (\$lines as \$line) {
        \$line = trim(\$line);
        if (empty(\$line) || str_starts_with(\$line, '#') || !str_contains(\$line, '=')) continue;
        [\$k, \$v] = explode('=', \$line, 2);
        \$env[trim(\$k)] = trim(\$v, " \\t\\n\\r\\0\\x0B\\"'");
    }

    if (!empty(\$env['DB_DATABASE'])) {
        try {
            \$pdo = new PDO(
                "mysql:host=" . (\$env['DB_HOST'] ?? '127.0.0.1') . ";port=" . (\$env['DB_PORT'] ?? 3306) . ";dbname=" . \$env['DB_DATABASE'],
                \$env['DB_USERNAME'] ?? 'root',
                \$env['DB_PASSWORD'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            // Essential schema updates for Subscription, Gupshup, GSTINAPI, and Google Auth
            try { \$pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `party_id` BIGINT UNSIGNED NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `payment_type` VARCHAR(50) NOT NULL DEFAULT 'payment_received';"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'upi_qr';"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Success';"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `licenses` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'active';"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `payments` ADD COLUMN `subscription_invoice_id` BIGINT UNSIGNED NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `users` ADD COLUMN `google_id` VARCHAR(255) NULL AFTER `role`;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(255) NULL AFTER `google_id`;"); } catch (\\Throwable \$e) {}

            // Communication Config Columns (Gupshup, gstinapi.in, AI Reminders, Google OAuth)
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `gupshup_api_key` VARCHAR(255) NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `gupshup_app_name` VARCHAR(100) NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `gupshup_source_number` VARCHAR(50) NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `gupshup_enabled` TINYINT(1) DEFAULT 0;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `gstinapi_key` VARCHAR(255) NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `gstinapi_enabled` TINYINT(1) DEFAULT 1;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `ai_reminder_enabled` TINYINT(1) DEFAULT 1;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `ai_reminder_whatsapp` TINYINT(1) DEFAULT 1;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `ai_reminder_email` TINYINT(1) DEFAULT 1;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `google_client_id` VARCHAR(255) NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `google_client_secret` VARCHAR(255) NULL;"); } catch (\\Throwable \$e) {}
            try { \$pdo->exec("ALTER TABLE `communication_configs` ADD COLUMN `google_auth_enabled` TINYINT(1) DEFAULT 1;"); } catch (\\Throwable \$e) {}

            \$logs[] = "✓ Database alters executed: Gupshup, GSTINAPI, AI Reminders & Google OAuth columns created";

            // Ensure Personal Access Tokens table
            \$pdo->exec("
                CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
                  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
                  `tokenable_id` bigint unsigned NOT NULL,
                  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
                  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
                  `abilities` text COLLATE utf8mb4_unicode_ci,
                  `last_used_at` timestamp NULL DEFAULT NULL,
                  `expires_at` timestamp NULL DEFAULT NULL,
                  `created_at` timestamp NULL DEFAULT NULL,
                  `updated_at` timestamp NULL DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
                  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
                  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            \$logs[] = "✓ Sanctum personal_access_tokens verified";

            // Ensure Notification Log table
            \$pdo->exec("
                CREATE TABLE IF NOT EXISTS `notification_logs` (
                  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                  `business_id` bigint unsigned NULL,
                  `channel` varchar(50) NOT NULL,
                  `recipient` varchar(150) NOT NULL,
                  `template_or_event` varchar(100) NOT NULL,
                  `message_payload` text NULL,
                  `provider_response` json NULL,
                  `status` varchar(50) NOT NULL DEFAULT 'sent',
                  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            \$logs[] = "✓ Notification logs verified";

        } catch (\\Throwable \$dbe) {
            \$logs[] = "⚠ Database note: " . \$dbe->getMessage();
        }
    }
}

// Clear Laravel framework caches
@array_map('unlink', glob(\$baseDir . '/bootstrap/cache/*.php'));
@array_map('unlink', glob(\$baseDir . '/storage/framework/cache/data/*'));
@array_map('unlink', glob(\$baseDir . '/storage/framework/views/*.php'));

\$logs[] = "✓ Bootstrap, route, and Blade view caches cleared";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaxKrit GST ERP Live QuickPatch Applied</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #090d16; color: #f8fafc; margin: 0; padding: 40px 20px; text-align: center; }
        .box { max-width: 680px; margin: 20px auto; background: #0f172a; border: 1px solid #1e293b; border-radius: 20px; padding: 36px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7); }
        .badge { display: inline-block; padding: 6px 16px; border-radius: 9999px; background: rgba(16, 185, 129, 0.2); color: #34d399; font-weight: bold; font-size: 13px; margin-bottom: 16px; border: 1px solid rgba(16, 185, 129, 0.3); }
        h1 { margin: 0 0 10px; font-size: 24px; color: #fff; }
        p { color: #94a3b8; font-size: 14px; margin: 0 0 24px; }
        .log-box { text-align: left; background: #030712; border: 1px solid #1e293b; border-radius: 12px; padding: 18px 24px; max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 12px; line-height: 1.7; color: #a5f3fc; }
        .actions { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
        a { display: inline-block; padding: 12px 22px; border-radius: 12px; font-weight: bold; font-size: 14px; text-decoration: none; transition: 0.2s; }
        .btn-primary { background: #4f46e5; color: #ffffff; }
        .btn-primary:hover { background: #4338ca; }
        .btn-secondary { background: #1e293b; color: #cbd5e1; border: 1px solid #334155; }
        .btn-secondary:hover { background: #334155; }
    </style>
</head>
<body>
    <div class="box">
        <div class="badge">&#10004; TAXKRIT ENTERPRISE PATCH 2026 APPLIED</div>
        <h1>All Enterprise Features Deployed Successfully!</h1>
        <p>Demo Account Purge &bull; AI Voice Assistant &bull; 9 Themes (E-Way Bill) &bull; Gupshup WhatsApp &bull; gstinapi.in &bull; Subscription Invoicing &bull; Tally XML Bridge &bull; Google Sign-in</p>
        <div class="log-box">
            <?php foreach (\$logs as \$log): ?>
                <div><?= htmlspecialchars(\$log) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="actions">
            <a href="/superadmin/dashboard" class="btn-primary">Open SuperAdmin Control &rarr;</a>
            <a href="/dashboard" class="btn-secondary">Open Business ERP &rarr;</a>
            <a href="/exchange" class="btn-secondary">Tally Data Bridge &rarr;</a>
        </div>
    </div>
</body>
</html>
PHP;

file_put_contents($baseDir . '/quick-patch.php', $patchScript);
echo "quick-patch.php built successfully: (" . filesize($baseDir . '/quick-patch.php') . " bytes)\n";
