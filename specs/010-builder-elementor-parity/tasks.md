# Tasks: SPEC-010 Phase 1 (Core Engine v2)

- [x] T01: Write failing (Red) Pest tests in `tests/Feature/PageBuilder/CoreEngineV2Test.php` (`FR-PB-V2-01`..`05`).
- [x] T02: Implement `App\PageBuilder\Domain\DocumentMigrator` (`FR-PB-V2-01`).
- [x] T03: Implement `App\PageBuilder\Domain\StyleCompiler` (`FR-PB-V2-02`, `FR-PB-V2-03`).
- [x] T04: Update `DocumentSchemaValidator` and `CompilerService` to integrate `DocumentMigrator` and `StyleCompiler` (`FR-PB-V2-04`, `FR-PB-V2-05`).
- [x] T05: Run Pest (`--filter=PageBuilder`) and PHPStan; fix any issues until Green.
- [x] T06: Report Phase 1 results to user and wait for approval before Phase 2.
