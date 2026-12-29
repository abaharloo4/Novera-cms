# Plan: SPEC-010 Phase 1 (Core Engine v2)

## Architecture
Extend the existing `App\PageBuilder\Domain` layer cleanly without changing public controller contracts or breaking `v1` documents:

1. **`App\PageBuilder\Domain\DocumentMigrator`**:
   - Stateless migrator with `CURRENT_VERSION = 2`.
   - `migrate(array $document): array`: validates version (`1` or `2`), upgrades `1 → 2`, normalizes node fields (`label`, `locked`, `hidden`, `visibility`, `motion`, `meta`).
2. **`App\PageBuilder\Domain\StyleCompiler`**:
   - Single responsibility: turn node `type`, `settings`, `style`, `visibility`, `motion`, and `meta.custom_css` into scoped desktop/tablet/mobile CSS declarations.
   - Enforces Persian script rule: ignores `letter_spacing` completely.
   - Sanitizes all CSS values, gradient expressions, and image URLs via `ContentSanitizer`.
   - Allowlists `position` values (`static`, `relative`, `sticky`).
   - Rewrites `selector` token in `meta.custom_css` to `.nb-n-{id}` only when `$allowCustomCss = true`.
3. **`App\PageBuilder\Domain\DocumentSchemaValidator`**:
   - Delegates `v1 → v2` migration to `DocumentMigrator`.
   - Accepts `schema_version` `1` and `2`, returns normalized `v2` document (Wait: check if existing tests expect `schema_version => 1` or `2`! We should verify all existing PageBuilder tests first so we don't break existing assertions unnecessarily).
   - Preserves `label`, `locked`, `hidden`, `visibility`, `motion`, `meta` with strict sanitization (`custom_classes`, `custom_css_id`).
4. **`App\PageBuilder\Domain\CompilerService`**:
   - Uses `StyleCompiler` to compile node styles, visibility utility rules, and optional scoped custom CSS.
   - Adds visibility classes (`nb-hide-desktop`, `nb-hide-tablet`, `nb-hide-mobile`) onto node class string when hidden on a breakpoint.
   - Emits base rules for visibility utilities only when used on the page.

## Verification Strategy
1. Write **Red** Pest feature test `tests/Feature/PageBuilder/CoreEngineV2Test.php` covering every `FR-PB-V2-*` requirement.
2. Run test suite and confirm failure (Red).
3. Implement `DocumentMigrator`, `StyleCompiler`, and update `DocumentSchemaValidator` & `CompilerService` (+ `ContentSanitizer` helper if needed).
4. Run `CoreEngineV2Test.php`, all existing `PageBuilder` tests, and `phpstan analyse`.
5. Confirm all pass (Green) and report to user before Phase 2.
