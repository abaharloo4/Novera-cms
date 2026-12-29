<?php

declare(strict_types=1);

use App\Core\Http\Controllers\Web\MemberAuthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\CoreDataController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Middleware\EmergencyModeMiddleware;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\Facades\Route;

// Auth routes — no authentication required (login/logout/refresh)
Route::prefix('v1')->name('api.v1.')->middleware([EmergencyModeMiddleware::class])->group(function () {
    Route::middleware('throttle:api-auth')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/internal/verify-member', [MemberAuthController::class, 'verifyCredentialsForCloud'])
            ->name('internal.verify-member');
    });

    // Protected API routes — require Sanctum authentication
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        // TOTP 2FA
        Route::post('/auth/totp/enable', [AuthController::class, 'totpEnable'])->name('auth.totp.enable');
        Route::post('/auth/totp/verify', [AuthController::class, 'totpVerify'])->name('auth.totp.verify');
        Route::post('/auth/totp/disable', [AuthController::class, 'totpDisable'])->name('auth.totp.disable');

        // Emergency Mode (requires sudo + settings.write)
        Route::middleware(['api.ability:settings.write'])->group(function () {
            Route::get('/emergency/status', [AuthController::class, 'emergencyStatus'])->name('emergency.status');
            Route::post('/emergency/activate', [AuthController::class, 'emergencyActivate'])->name('emergency.activate');
            Route::post('/emergency/deactivate', [AuthController::class, 'emergencyDeactivate'])->name('emergency.deactivate');
        });

        // Content (Entries / CPT)
        Route::middleware('api.ability:entries.read')->group(function () {
            Route::get('/entries', [ContentController::class, 'index'])->name('entries.index');
            Route::get('/entries/{entry}', [ContentController::class, 'show'])->name('entries.show');
        });

        Route::middleware('api.ability:entries.write')->group(function () {
            Route::post('/entries', [ContentController::class, 'store'])->middleware('api.idempotency')->name('entries.store');
            Route::put('/entries/{entry}', [ContentController::class, 'update'])->name('entries.update');
            Route::delete('/entries/{entry}', [ContentController::class, 'destroy'])->name('entries.destroy');
        });

        // Media
        Route::middleware('api.ability:media.read')->group(function () {
            Route::get('/media', [MediaController::class, 'index'])->name('media.index');
            Route::get('/media/{media}', [MediaController::class, 'show'])->name('media.show');
        });

        Route::middleware('api.ability:media.write')->group(function () {
            Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        });

        // Core Data (Settings/Taxonomies/Menus) — masked settings
        Route::middleware('api.ability:settings.read')->group(function () {
            Route::get('/settings', [CoreDataController::class, 'index'])->name('settings.index');
            Route::get('/taxonomies', [CoreDataController::class, 'taxonomies'])->name('taxonomies.index');
            Route::get('/menus', [CoreDataController::class, 'menus'])->name('menus.index');
        });

        // Webhooks
        Route::middleware('api.ability:webhooks.manage')->group(function () {
            Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
            Route::post('/webhooks', [WebhookController::class, 'store'])->middleware('api.idempotency')->name('webhooks.store');
            Route::delete('/webhooks/{webhook}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');
            Route::post('/webhooks/{webhook}/test', [WebhookController::class, 'test'])->name('webhooks.test');
        });
    });
});

// Fallback login route for Sanctum unauthenticated redirect (absolute name 'login')
Route::get('/v1/login', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');

// Plugin-registered API routes
try {
    $extRegistry = app(ExtensionRegistry::class);
    foreach ($extRegistry->all('routes') as $entry) {
        $def = is_array($entry) ? ($entry['definition'] ?? null) : null;
        if (is_array($def) && ($def['channel'] ?? 'web') === 'api') {
            if (is_callable($def['register'] ?? null)) {
                ($def['register'])();
            } elseif (is_string($def['file'] ?? null) && is_file($def['file'])) {
                require $def['file'];
            }
        }
    }
} catch (Throwable) {
    // Ignore during early bootstrap
}
