# Novera Theme Contract

Themes in Novera CMS are **presentation-only** packages stored under `extensions/themes/<slug>/`. A theme must not contain business logic, database migrations, or content data.

## Required Structure

```text
extensions/themes/<slug>/
├── theme.json
├── tokens.json          (optional, CSS variable overrides for light/dark)
├── views/
│   ├── layouts/
│   │   └── app.blade.php
│   └── storefront/
│       ├── archive.blade.php
│       ├── single.blade.php
│       └── search.blade.php
└── public/              (optional static assets)
```

## `theme.json` Schema

```json
{
  "id": "novera-default",
  "name": "Novera Default Persian",
  "version": "0.1.0",
  "author": "Novera CMS",
  "min_core": "0.1.0",
  "parent": null,
  "rtl": true,
  "supports": ["dark-mode", "child-theme", "page-builder", "multilingual"]
}
```

## Rules
1. Views are resolved through the `theme::` namespace with automatic fallback to `novera-default`.
2. Installing or switching a theme must never modify or delete user content (`entries`, `builder_documents`, `menus`).
3. Theme CSS tokens use `--nv-*` custom properties and respect RTL logical properties (`margin-inline`, `padding-inline`, zero `letter-spacing` on Persian text).
4. Uploaded theme ZIPs use the same super-admin, Sudo, size, file-count, and symlink/path guards as plugins.
