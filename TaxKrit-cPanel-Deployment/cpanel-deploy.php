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
    __DIR__ . '/storage',
    __DIR__ . '/storage/app',
    __DIR__ . '/storage/app/public',
    __DIR__ . '/storage/app/public/vendor_bills',
    __DIR__ . '/storage/framework',
    __DIR__ . '/storage/framework/cache',
    __DIR__ . '/storage/framework/sessions',
    __DIR__ . '/storage/framework/views',
    __DIR__ . '/storage/logs',
    __DIR__ . '/bootstrap/cache',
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
if (file_exists(__DIR__ . '/vendor/autoload.php') && file_exists(__DIR__ . '/bootstrap/app.php')) {
    try {
        require_once __DIR__ . '/vendor/autoload.php';
        $app = require_once __DIR__ . '/bootstrap/app.php';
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
        'val' => 'vendor/autoload.php not found. Please upload vendor directory or run composer install.'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TaxKrit GST ERP — cPanel Production Deployment Dashboard</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; color: #1e293b; padding: 30px; margin: 0; }
        .card { max-width: 760px; margin: 0 auto; background: #ffffff; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); padding: 32px; border: 1px solid #e2e8f0; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; margin-bottom: 24px; }
        h1 { margin: 0; font-size: 22px; color: #0f172a; }
        .subtitle { font-size: 13px; color: #64748b; margin-top: 4px; }
        .badge { background: #0284c7; color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .item { display: flex; align-items: flex-start; justify-content: space-between; padding: 14px; border-radius: 10px; margin-bottom: 10px; border: 1px solid #f1f5f9; }
        .item.ok { background: #f0fdf4; border-color: #bbf7d0; }
        .item.fail { background: #fef2f2; border-color: #fecaca; }
        .label { font-weight: bold; font-size: 14px; }
        .val { font-size: 12px; margin-top: 3px; color: #475569; }
        .status-tag { font-size: 11px; font-weight: bold; padding: 3px 8px; border-radius: 6px; }
        .status-tag.ok { background: #22c55e; color: white; }
        .status-tag.fail { background: #ef4444; color: white; }
        .cta { margin-top: 28px; text-align: center; }
        .btn { display: inline-block; background: #4f46e5; color: white; text-decoration: none; padding: 12px 28px; border-radius: 10px; font-weight: bold; font-size: 14px; }
        .btn:hover { background: #4338ca; }
        .footer { text-align: center; font-size: 11px; color: #94a3b8; margin-top: 24px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div>
                <h1>TaxKrit GST ERP</h1>
                <div class="subtitle">cPanel Shared Webhosting Production Deployment Diagnostic</div>
            </div>
            <span class="badge">cPanel Ready</span>
        </div>

        <?php foreach ($results as $title => $r): ?>
            <div class="item <?= $r['ok'] ? 'ok' : 'fail' ?>">
                <div>
                    <div class="label"><?= htmlspecialchars($title) ?></div>
                    <div class="val"><?= htmlspecialchars($r['val']) ?></div>
                </div>
                <span class="status-tag <?= $r['ok'] ? 'ok' : 'fail' ?>"><?= $r['ok'] ? 'PASSED' : 'ACTION REQUIRED' ?></span>
            </div>
        <?php endforeach; ?>

        <div class="cta">
            <a href="/" class="btn">Launch TaxKrit GST ERP &rarr;</a>
        </div>

        <div class="footer">
            Developed &amp; Maintained by <strong>Mondique Solutions (OPC) Private Limited</strong><br>
            For security, please remove <code>cpanel-deploy.php</code> from your public_html once deployment is verified.
        </div>
    </div>
</body>
</html>
