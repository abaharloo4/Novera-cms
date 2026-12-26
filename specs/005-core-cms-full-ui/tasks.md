# PLAN & TASKS — 005: Novera Core Full Admin & Storefront CMS

## Technical Plan
- **Plugin Bootstrapping**: `App\Plugins\PluginBootstrapper` invoked in `PluginsServiceProvider::register()` reads active plugins (guarded by `Schema::hasTable('plugins')` so fresh migrations/CLI never fail), registers composer PSR-4 map via `Composer\Autoload\ClassLoader`, and registers declared `providers`.
- **Storefront Alpine CSP**: Install `@alpinejs/csp` in `novera-core/package.json`, bundle in `resources/js/app.js`, include `@vite(['resources/css/app.css', 'resources/js/app.js'])` in `novera-default::layouts.app` with `nonce="{{ $cspNonce ?? '' }}"`.
- **Fallback Routing**: Move catch-all slug resolution to `Route::fallback([StorefrontController::class, 'resolveFallback'])` so plugin routes (`/shop`, `/cart`, `/checkout`, `/account`) always take precedence.

## Tasks (`005`)
- [x] **T01**: Implement `PluginBootstrapper` (autoloader + `ServiceProvider` boot + `public/plugins/{slug}/` asset publishing) and verify with a test plugin in `extensions/plugins/`.
- [x] **T02**: Implement `PluginResource` in Filament 5 (ZIP upload, activate/deactivate, live `novera-cloud` license activation per entitlement).
- [x] **T03**: Implement Filament 5 `EntryResource` (multilingual `fa`/`en` tabs, dynamic Custom Fields, Revision restore, Builder launch) and `FieldGroupResource`.
- [x] **T04**: Implement Filament 5 `TaxonomyResource`, `MenuResource`, `MediaResource`, `SettingResource`, and `AuditLogResource`.
- [x] **T05**: Install `@alpinejs/csp`, build Storefront Header/Footer menus, Dark/Light & `fa`/`en` switcher, and `SlotHydrator` hook pipeline.
- [x] **T06**: Implement Storefront CMS views & routes: `/blog`, `/{postType}`, `/{postType}/{slug}`, `/taxonomy/{slug}`, `/search` (autocomplete + results), and `Route::fallback()`.
- [x] **T07**: Add Pest Feature tests for Plugin Bootstrapping, Admin CRUD, Storefront Blog/CPT/Search, and `@alpinejs/csp` headers; verify PHPStan L6 + Pint + Vite build.
