# MATRIX-TRACEABILITY-002: FR ↔ Task ↔ Test ↔ Checklist

**مبنا:** PLAN-005 فاز ۰، تسک V1-P0-T02  
**تاریخ:** ۸ دسامبر ۲۰۲۶  
**قاعده:** هر FR باید حداقل یک Task، یک تست و یک آیتم Checklist داشته باشد. هر Task باید به FR مرجع داشته باشد.

---

## A. SPEC-001 — Novera Core (FR-COR / FR-IRN / FR-I18N / FR-CPT / FR-CNT / FR-MED / FR-SEO / FR-THM / FR-PLG / FR-API / FR-OPS / FR-SEC)

| # | FR | Task | Test (Core) | Checklist |
| :--- | :--- | :--- | :--- | :--- |
| FR-COR-01 | Module Manager + cyclic deps | T01, T02 | ModuleRegistryTest, ModularMonolithTest | Chk-001: Arch zero cyclic deps |
| FR-COR-02 | Staff vs Members guard, RBAC, TOTP, Sudo | T03, V1-P2-T10 | RbacAndMembersTest | Chk-001: RBAC + Audit |
| FR-COR-03 | Permissions `module.resource.action`, Super Admin | T03, V1-P1-T15 | RbacAndMembersTest | Chk-001: Super Admin non-deletable |
| FR-COR-04 | Typed Settings + encrypted secrets | T04, V1-P1-T16 | SettingsAndAuditTest | Chk-001: settings scoped |
| FR-COR-05 | Audit Log append-only | T04, V1-P1-T17 | SettingsAndAuditTest | Chk-001: Audit Log |
| FR-COR-06 | Money BIGINT, Outbox, Idempotency | T05, V1-P2-T09 | MoneyTest, ReliabilityPrimitivesTest | Chk-001: zero float in Money |
| FR-COR-07 | Domain Event Bus + Hook | T02, T07 | HookBusTest | Chk-001: hook error isolation |
| FR-IRN-01 | Jalali service, Date Picker, holidays | T06, V1-P1-T24 | IranLocalizationTest | Chk-001: Jalali display |
| FR-IRN-02 | PersianNormalizer | T06 | IranLocalizationTest | Chk-001: کیف پول normalization |
| FR-IRN-03 | Iranian validators, Provinces/Cities | T06 | IranLocalizationTest | Chk-001: validators |
| FR-IRN-04 | PdfRenderer/MapProvider contracts | T06 | — | Chk-001: — |
| FR-I18N-01 | fa/en multilingual, hreflang, URLs | T07, V1-P1-T21 | LocaleManagerTest | Chk-001: fa/en routes + hreflang |
| FR-CPT-01 | CPT + Taxonomy registry | T08, V1-P1-T18 | CptAndWorkflowTest | Chk-001: CPT creates CRUD |
| FR-CPT-02 | Custom Fields Engine | T09, V1-P1-T19 | — | Chk-001: field groups |
| FR-CPT-03 | Built-in page/post + comments | T08, T10, V1-P1-T18 | CptAndWorkflowTest | Chk-001: default types |
| FR-CPT-04 | DataSource/Template/Route registries | T17, T18 | ThemeAndPluginSystemTest | Chk-001: plugin registers provider |
| FR-CNT-01 | draft/scheduled/published + revisions | T10, V1-P1-T18 | CptAndWorkflowTest | Chk-001: revisions restore |
| FR-CNT-02 | Hierarchical menus + system pages | T11, V1-P1-T21 | — | Chk-001: menus per locale |
| FR-MED-01 | Media folders + usage tracking | T12, V1-P1-T20 | MediaSeoSearchTest | Chk-001: delete protection |
| FR-MED-02 | Upload sanitizer, WebP, srcset | T12 | MediaSeoSearchTest | Chk-001: SVG/polyglot rejection |
| FR-MED-03 | Local/Private/S3 storage | T12 | — | Chk-001: — |
| FR-SEO-01 | Meta, canonical, sitemap, robots, JSON-LD | T13, V1-P1-T14 | MediaSeoSearchTest | Chk-001: sitemaps |
| FR-SEO-02 | Redirects + loop detection + CSV | T13, V1-P1-T22 | MediaSeoSearchTest | Chk-001: redirects |
| FR-SRC-01 | SearchProvider + DatabaseSearchProvider | T14 | MediaSeoSearchTest | Chk-001: search |
| FR-THM-01 | Theme package structure | T15, T16, V1-P1-T24 | ThemeAndPluginSystemTest | Chk-001: theme loads |
| FR-THM-02 | Child theme + resolution chain | T15, T16, V1-P1-T24 | ThemeAndPluginSystemTest | Chk-001: resolution |
| FR-THM-03 | Customizer tokens + fonts + Light/Dark | T16, V1-P1-T23 | — | Chk-001: WCAG AA, RTL |
| FR-THM-04 | ViewModels only in Blade | T15 | ThemeAndPluginSystemTest | Chk-001: no Repository in Blade |
| FR-PLG-01 | plugin.json manifest | T17, T18 | ThemeAndPluginSystemTest | Chk-001: capability registry |
| FR-PLG-02 | Plugin lifecycle install/activate/uninstall | T17, T18 | ThemeAndPluginSystemTest | Chk-001: lifecycle |
| FR-PLG-03 | Capability enforcement + circuit breaker | T17, T18 | ThemeAndPluginSystemTest | Chk-001: unsigned plugin warning |
| FR-PLG-04 | LicenseClient untrusted token fetcher | T18, V1-P4-T09 | — | Chk-001: — |
| FR-PLG-05 | CLI scaffold make:plugin/block/provider | V1-P0-T09 | — | Chk-001: — |
| FR-API-01 | /api/v1 Sanctum, RFC 7807, OpenAPI | V1-P1-T19, V1-P2-T01..T08 | ApiSecurityOpsTest | Chk-001: API security |
| FR-OPS-01 | Web Installer public/ + public_html/ | V1-P1-T01..T07 | — | Chk-001: fresh install both layouts |
| FR-OPS-02 | Updater + Backup/Restore + /health | V1-P1-T08..T13 | — | Chk-001: backup restore A→B |
| FR-SEC-01 | CSP, RateLimit, SSRF, Sudo, Emergency | V1-P2-T10..T14, V1-P0-T06 | ApiSecurityOpsTest | Chk-001: security tests |

