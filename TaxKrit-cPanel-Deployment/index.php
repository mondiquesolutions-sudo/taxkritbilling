<?php

/**
 * TaxKrit GST ERP — cPanel Shared Webhosting Root Runner
 * 
 * Developed by Mondique Solutions (OPC) Private Limited
 * Allows the entire ERP to run out-of-the-box from public_html root
 * without requiring root server / vhost configuration changes.
 */

define('LARAVEL_START', microtime(true));

// Maintenance mode check
if (file_exists($maintenance = __DIR__ . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    die("<h1>TaxKrit GST ERP</h1><p>Composer dependencies not found. Please upload the vendor directory or run 'composer install'.</p>");
}

// Bootstrap Laravel Application
$app = require_once __DIR__ . '/bootstrap/app.php';

$app->handleRequest(Illuminate\Http\Request::capture());
