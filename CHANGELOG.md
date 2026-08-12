# Changelog

All notable changes to `randysetiawan/filament-jspreadsheet` are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-08-12

First release.

### Added

- `JSpreadsheet` form field for Filament v5, backed by jSpreadsheet CE.
- Column classes: `TextColumn`, `NumericColumn`, `DropdownColumn`, `CalendarColumn`,
  `CheckboxColumn`, `HiddenColumn`, with a shared fluent API (`label`, `width`, `readOnly`,
  `align`, `wordWrap`, `highlight`, `background`, `colors`, `extraOptions`).
- Per-cell coloring with the text colour derived from the background by WCAG relative luminance,
  applied per value, per column, or pushed from the server at runtime.
- Draft autosave to `localStorage`, with a redaction list, a TTL, and a translated restore prompt.
- `RowSynchronizer` — diff-persist grid rows to a `hasMany`/`morphMany` relation in one
  transaction, with per-cell validation errors carrying the grid row index.
- `GridConfig` builder for using the grid outside a form, plus the
  `<x-filament-jspreadsheet::grid>` Blade component.
- `InteractsWithJSpreadsheet` trait for server-to-grid messaging.
- Dark mode for the grid, in-cell editors, and the jSuites dropdown, calendar and context-menu
  popups; every colour exposed as a CSS custom property.
- Pre-built ESM asset bundle registered through `FilamentAsset`, lazily loaded via `x-load`.
- English and Indonesian translations.
- Verification scripts under `verification/` (97 assertions).

[Unreleased]: https://github.com/randysetiawan-seo/filament-jspreadsheet/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/randysetiawan-seo/filament-jspreadsheet/releases/tag/v1.0.0
