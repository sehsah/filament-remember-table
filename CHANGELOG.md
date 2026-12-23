# Changelog

## Unreleased

### Planned v1.1 — compatibility and safety

- Support Filament 4.17.5+ alongside Filament 5 with PHP 8.2–8.4 CI and level 5 Larastan.
- Add Livewire trait coverage, locale key parity checks and publication-to-migration upgrade tests.
- Support integer, UUID and ULID owners on new installs, with an optional migration for existing string-keyed users.
- Scope saved views, sharing, defaults and limits per panel; publish a separate upgrade with single-panel legacy backfill.
- Validate duplicate names within the user's table/tenant/panel scope. Management follows database collation and rolls back conflicting edits atomically.
- Keep optional published migrations after the create-table migration when publishing all tags on a fresh install.
- Enforce disabled public sharing server-side and safely halt saves without authentication.
- Restore nested per-column searches, discarding removed nested columns.
- Preserve URL column searches when deciding whether to apply defaults; reset records per page to the table default.
- Expand available translations from English/Arabic to 19 locales (17 added after the v1.0.0 tag).
- Improve the README quick start, compatibility information, screenshot capture guidance and Packagist keywords.

## v1.0.0 - 2026-09-30

- Save the current table state as a named view (filters, search, column searches, sort, grouping, column visibility and order, list-page tab, optional page size).
- Apply, update, rename, reorder and delete views from a dropdown in the page header.
- Default view per user, applied when the table opens.
- Preset views defined in code.
- Share views with every panel user.
- Active view kept in the URL (`?view=`) for shareable links.
- Multi-tenancy scoping.
- English and Arabic translations.
