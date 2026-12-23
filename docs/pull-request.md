# Support Filament 4 and safer upgrades, then add daily-use saved views

Release PR for the combined v1.2.0 update; v1.1.0 will not be published separately.

Existing v1.0.0 installations need additive schema upgrades to keep saved views available under panel scoping. This change supports Filament 4.17.5+ and 5, integer/UUID/ULID owners, scoped duplicate-name validation and safe upgrade publication. It also adds opt-in last-used restoration, appearance controls, copies, revert actions, dynamic presets and optional Gate abilities.

The changes are split into independently usable release checkpoints:

- `cf57dc5`: discovery documentation, keywords and corrected release history.
- `97b340f`: v1.1 compatibility, safety, tests, CI and static analysis.
- `0acf0e5`: v1.2 daily-use features and their tests.
- Final documentation commit: review evidence, this description and draft release notes.

## Upgrade requirements

From v1.0.0, publish and run the panel migration before enabling v1.1 code. For v1.2, also publish and run the color migration, including when the panel migration already ran. UUID/ULID owners on old schemas need the optional user-ID widening migration. Preserve the existing create migration and published configuration. Multi-panel installations must explicitly assign legacy nullable panel rows before reopening the application. See the [v1.1](releases/v1.1.0.md) and [v1.2](releases/v1.2.0.md) drafts for commands.

## Validation

The final source passes 162 tests / 1,165 assertions and level 5 Larastan on Filament 4.17.7 and 5.12.7 with PHP 8.2, 8.3 and 8.4, plus exact Filament 4.17.5 with PHP 8.2 and 8.4. The independent v1.1 checkpoint passes 110 tests / 577 assertions on Filament 5.12.7 and exact 4.17.5 with PHP 8.4. Composer metadata validation passes.

Regression tests cover real published migration ordering, unchanged v1.0.0 create migrations, direct and staged upgrades, database-collation name conflicts with atomic rollback, and nested column searches. See [the final review](final-review.md).

## Review limits

Migration execution was automated on SQLite; production MySQL/PostgreSQL upgrades still need an application rehearsal. Name uniqueness is application validation without a database uniqueness constraint or a concurrent-write guarantee. GitHub Actions has not been run remotely; local coverage percentage and real UI screenshots are unavailable. Last-used storage follows the selected cache store's persistence and eviction behavior. Merge and publication follow successful GitHub Actions checks.
