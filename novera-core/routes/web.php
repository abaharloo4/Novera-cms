<?php

declare(strict_types=1);

use App\Core\Http\Controllers\Web\MemberAccountController;
use App\Core\Http\Controllers\Web\MemberAuthController;
use App\Forms\Http\FormController;
use App\Localization\Http\SetLocaleMiddleware;
use App\Ops\Actions\HealthChecker;
use App\Ops\Http\Controllers\InstallerController;
use App\Ops\Http\SecurityHeadersMiddleware;
use App\PageBuilder\Http\ElementorImportController;
use App\PageBuilder\Http\PageBuilderController;
use App\PageBuilder\Http\TemplateLibraryController;
use App\Plugins\Registries\ExtensionRegistry;
use App\Themes\Http\StorefrontController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', static function (Request $request, HealthChecker $health) {
    $configuredToken = (string) config('novera.health_token', '');
    if ($configuredToken !== '') {
        $provided = (string) ($request->header('X-Health-Token') ?? $request->query('token', ''));
        if ($provided === '' || ! hash_equals($configuredToken, $provided)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
    }

    $report = $health->run();

    return response()->json($report, $report['status'] === 'healthy' ? 200 : 503);
})->name('novera.health');

Route::get('/builder-assets/fonts/post/{file}', static function (string $file) {
    $allowed = [
        'index.css' => 'text/css; charset=UTF-8',
        'Post-Regular.ttf' => 'font/ttf',
        'Post-Bold.otf' => 'font/otf',
    ];
    abort_unless(isset($allowed[$file]), 404);
    $path = public_path("fonts/post/{$file}");
    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => $allowed[$file],
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->name('novera.builder.font.post');

Route::get('/builder-assets/fonts/estedad/{file}', static function (string $file) {
    $allowed = [
        'index.css' => 'text/css; charset=UTF-8',
        'estedad-var-1.woff2' => 'font/woff2',
        'estedad-var-2.woff2' => 'font/woff2',
        'estedad-var-3.woff2' => 'font/woff2',
        'estedad-var-4.woff2' => 'font/woff2',
    ];
    abort_unless(isset($allowed[$file]), 404);
    $path = public_path("fonts/estedad/{$file}");
    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => $allowed[$file],
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->name('novera.builder.font');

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
        Route::get('/templates', [TemplateLibraryController::class, 'index'])->name('templates.index');
        Route::post('/templates', [TemplateLibraryController::class, 'store'])->name('templates.store');
        Route::post('/templates/import', [TemplateLibraryController::class, 'import'])->name('templates.import');
        Route::get('/templates/{template}/export', [TemplateLibraryController::class, 'export'])->name('templates.export');
        Route::delete('/templates/{template}', [TemplateLibraryController::class, 'destroy'])->name('templates.destroy');
        Route::post('/import/elementor/preview', [ElementorImportController::class, 'preview'])->name('import.elementor.preview');
        Route::post('/import/elementor', [ElementorImportController::class, 'import'])->name('import.elementor.store');
        Route::get('/{document}', [PageBuilderController::class, 'edit'])->name('edit');
        Route::get('/{document}/preview', [PageBuilderController::class, 'preview'])->name('preview');
        Route::post('/{document}/draft', [PageBuilderController::class, 'saveDraft'])->name('draft');
        Route::post('/{document}/publish', [PageBuilderController::class, 'publish'])->name('publish');
        Route::post('/{document}/unpublish', [PageBuilderController::class, 'unpublish'])->name('unpublish');
        Route::post('/{document}/render', [PageBuilderController::class, 'render'])->name('render');
        Route::get('/{document}/revisions', [PageBuilderController::class, 'revisions'])->name('revisions.index');
        Route::post('/{document}/revisions/{revision}/restore', [PageBuilderController::class, 'restoreRevision'])->name('revisions.restore');
        Route::post('/{document}/lock/heartbeat', [PageBuilderController::class, 'lockHeartbeat'])->name('lock.heartbeat');
        Route::post('/{document}/lock/takeover', [PageBuilderController::class, 'lockTakeOver'])->name('lock.takeover');
        Route::delete('/{document}/lock', [PageBuilderController::class, 'lockRelease'])->name('lock.release');
        Route::post('/{document}/preview-token', [PageBuilderController::class, 'createPreviewToken'])->name('preview-token');
    });

Route::middleware(['web', SecurityHeadersMiddleware::class.':frontend'])
    ->get('/builder-preview/{document}', [PageBuilderController::class, 'sharedPreview'])
    ->name('novera.builder.shared-preview');

Route::middleware(['web', SetLocaleMiddleware::class, SecurityHeadersMiddleware::class.':frontend'])
    ->group(function (): void {
        Route::get('/', [StorefrontController::class, 'show'])->name('novera.home');
        Route::get('/search/autocomplete', [StorefrontController::class, 'searchAutocomplete'])->name('novera.search.autocomplete');
        Route::get('/search', [StorefrontController::class, 'search'])->name('novera.search');
        Route::get('/blog', [StorefrontController::class, 'blog'])->name('novera.blog');
        Route::get('/taxonomy/{slug}', [StorefrontController::class, 'taxonomy'])->name('novera.taxonomy');
        Route::post('/forms/{slug}', [FormController::class, 'submit'])
            ->middleware('throttle:10,1')
            ->name('novera.forms.submit');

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

        // Plugin-registered web routes (loaded before dynamic catch-all routes)
        try {
            $extRegistry = app(ExtensionRegistry::class);
            foreach ($extRegistry->all('routes') as $entry) {
                $def = is_array($entry) ? ($entry['definition'] ?? null) : null;
                if (is_array($def) && ($def['channel'] ?? 'web') === 'web') {
                    if (is_callable($def['register'] ?? null)) {
                        ($def['register'])();
                    } elseif (is_string($def['file'] ?? null) && is_file($def['file'])) {
                        require $def['file'];
                    }
                } elseif (is_callable($def)) {
                    $def();
                } elseif (is_string($def) && is_file($def)) {
                    require $def;
                }
            }
            $reservedPattern = implode('|', array_map(static fn (string $p): string => preg_quote($p, '/'), $extRegistry->reservedRoutePrefixes()));
        } catch (Throwable) {
            $reservedPattern = 'admin|livewire|filament|api|up|account';
        }

        Route::get('/{postType}/{slug}', [StorefrontController::class, 'singleEntry'])
            ->where('postType', '[a-z0-9\-]+')
            ->name('novera.entry.show');
        Route::get('/{postType}', [StorefrontController::class, 'archiveOrPage'])
            ->where('postType', '^(?!'.$reservedPattern.')[a-zA-Z0-9\p{Arabic}\-_]+$')
            ->name('novera.archive');
    });

Route::fallback([StorefrontController::class, 'resolveFallback'])
    ->middleware(['web', SetLocaleMiddleware::class, SecurityHeadersMiddleware::class.':frontend']);
