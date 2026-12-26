# NOVERA — Design Direction (`DESIGN.md`)

## 1. Identity & Creative Direction
- **Brand**: NOVERA (`Geometry of Intelligence`)
- **Design Direction**: Geometric Futurism
- **Dials**:
  - `ENERGY`: `2` (Balanced architectural confidence)
  - `RHYTHM`: `3` for public landing/marketing (`landing.blade.php`), `1` for operational dashboards (`portal`, `account`, `builder`, `Filament`)
  - `MOTION`: `2` (Spatial Motion: smooth geometric transitions, layer-based reveals, zero endless loops or bounce)

## 2. Official Color System
| Token | Hex | Role |
|---|---|---|
| `--nv-void` | `#111521` | Primary dark background, brand depth |
| `--nv-graphite` | `#252C3A` | Secondary dark surfaces, cards, panels |
| `--nv-violet` | `#6658E8` | Primary brand color (Quantum Violet), primary actions, focus rings |
| `--nv-ion` | `#C7F36B` | Strategic accent (Ion) — dark ink `#111521` on Ion surfaces |
| `--nv-polar` | `#78C9D4` | Data visualization, secondary technical highlights |
| `--nv-titanium` | `#8792A5` | Muted labels, secondary typography, subtle dividers |
| `--nv-silica` | `#D5DCE6` | Light mode borders, structural grid lines |
| `--nv-whitespace` | `#F4F6FA` | Primary light background, clean surfaces |

### Accessibility Rules
- Maintain WCAG AA contrast (`>= 4.5:1` body, `>= 3:1` large text/UI).
- Never use `Ion (#C7F36B)` as foreground text on `White Space (#F4F6FA)`; use `#111521` text on `#C7F36B` background, or use `Quantum Violet (#6658E8)` / `#4E3FD6` for high-contrast light-mode accents.

## 3. Logo System (Concept A — Diagonal Prism)
- Geometric `N` constructed on a `32×32` architectural grid using 60° diagonal cuts, `Quantum Violet (#6658E8)` body, and `Ion (#C7F36B)` directional prism node.
- Minimum clear space: `0.25 × height` on all sides. Minimum size: `20px`.

## 4. Typography System
- **Persian**: `Estedad` (Primary), fallback `Vazirmatn`, `system-ui`, `sans-serif`.
- **English / Display**: `Space Grotesk`, `Inter`, `system-ui`, `sans-serif`.
- **Technical / Data / Keys**: `IBM Plex Mono`, `ui-monospace`, `monospace`.
- Minimum Persian line-height: `1.65` (`leading-relaxed`). Zero `letter-spacing` on Persian text.

## 5. Architectural Rules & Restrictions
- Radii: crisp modular scale (`4px` / `6px` / `8px` / `12px`), no pill-shaped cards or inputs.
- Shadows: minimal elevation markers only; prefer `1px` structural borders (`Silica` in light, `#343D50` in dark).
- Mobile: `>= 44×44px` tap targets, dedicated mobile navigation drawer, zero horizontal overflow.
