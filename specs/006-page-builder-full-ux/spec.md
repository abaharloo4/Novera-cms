# SPEC-006: Page Builder Full UX (Free Core + Pro Runtime UI)

**Status:** Ready for Implementation  
**Target Repos:** `novera-core` (Free UX) & `novera-builder-pro` (Pro UI)  
**Depends On:** `002-page-builder`, `005-core-cms-full-ui`

---

## 1. Purpose
Upgrade the Page Builder from a working baseline editor into a full Elementor-style visual design tool — complete with Drag & Drop, inline canvas editing, Media Picker, responsive breakpoint styles, Global Design Tokens UI, and real interactive Pro panels loaded at runtime via `editor.js`.

---

## 2. Functional Requirements

### 2.1 Core Editor UX (`novera-core`)
- **FR-006-01 [M]** **Drag & Drop**: drag blocks from the Library directly into any `section`/`container` drop zone inside the `iframe` or reorder nodes in the Layers tree with visual insertion indicators.
- **FR-006-02 [M]** **Inline Canvas Editing**: double-click `heading`, `rich_text`, or `button` directly inside the `iframe` to edit text inline, synced cleanly to Zustand Undo/Redo.
- **FR-006-03 [M]** **Session-Auth Media Picker**: `/admin/builder/media` endpoints (upload + browse `MediaFile`) powering a Media Picker modal inside the React Editor SPA for `image` and `video` blocks.
- **FR-006-04 [M]** **Responsive Breakpoint Style Inspector**: per-viewport (`desktop`, `tablet`, `mobile`) and state (`normal`, `hover`) controls for spacing (`padding_block`, `padding_inline`, `margin_block`), typography (`font_size`, `text_align`), colors (`$token` or hex), borders, and Grid/Flex columns/gap.
- **FR-006-05 [M]** **Global Design Tokens Customizer**: live Token editor drawer in the Builder updating `theme_tokens` and reflecting immediately in the `iframe`.
- **FR-006-06 [M]** **Remaining Free Blocks**: `video` (upload/Aparat/YouTube), `icon`, `icon_list`, `gallery`, `accordion`, `tabs`, `map` (Neshan/OSM), `trust_badges` (Enamad/Samandehi).

### 2.2 Runtime JS Plugin Host & Pro UI (`novera-core` + `novera-builder-pro`)
- **FR-006-07 [M]** Core `main.tsx` exposes `window.__NOVERA_REACT__`, `window.__NOVERA_REACT_DOM__`, and full `NoveraBuilderSDK` (`getDocument`, `getSelectedNode`, `updateNodeSetting`, `updateNodeStyle`, `updateNodeBindings`, `updateNodeConditions`, `subscribe`, `registerSlot`, `registerBlockRenderer`).
- **FR-006-08 [M]** `novera-builder-pro` compiles a real React/TS Vite library bundle (`public/editor.js`) externalizing React to `window.__NOVERA_REACT__`, mounting real interactive UIs:
  - **Dynamic Tag `$bind` Picker** on Inspector fields (`entry.*`, `site.*`, `member.*`, custom fields).
  - **Display Conditions Builder** (nested AND/OR rules: auth, role, locale, UTM, Jalali date range).
  - **Theme Builder Assignment Panel** (Header, Footer, Single, Archive, 404 + priority + conflict indicator).
  - **Pro Blocks**: `pro.slider`, `pro.query_loop`, `pro.testimonials`, `pro.pricing_table`, `pro.countdown`, `pro.popup`, `pro.form`.
  - **Governance UI**: Locked Region toggle & Client-Safe Mode enforcement.
