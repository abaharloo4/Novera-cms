# Novera CMS Plugin Contract

## Structure
Plugins live in `extensions/plugins/<vendor>/<name>/`:
- `plugin.json` (manifest: `id`, `name`, `version`, `core_compat`, `capabilities`, `dependencies`, `autoload`, `providers`)
- `src/` (PSR-4 classes)
- `routes/` (web and API route files)
- `public/` (static assets published to `public/plugins/<vendor>/<name>/` with `?v=<version>`)
- `database/migrations/` (run on activate, rolled back only on uninstall with `purgeData: true`)

## Extension Points (`ExtensionRegistry`)
Every registration requires the matching capability in `plugin.json`:

| Point | Required Capability | Usage |
|---|---|---|
| `blocks` | `builder.blocks.register` | `BlockDefinition` registered into `BlockRegistry` |
| `templates` | `builder.templates.register` | Builder/theme template descriptors |
| `datasources` | `builder.datasources.register` | Dynamic binding data source descriptors |
| `routes` | `core.routes.register` | Web/API route files or callables loaded before catch-all |
| `reserved_routes` | `core.routes.register` | Top-level path prefixes excluded from `/{postType}` catch-all |
| `providers` | `core.providers.register` | Service providers booted once via `PluginBootstrapper` |
| `admin_nav` | `admin.nav.register` | Filament navigation items |
| `admin_resources` | `admin.resources.register` | Filament Resource classes registered in `AdminPanelProvider` |
| `editor_bundles` | `builder.editor.extend` | JS bundles loaded in the Page Builder editor |
| `permissions` | `core.permissions.register` | Synced into `permissions` table during boot |
| `template_slots` | `theme.slots.register` | Callables/strings hydrated by `SlotHydrator` |

## Lifecycle
- `install` / `installFromZip`: validates zip limits, symlinks, path traversal, and `.htaccess`/`.user.ini`.
- `activate`: checks `core_compat` and active `dependencies`, publishes assets, runs migrations.
- `deactivate`: blocked if active plugins depend on this plugin.
- `updateFromZip`: backs up current files, updates and re-activates, rolls back files and DB metadata on failure.
- `uninstall($plugin, purgeData: false)`: preserves plugin tables by default; removes files and published assets.
- Error isolation: `PluginBootstrapper::runIsolated()` catches exceptions and auto-disables after the circuit-breaker threshold (default 5).

## CLI Scaffolding
- `php artisan make:plugin vendor/name`
- `php artisan make:theme my-theme --parent=novera-default`
- `php artisan make:block promo_banner --plugin=vendor/name`
