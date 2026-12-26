# Novera CMS — Versioning & Branching Strategy

**Reviewed:** V1-P0-T09  
**Status:** Approved

## 1. Semantic Versioning (SemVer)

All Novera packages follow [SemVer 2.0.0](https://semver.org/):

- **MAJOR** (X.0.0): Breaking changes, schema changes that require migration
- **MINOR** (0.X.0): New features, backward-compatible
- **PATCH** (0.0.X): Bug fixes, security patches, no behavior change

### Stability Labels
- `0.x.x` — Pre-release, breaking changes allowed
- `1.0.0` — First stable release
- `1.x.y` — Stable, backward-compatible

## 2. Git Branching Model

| Branch | Purpose | Protection |
| :--- | :--- | :--- |
| `main` | Production-ready code, latest stable | Protected, PR required |
| `develop` | Integration branch for upcoming release | Protected, PR required |
| `release/v*` | Release candidate stabilization | Protected, PR required |
| `hotfix/v*` | Urgent production fix | Protected, PR required |
| `feature/*` | Feature development | Not protected |

### Workflow
1. Feature branches from `develop`
2. PR to `develop` → CI runs → merge
3. When ready for release: `develop` → `release/v1.0.0`
4. QA + fixes on release branch
5. `release/v1.0.0` → `main` (tag v1.0.0) + back-merge to `develop`

## 3. Changelog

Every release must include a `CHANGELOG.md` following [Keep a Changelog](https://keepachangelog.com/):

```
## [1.0.0] - 2026-12-XX
### Added
- ...
### Changed
- ...
### Fixed
- ...
### Security
- ...
```

## 4. Composer Package Versions

Each package's `composer.json` version must match the git tag:
- `novera-core`: `1.0.0`
- `novera-cloud`: `1.0.0`
- `novera-builder-pro`: `1.1.0`
- `novera-commerce`: `1.2.0`

## 5. Plugin Compatibility

`plugin.json` `core_compat` field uses SemVer range:
```json
{
  "core_compat": ">=1.0.0 <2.0.0"
}
```
