<?php

declare(strict_types=1);

use App\Cloud\Http\CloudLicenseController;
use App\Cloud\Http\CloudReleaseController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/cloud')->group(function (): void {
    Route::get('/health', [CloudLicenseController::class, 'health']);
    Route::middleware('throttle:30,1')->group(function (): void {
        Route::post('/licenses/activate', [CloudLicenseController::class, 'activate']);
        Route::post('/licenses/refresh', [CloudLicenseController::class, 'refresh']);
        Route::post('/licenses/deactivate', [CloudLicenseController::class, 'deactivate']);
    });

    Route::get('/releases/{product}/latest', [CloudReleaseController::class, 'latest']);
    Route::get('/releases/download/{release}', [CloudReleaseController::class, 'download'])
        ->name('cloud.releases.download')
        ->middleware('signed');
});
