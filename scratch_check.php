<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Plans count: " . App\Models\SubscriptionPlan::count() . "\n";
foreach (App\Models\SubscriptionPlan::all() as $p) {
    echo "ID: {$p->id} | Name: {$p->name} | Price: {$p->price} | Days: {$p->duration_days} | Features: " . json_encode($p->features_json) . "\n";
}
