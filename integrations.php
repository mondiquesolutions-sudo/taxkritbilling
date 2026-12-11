<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IntegrationController;

Route::middleware(['auth:sanctum','throttle:30,1'])->prefix('integrations')->group(function () {
    Route::post('gst/lookup', [IntegrationController::class, 'gst']);
    Route::post('whatsapp/send', [IntegrationController::class, 'whatsapp']);
    Route::post('storage/upload', [IntegrationController::class, 'upload']);
    Route::post('storage/download', [IntegrationController::class, 'download']);
});