---

## B. SPEC-002 — Novera Page Builder (FR-PB)

| # | FR | Task | Test | Checklist |
| :--- | :--- | :--- | :--- | :--- |
| FR-PB-01 | JSON document schema v1 | V1-P3-T01 | PageBuilderCoreTest | Chk-002: schema_version |
| FR-PB-02 | Grid & Flex layout | V1-P3-T03 | PageBuilderCoreTest | Chk-002: reflow desktop/tablet/mobile |
| FR-PB-03 | Node fields + bindings/conditions | V1-P3-T01, V1-P3-T02 | PageBuilderCoreTest | Chk-002: safe placeholders |
| FR-PB-04 | Design Token references | V1-P3-T03 | PageBuilderCoreTest | Chk-002: — |
| FR-PB-05 | Schema migration + Placeholder | V1-P3-T01 | PageBuilderCoreTest | Chk-002: migration no data loss |
| FR-PB-10 | BlockDefinition contract | V1-P3-T02 | PageBuilderCoreTest | Chk-002: — |
| FR-PB-11 | Free base blocks | V1-P3-T04..T06 | PageBuilderCoreTest | Chk-002: — |
| FR-PB-12 | Runtime JS Plugin Host | V1-P3-T17 | builder.test.ts (Vitest) | Chk-002: test plugin mounts block |
| FR-PB-20 | React/TS SPA + iframe | V1-P3-T10 | — | Chk-002: iframe isolation |
| FR-PB-21 | Drag/drop + layers + multi-select | V1-P3-T12, V1-P3-T13 | — | Chk-002: drag/drop <100ms |
| FR-PB-22 | Undo/Redo ≥100 steps | V1-P3-T11 | builder.test.ts | Chk-002: 50 undo/redo |
| FR-PB-23 | Responsive + RTL/LTR switcher | V1-P3-T03, V1-P3-T13 | — | Chk-002: RTL/LTR |
| FR-PB-24 | Autosave + Revision + Quality Checker | V1-P3-T14, V1-P3-T15 | — | Chk-002: autosave ≤10s |
| FR-PB-30 | Compile → static HTML + Critical CSS | V1-P3-T08 | PageBuilderCoreTest | Chk-002: no raw JSON frontend |
| FR-PB-31 | Dynamic fragments + cache | V1-P3-T09 | PageBuilderCoreTest | Chk-002: cache invalidation |
| FR-PB-32 | Cache invalidation on publish | V1-P3-T09 | PageBuilderCoreTest | Chk-002: — |
| FR-PB-40 | No arbitrary PHP/JS, raw_code gate | V1-P3-T07 | PageBuilderCoreTest | Chk-002: users without raw_code blocked |
| FR-PB-41 | Limits depth/nodes/size + CSP | V1-P3-T01, V1-P0-T06 | PageBuilderCoreTest | Chk-002: XSS stripped |
| FR-PB-42 | Pro governance hooks | V1-P5-T10 | — | Chk-002: — |
| NFR-PB-01 | 500-node <100ms edit, <2s compile | V1-P3-T19 | PageBuilderCoreTest | Chk-002: performance |
| NFR-PB-02 | Editor load <3s | V1-P3-T19 | — | Chk-002: — |

---

## C. SPEC-003 — Novera Cloud (FR-CLD)

