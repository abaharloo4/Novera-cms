# CHECKLIST-001: Novera Core Acceptance Gates

All items MUST be verified green before Project 1 is marked `Converged`.

## Architecture & Portability
- [ ] Zero e-commerce tables, models, or routes exist in `Novera Core`.
- [ ] Architecture Tests pass: zero cyclic module deps, zero direct Repository calls from Blade/Themes, zero `float` in `Money`.
- [ ] Full Pest test suite passes on **MySQL 8.0** and **PostgreSQL 14**.
- [ ] Zero DB `ENUM` columns or vendor-specific SQL in Core migrations.

## cPanel & Ops
- [ ] Release ZIP builds via CI with pre-compiled `public/build/` and `vendor/` (zero Node.js required on target host).
- [ ] Fresh install succeeds via Web Installer in both `public/` and `public_html/` layouts; Installer locks permanently after completion.
- [ ] `.htaccess` blocks HTTP access to `.env`, `vendor/`, `storage/`, and `app/` when extracted in `public_html/`.
- [ ] Scheduled post publishing, Outbox dispatch, and Backup run cleanly via Cron (`schedule:run`) with `QUEUE_CONNECTION=database` and no persistent Worker.
- [ ] Backup from Instance A restores cleanly onto fresh Instance B with all entries, CPTs, media, and settings intact.

## Persian, Multilingual & UI Quality
- [ ] Default `fa` (RTL) and secondary `en` (LTR) routes, slugs, menus, `hreflang`, and sitemaps work seamlessly.
- [ ] `PersianNormalizer` makes search for `كيف پول`, `کیف‌پول`, and `کیفپول` return identical results.
- [ ] All DB timestamps are UTC; UI displays accurate Jalali dates in `Asia/Tehran`.
- [ ] Default theme loads zero external CDN fonts/scripts; passes WCAG AA contrast and RTL Logical Properties check.
- [ ] Zero generic AI-slop UI patterns; all admin/frontend copy is clean, concise Persian.

## CPT, Plugins & Security
- [ ] Creating a Custom Post Type (`portfolio`) + Custom Fields from admin auto-generates CRUD, frontend routes, sitemap entries, and DataSource bindings.
- [ ] Sample plugin registers a Provider and Admin Menu item without touching Core; throwing an exception in a plugin hook is isolated and logged without crashing Core.
- [ ] Plugin without declared capability is blocked by Core Registry.
- [ ] Automated security tests pass: XSS, CSRF, SSRF (`127.0.0.1`/metadata blocked), SVG/Polyglot upload rejection, Sudo Mode on sensitive settings, Emergency Mode token revocation.
