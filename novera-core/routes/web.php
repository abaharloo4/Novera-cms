<?php

declare(strict_types=1);

use App\Core\Http\Controllers\Web\MemberAccountController;
use App\Core\Http\Controllers\Web\MemberAuthController;
use App\Localization\Http\SetLocaleMiddleware;
use App\Ops\Actions\HealthChecker;
use App\Ops\Http\Controllers\InstallerController;
use App\Ops\Http\SecurityHeadersMiddleware;
use App\PageBuilder\Http\PageBuilderController;
use App\Themes\Http\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/health', static function (HealthChecker $health) {
    $report = $health->run();

    return response()->json($report, $report['status'] === 'healthy' ? 200 : 503);
})->name('novera.health');

// Installer routes (no auth — runs before system is installed)
Route::middleware(['web', SecurityHeadersMiddleware::class.':frontend'])
    ->prefix('installer')
    ->name('novera.installer.')
    ->group(function (): void {
        Route::get('/', [InstallerController::class, 'index'])->name('requirements');
        Route::get('/database', [InstallerController::class, 'create'])->name('database');
        Route::post('/', [InstallerController::class, 'store'])->name('store');
    });

Route::middleware(['web', 'auth', SecurityHeadersMiddleware::class.':builder'])
    ->prefix('admin/builder')
    ->name('novera.builder.')
    ->group(function (): void {
        Route::get('/media', [PageBuilderController::class, 'mediaList'])->name('media.index');
        Route::post('/media', [PageBuilderController::class, 'mediaUpload'])->name('media.store');
        Route::get('/{document}', [PageBuilderController::class, 'edit'])->name('edit');
        Route::get('/{document}/preview', [PageBuilderController::class, 'preview'])->name('preview');
        Route::post('/{document}/draft', [PageBuilderController::class, 'saveDraft'])->name('draft');
        Route::post('/{document}/publish', [PageBuilderController::class, 'publish'])->name('publish');
    });

Route::middleware(['web', SetLocaleMiddleware::class, SecurityHeadersMiddleware::class.':frontend'])
    ->group(function (): void {
        Route::get('/', [StorefrontController::class, 'show'])->name('novera.home');
        Route::get('/search/autocomplete', [StorefrontController::class, 'searchAutocomplete'])->name('novera.search.autocomplete');
        Route::get('/search', [StorefrontController::class, 'search'])->name('novera.search');
        Route::get('/blog', [StorefrontController::class, 'blog'])->name('novera.blog');
        Route::get('/taxonomy/{slug}', [StorefrontController::class, 'taxonomy'])->name('novera.taxonomy');

        Route::prefix('account')->name('novera.account.')->group(function (): void {
            Route::middleware('guest:member')->group(function (): void {
                Route::get('/register', [MemberAuthController::class, 'showRegister'])->name('register');
                Route::post('/register', [MemberAuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
                Route::get('/login', [MemberAuthController::class, 'showLogin'])->name('login');
                Route::post('/login', [MemberAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
            });

            Route::middleware('auth:member')->group(function (): void {
                Route::get('/', [MemberAccountController::class, 'index'])->name('index');
                Route::post('/profile', [MemberAccountController::class, 'updateProfile'])->name('profile.update');
                Route::post('/password', [MemberAccountController::class, 'updatePassword'])->name('password.update');
                Route::post('/logout', [MemberAuthController::class, 'logout'])->name('logout');
            });
        });

        Route::get('/{postType}/{slug}', [StorefrontController::class, 'singleEntry'])
            ->where('postType', '[a-z0-9\-]+')
            ->name('novera.entry.show');
        Route::get('/{postType}', [StorefrontController::class, 'archiveOrPage'])
            ->where('postType', '^(?!admin|livewire|filament|api|up|shop|cart|checkout|account)[a-zA-Z0-9\p{Arabic}\-_]+$')
            ->name('novera.archive');
    });

Route::fallback([StorefrontController::class, 'resolveFallback'])
    ->middleware(['web', SetLocaleMiddleware::class, SecurityHeadersMiddleware::class.':frontend']);