| # | FR | Task | Test | Checklist |
| :--- | :--- | :--- | :--- | :--- |
| FR-CLD-01 | Product/Plan catalog + seats | V1-P4-T01, V1-P4-T03 | — | Chk-003: license gates |
| FR-CLD-02 | Ed25519 signed tokens | V1-P4-T05, V1-P0-T03 | — | Chk-003: Ed25519 |
| FR-CLD-03 | Domain policy + staging allowlist | V1-P4-T03 | — | Chk-003: localhost/staging free |
| FR-CLD-04 | Instant revocation | V1-P4-T02 | — | Chk-003: — |
| FR-CLD-10 | license-guard SDK | V1-P4-T10 | license-guard tests | Chk-003: tamper test |
| FR-CLD-11 | Independent verify + domain match | V1-P4-T10 | license-guard tests | Chk-003: LicenseClient true fails |
| FR-CLD-12 | Non-destructive degradation | V1-P4-T04 | — | Chk-003: 14-day grace |
| FR-CLD-20 | Signed Release Manifest | V1-P4-T06 | — | Chk-003: CI ionCube ZIP |
| FR-CLD-21 | ionCube CI pipeline | V1-P4-T12 | — | Chk-003: ionCube ZIP cPanel |
| NFR-CLD-01 | verify/refresh <150ms p95 | V1-P4-T14 | — | Chk-003: — |
| NFR-CLD-02 | keys in secret storage/HSM | V1-P4-T11 | — | Chk-003: — |

---

## D. SPEC-004 — Commercial Verticals (Builder Pro / Commerce)

| # | FR / Spec Section | Task | Test | Checklist |
| :--- | :--- | :--- | :--- | :--- |
| SPEC-004 §1.1 | Builder Pro Theme Builder | V1-P5-T02 | — | Chk-005 G5 |
| SPEC-004 §1.1 | Dynamic Content | V1-P5-T04 | — | Chk-005 G5 |
| SPEC-004 §1.1 | Display Conditions | V1-P5-T03 | — | Chk-005 G5 |
| SPEC-004 §1.1 | Popup/Form Builder | V1-P5-T05, V1-P5-T06 | — | Chk-005 G5 |
| SPEC-004 §1.1 | Governance RBAC/Client-Safe | V1-P5-T10 | — | Chk-005 G5 |
| SPEC-004 §2 | Commerce Catalog | V1-P6-T02 | — | Chk-005 G6 |
| SPEC-004 §2 | Pricing/Tax (zero float) | V1-P6-T03 | — | Chk-005 G6 |
| SPEC-004 §2 | Inventory Atomic Reservation | V1-P6-T04 | — | Chk-005 G6 |
| SPEC-004 §2 | Checkout/Payments | V1-P6-T06, V1-P6-T08 | — | Chk-005 G6 |
| SPEC-004 §2 | Order State Machine | V1-P6-T07 | — | Chk-005 G6 |
| SPEC-004 §2 | WooCommerce Importer | V1-P6-T14 | — | Chk-005 G6 |

---

## E. unassigned FRs (باید در فاز ۰ تسک داده شوند)

| FR | علّت | اقدام |
| :--- | :--- | :--- |
| FR-IRN-04 | PdfRenderer/MapProvider contracts scaffolding | تسک جدید در فاز ۰ یا ۱ |
| FR-MED-03 | S3/Private storage drivers | V1-P1-T20 |
| FR-PLG-05 | CLI scaffold commands | V1-P0-T09 |

---

## F. Test coverage gaps

| Layer | Tool | स्थिति | gaps |
| :--- | :--- | :--- | :--- |
| Unit | Pest | ۱۲ تست | Money, Jalali, Locale, HookBus, ModuleRegistry |
| Feature | Pest | ۸ تست | CPT, Media, SEO, Settings, Audit, RBAC, PageBuilder, ApiSecurity |
| Architecture | Pest | ۱ تست | ModularMonolith — needs cyclic deps + float enforcement |
| Frontend | Vitest | ۱ فایل | builder.test.ts (undo/redo only) — needs inspector/plugin host |
| Security | — | ابزار dedicated | XSS/CSRF/SSRF/Upload/Sudo tests — باید در V1-P2-T12 بسازیم |
| E2E | Playwright | ندارد | باید در V1-P0-T08 اضافه شود |

---

## G. Checklist coverage summary

| Checklist | وضعیت | الفaz مسئول |
| :--- | :--- | :--- |
| Chk-001 Core |Partial| فاز ۰، ۱، ۲ |
| Chk-002 Page Builder | Partial | فاز ۳ |
| Chk-003 Cloud | Partial | فاز ۴ |
| Chk-005 Stable v1 | Empty | فاز ۷A/۷B |

---

**نتیجه V1-P0-T02:** ماتریس Traceability ساخته شد. ۳ تا FR بدون تسک معین هستند (FR-IRN-04، FR-MED-03، FR-PLG-05) که باید در فاز ۰ یا ۱ تسک داده شوند. در ادامه به **V1-P0-T03: ADR رمزنگاری (Ed25519 vs ECDSA)** می‌رویم.
