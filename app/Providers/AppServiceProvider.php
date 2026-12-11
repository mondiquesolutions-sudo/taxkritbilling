<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('communication_configs')) {
                \App\Http\Controllers\SuperAdmin\SuperAdminLicenseController::applyRuntimeMailConfig();
            }
        } catch (\Throwable $e) {
            // Silently continue during CLI migrations or early bootstrapping
        }
    }
}
