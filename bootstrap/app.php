<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
|--------------------------------------------------------------------------
| Auto-Clear Stale Package Discovery Cache (e.g. CollisionServiceProvider)
|--------------------------------------------------------------------------
| If bootstrap/cache/packages.php or services.php contains a dev provider
| that is not currently installed in vendor/, automatically remove the
| stale cache files so Laravel cleanly rebuilds package discovery.
*/
if (! class_exists(\NunoMaduro\Collision\Adapters\Laravel\CollisionServiceProvider::class)) {
    foreach ([__DIR__.'/cache/packages.php', __DIR__.'/cache/services.php'] as $cacheFile) {
        if (is_file($cacheFile)) {
            $contents = @file_get_contents($cacheFile);
            if ($contents !== false && str_contains($contents, 'CollisionServiceProvider')) {
                @unlink($cacheFile);
            }
        }
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'license.active'  => \App\Http\Middleware\EnsureActiveSoftwareLicense::class,
            'superadmin.only' => \App\Http\Middleware\EnsureSuperAdminOnly::class,
            'feature'         => \App\Http\Middleware\EnsureSubscriptionFeature::class,
        ]);

        // Prevent API unauthenticated requests from redirecting to HTML login page (avoids error 200 in mobile app)
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }
            return route('login');
        });

        // Prepend token parser: allow ?token=... or ?bearer_token=... in API query strings (e.g. for PDF downloads & previews)
        $middleware->prepend(\App\Http\Middleware\ApiTokenParserMiddleware::class);

        // Exempt external payment gateway callbacks (PayU / Cashfree POST) from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'pay-invoice/*/payu-callback',
            'pay-invoice/*/cashfree-callback',
        ]);

        // Auto-enforce 30-minute demo reset check and banner status sharing on web requests
        $middleware->web(append: [
            \App\Http\Middleware\EnforceDemoAutoReset::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
