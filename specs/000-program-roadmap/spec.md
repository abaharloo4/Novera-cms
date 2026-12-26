# SPEC-000: Novera CMS — Master Program Roadmap

**Status:** Approved Blueprint  
**Constitution:** [constitution.md](file:///c:/Amir/work/projects/novera-cms/.specify/memory/constitution.md)  
**Design Doc:** [2026-12-02-novera-open-core-cms-design.md](file:///c:/Amir/work/projects/novera-cms/docs/superpowers/specs/2026-12-02-novera-open-core-cms-design.md)

---

## 1. Program Structure (4 Sequential Projects)

| Project | Spec Folder | Repo Visibility | Core Deliverable |
| :--- | :--- | :--- | :--- |
| **Project 1: Novera Core** | `specs/001-novera-core/` | Public (Open-Source) | Installable cPanel CMS: Core Foundation, Iran Localization, Multilingual, CPT & Custom Fields, Content/Media/Menus, SEO & DB Search, Blade+JSON Theme Engine, Plugin SDK & Untrusted LicenseClient, API Core, Installer/Backup, Security |
| **Project 2: Novera Page Builder (Free + Pro Hooks)** | `specs/002-page-builder/` | Public (Open-Source) | React/TS `iframe` Visual Editor, `schema_version: 1` Document Engine, Grid/Flex Layout, Base Blocks, Compile-to-HTML/CSS, Global Design Tokens, Runtime JS Plugin Host for Pro extensions |
| **Project 3: Novera Cloud** | `specs/003-novera-cloud-licensing/` | Private (Commercial) | Central License Server (Ed25519 signing, domain binding, staging policy), Signed Release/Update API, Automated ionCube Build & Encoding Pipeline, Plugin-Side Verification SDK |
| **Project 4: Commercial Verticals** | `specs/004-commercial-verticals/` | Private (Commercial) | **4A:** `Novera Builder Pro` (Elementor-Pro parity) + `Novera Corporate / Portfolio` Starter Kits; **4B:** `Novera Commerce` (Full Iranian E-Commerce Suite) |

---

## 1.1. Release Stabilization Program (v1.0)

The cross-cutting stabilization and release plan lives in [`specs/005-stable-v1/`](../005-stable-v1/spec.md):
- [Spec](../005-stable-v1/spec.md) — release scope, v1.0 boundary, success criteria.
- [Plan](../005-stable-v1/plan.md) — 8-phase roadmap, estimates, risks, decisions.
- [Tasks](../005-stable-v1/tasks.md) — 135 tasks with IDs, dependencies, effort.
- [Checklist](../005-stable-v1/checklist.md) — release gates G0–G7B.

> **v1.0.0** = Core + Page Builder Free + Cloud Licensing + Installer/Backup/Updater + API v1.
> Builder Pro (v1.1) and Commerce (v1.2) follow after the platform GA.

---

## 2. Dependency Order

```mermaid
flowchart LR
    P1[Project 1: Novera Core] --> P2[Project 2: Page Builder Free + SDK]
    P1 --> P3[Project 3: Novera Cloud Licensing]
    P2 --> P4A[Project 4A: Builder Pro + Corporate/Portfolio]
    P3 --> P4A
    P4A --> P4B[Project 4B: Novera Commerce]
```

---

## 3. Legacy Reference Mapping (`novera-specs/`)
The existing `novera-specs/` folder serves as domain reference only:
- **Core (`001`)**: Draws from `001`, `011` (Content/Media/Menus), `016`, `017`, `018`, `021`, `022`, `023`, `025`.
- **Page Builder (`002`)**: Draws from `012`, `014`, `015` (Free core + schema readiness for `013`).
- **Builder Pro (`004A`)**: Draws from `013`, `011` (Forms), `010` (Popups), `015` (Governance/Client-Safe/Custom CSS).
- **Commerce (`004B`)**: Draws from `002`–`009`, `010`, `019`, `020`, `024`, `026`.
