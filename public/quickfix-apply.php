<?php

/**
 * TaxKrit GST ERP — Live Production QuickFix & Cache Clear Utility
 * 
 * Developed by Mondique Solutions (OPC) Private Limited
 * Usage: https://taxkritbilling.info/quickfix-apply.php?key=mondique2026
 */

$securityKey = $_GET['key'] ?? '';
if ($securityKey !== 'mondique2026') {
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Access Restricted</h2><p>Please provide the security key: <code>?key=mondique2026</code></p></div>');
}

$baseDir = __DIR__;
$actions = [];

// 1. Clear Route Cache
$routeCache = $baseDir . '/bootstrap/cache/routes-v7.php';
if (file_exists($routeCache)) {
    @unlink($routeCache);
    $actions[] = "✓ Cleared route cache file ($routeCache)";
} else {
    $actions[] = "✓ Route cache is clean (no stale routes-v7.php)";
}

// 2. Clear Config Cache
$configCache = $baseDir . '/bootstrap/cache/config.php';
if (file_exists($configCache)) {
    @unlink($configCache);
    $actions[] = "✓ Cleared config cache ($configCache)";
} else {
    $actions[] = "✓ Config cache is clean";
}

// 3. Clear Compiled Views
$viewsDir = $baseDir . '/storage/framework/views';
$viewFilesCount = 0;
if (is_dir($viewsDir)) {
    foreach (glob($viewsDir . '/*.php') as $f) {
        @unlink($f);
        $viewFilesCount++;
    }
}
$actions[] = "✓ Flushed $viewFilesCount compiled Blade view cache files";

// 4. Verify Personal Access Tokens Table for Sanctum Auth & Logout
$hasDb = false;
$envFile = $baseDir . '/.env';
if (file_exists($envFile)) {
    $env = parse_ini_file($envFile);
    if (!empty($env['DB_DATABASE'])) {
        try {
            $pdo = new PDO(
                "mysql:host=" . ($env['DB_HOST'] ?? '127.0.0.1') . ";port=" . ($env['DB_PORT'] ?? 3306) . ";dbname=" . $env['DB_DATABASE'],
                $env['DB_USERNAME'] ?? 'root',
                $env['DB_PASSWORD'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $hasDb = true;

            // Ensure personal_access_tokens exists for API logout/tokens
            $pdo->exec("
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
            $actions[] = "✓ Verified Sanctum personal_access_tokens table in database";

            // Ensure payments and licenses tables support offline subscription payments and pending statuses
            try {
                $pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `party_id` BIGINT UNSIGNED NULL;");
                $pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `payment_type` VARCHAR(50) NOT NULL DEFAULT 'payment_received';");
                $pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'upi_qr';");
                $pdo->exec("ALTER TABLE `payments` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Success';");
                $pdo->exec("ALTER TABLE `licenses` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'active';");
                $actions[] = "✓ Updated payments and licenses table schema for offline subscription & pending hold statuses";
            } catch (\Throwable $alte) {
                $actions[] = "⚠ Notice on column alter: " . $alte->getMessage();
            }
        } catch (\Throwable $e) {
            $actions[] = "⚠ Database check note: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TaxKrit Live QuickFix Applied</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #f8fafc; padding: 40px 20px; }
        .card { max-width: 680px; margin: 0 auto; background: #1e293b; border-radius: 16px; padding: 32px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5); border: 1px solid #334155; }
        h1 { margin-top: 0; font-size: 24px; color: #38bdf8; display: flex; align-items: center; gap: 10px; }
        .tagline { color: #94a3b8; font-size: 13px; margin-bottom: 24px; }
        .list { background: #0f172a; border-radius: 10px; padding: 16px 20px; border: 1px solid #1e293b; margin-bottom: 24px; font-family: monospace; font-size: 13px; line-height: 1.8; color: #10b981; }
        .features { background: rgba(56, 189, 248, 0.08); border-left: 4px solid #38bdf8; padding: 16px; border-radius: 6px; font-size: 13px; margin-bottom: 24px; line-height: 1.6; }
        .btn { display: inline-block; background: #4f46e5; color: white; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-weight: bold; font-size: 14px; margin-right: 10px; }
        .btn-sec { background: #334155; color: #f8fafc; }
    </style>
</head>
<body>
    <div class="card">
        <h1><span>⚡</span> TaxKrit Live QuickFix Status</h1>
        <div class="tagline">Production Hotfix Engine &bull; Mondique Solutions (OPC) Private Limited</div>

        <div class="list">
            <?php foreach ($actions as $act): ?>
                <div><?= htmlspecialchars($act) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="features">
            <strong>Active Live Enhancements:</strong><br>
            • <strong>PDF Overview</strong>: Inline PDF stream view enabled (`?preview=1` / `?overview=1`)<br>
            • <strong>Multi-GSTIN</strong>: Issuing & Receiving branch selection in Sales Invoices & Purchase Bills<br>
            • <strong>Biometric App Lock</strong>: Android fingerprint authentication & 4-digit PIN support<br>
            • <strong>Login & Logout</strong>: Server token revocation (`/api/v1/auth/logout`) & clean session wipe
        </div>

        <div>
            <a href="/login" class="btn">Open ERP Portal</a>
            <a href="/cpanel-deploy.php?key=mondique2026" class="btn btn-sec">Run Full Diagnostics</a>
        </div>
    </div>
</body>
</html>
