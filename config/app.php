<?php

return [
    'name' => env('APP_NAME', 'TaxKrit GST ERP'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Kolkata'),
    'locale' => env('APP_LOCALE', 'en'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'en_IN'),
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY') ?: 'base64:bkoY7gESnO6/OcrKjc8Eqp+pwntJ3L7Nunmqj/lTTC4=',
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
    ],
];
