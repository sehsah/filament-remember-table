# Stage 3 validation

Work is on `feature/filament4-string-keys-panels`. All stage 1 and 2 changes are retained. No push, tag, release, or application database migration was performed. Tests use isolated in-memory databases.

## Results

The stage 2 suite had **81 tests / 347 assertions**. The complete suite now has **106 tests / 543 assertions**, including all original tests, 19 translation parity cases, and 25 new compatibility/upgrade cases.

| PHP | Filament | Livewire | Complete test suite | Larastan level 5 |
|---|---|---|---|---|
| 8.2.28 | 4.17.7 | 3.8.15 | 106 passed / 543 assertions | Passed |
| 8.3.25 | 4.17.7 | 3.8.15 | 106 passed / 543 assertions | Passed |
| 8.4.12 | 4.17.7 | 3.8.15 | 106 passed / 543 assertions | Passed |
| 8.2.28 | 5.12.7 | 4.4.13 | 106 passed / 543 assertions | Passed |
| 8.3.25 | 5.12.7 | 4.4.13 | 106 passed / 543 assertions | Passed |
| 8.4.12 | 5.12.7 | 4.4.13 | 106 passed / 543 assertions | Passed |
| 8.2.28 | 4.17.5 (exact floor) | 3.8.15 | 106 passed / 543 assertions | Passed |
| 8.4.12 | 4.17.5 (exact floor) | 3.8.15 | 106 passed / 543 assertions | Passed |

All environments use Laravel 12.78.0, Larastan 3.16.0 and PHPStan 2.4.1. PHP/Filament combinations were checked in separate package copies with appropriate dependencies. The main workspace remains installed on Filament 5.12.7. No additional PHPStan errors were suppressed: the existing eight compatibility-guard diagnostics remain the entire baseline.

## Proven Filament 4 floor

The Composer constraint is **`^4.17.5|^5.0`**. The assumption that any Filament 4 release would work was checked against actual installed packages and the real ListRecords fixture, rather than accepted from API similarities.

- Filament **4.0.0** has the required column-manager method names, but the Livewire 3.8.15 combination failed at rendering: `ViewErrorBag::put()` received a null error bag. All 47 original trait cases failed before the table could be exercised.
- Filament **4.13.2** reproduced that initialization failure in the table-rendering smoke test. Source inspection identifies the transient Livewire data-store binding; the binding becomes a singleton in 4.13.3.
- Filament **4.13.3** initialized and passed 103 of the then-105 cases, but both immediate/deferred reset cases retained the saved column order instead of restoring the table order. Analysis passed, demonstrating why analysis alone was insufficient.
- Filament **4.17.4**, the release immediately before the selected floor, also failed both column-order reset cases.
- Filament **4.17.5** passed the entire final suite and analysis. Its column-manager rendering hook refreshes/synchronizes column state; the corresponding hook is absent from 4.17.4.
- Filament **4.17.7** also passed the complete six-runtime matrix shown above alongside Filament 5.12.7.

This is the first release proven by these tests to preserve all package behavior with the current Livewire 3 dependency set. Every historical patch was not installed and tested. Earlier tested failures were not hidden, worked around in vendor code, or weakened by skipping assertions. Grouping, tabs, column visibility/order, and immediate/deferred filters are exercised in the same production trait tests on both majors. No feature is silently disabled on Filament 4.17.5+.

Old exploratory 4.0.0/4.13.x dependency sets also reported security advisories and are not supported or recommended. Dependency resolution for the supported tested versions reported none; this is not a general security audit.

## Ownership keys and migration strategy

The new create-table stub uses explicit `user_type` and `varchar(36) user_id` columns and keeps the polymorphic owner index. This accommodates integers, UUIDs and ULIDs in one installation. `user_id` remains documented as `int|string` on the model; no integer cast was added.

The optional **`filament-remember-table-user-id-migration`** publish tag widens only the existing `user_id` column. Apps retaining integer IDs do not need it. Its down migration deliberately retains the widened column so rollback cannot turn string owners into invalid integers.

Tests start from a frozen copy of the actual v1.0.0 create-table migration, use a custom table name, preserve a numeric owner's view/state/indexes, and then save views for actual `HasUuids` and `HasUlids` user models. They check the morph relationship, applying/updating views, defaults and string column type. Checking the physical column type avoids relying only on SQLite's permissive integer affinity. The no-op string rollback retains string ownership data.

## Panel scoping and legacy data

Fresh tables include nullable, indexed `panel_id`. The trait stores the current panel ID and applies the new `forPanel()` scope through its base query, covering reads, application by ID, public sharing, ownership queries, defaults, limits and management writes. A missing panel context is scoped to null, not all panels. Disabling tenant scoping does not disable panel isolation.

The **`filament-remember-table-panel-migration`** tag is separate from both the optional ownership conversion and the fresh-install migration tag. It adds the column and assigns legacy rows automatically only when exactly one panel is registered. That preserves single-panel visibility/defaults.

With multiple panels, ownership of legacy rows is ambiguous. Rows remain intact and nullable, and are hidden from panel pages until the maintainer explicitly assigns their stored table keys to intended panels. The README gives the deployment steps and an example mapping query. Existing create-table migrations should not be overwritten. Migrations must run together with deployment of the updated code before serving requests; no zero-downtime schema transition is claimed.

Tests verify another panel's public/default/private data cannot leak into the same page class, forged management IDs cannot modify it, defaults and limits remain independent, and explicit legacy mappings expose rows only in the selected panel. Migration tests also cover no registered panels, repeated panel migration, rollback, and preservation of integer-only installations. Rollback drops the panel index before dropping its column so SQLite can execute it without losing saved rows.

## Correctness and translations

- Save-name validation queries the authenticated user's table/tenant/panel scope. Repeater name validation prevents duplicates among managed views, with the same translated message. Unchanged names, name swaps and reuse by other users/tables/tenants/panels remain valid. Existing data is not renamed or deleted and no unique database index is imposed on legacy rows. This is application validation, not a concurrency uniqueness guarantee.
- Saving a public flag now checks `allow_public_views` in the server callback. A regression test passes a forged `is_public = true` directly to that callback while sharing is disabled and verifies a private row is saved.
- The save callback halts if the authenticated model is missing, including when authentication expires after the action was constructed. The test verifies the normal Filament `Halt` exception and no inserted row.
- The two stage 2 fixes (column-search URL precedence and resetting records per page) are retained unchanged and their tests pass on both Filament majors.
- The new `validation.unique_name` string is included in every one of the 19 locales; the existing parity tests still pass. No new configuration key or required plugin registration was introduced.

## Commands and checks

The main workspace checks, omitting only output redirection, were:

```bash
composer update --lock --no-interaction --no-progress
composer test
composer analyse
composer validate --strict
git diff --check
```

Final outcomes: Composer validation and whitespace checks exit 0; tests report 106 passing / 543 assertions; analysis reports `[OK] No errors`.

Each isolated Filament 4 copy had its Composer requirement set to `4.0.0`, `4.13.2`, `4.13.3`, `4.17.4`, `4.17.5`, or `^4.17.5` for the corresponding probe. Dependency resolution used:

```bash
composer update --prefer-dist --no-interaction --no-progress --with-all-dependencies
composer test
composer analyse
```

The explicit failure probes were:

```bash
# 4.13.2: fails at rendering before any assertions.
vendor/bin/pest --filter='renders a real resource table'

# 4.17.4: both immediate/deferred cases fail on column order.
vendor/bin/pest --filter='resets table state'
```

PHP 8.2/8.3 runs selected the installed interpreter in each isolated copy:

```bash
# On each PHP 8.2 Filament copy:
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer test
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer analyse

# On each PHP 8.3 Filament copy:
env PATH="/opt/homebrew/opt/php@8.3/bin:$PATH" /opt/homebrew/opt/php@8.3/bin/php /usr/local/bin/composer test
env PATH="/opt/homebrew/opt/php@8.3/bin:$PATH" /opt/homebrew/opt/php@8.3/bin/php /usr/local/bin/composer analyse
```

New Filament 4 PHP 8.2/8.3 copies ran the same dependency-update command with their respective PHP interpreter prefixes before testing. The additional exact-floor PHP 8.2 run also completed successfully, using:

```bash
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /bin/sh -c 'composer require "filament/filament:4.17.5" --no-update --no-interaction && composer update --prefer-dist --no-interaction --no-progress --with-all-dependencies && composer test && composer analyse'
# 106 passed / 543 assertions; analysis: [OK] No errors; exit 0.
```

 New/changed test files, migration stubs and the service provider were formatted with `vendor/bin/pint` using explicit file paths. The new test files also pass when run together by filename:

```bash
vendor/bin/pest tests/Feature/CompatibilityTest.php tests/Feature/UpgradeMigrationTest.php
# 25 passed / 196 assertions.
```

The GitHub Actions YAML and its seven-job matrix were parsed/checked locally with Ruby YAML. CI has PHP 8.2/8.3/8.4 crossed with latest-compatible Filament 4/5, plus an exact 4.17.5 floor job on PHP 8.2. It runs validation, tests and analysis, and retains the PHP 8.4 Clover artifact step for both majors.

## Limits of verification

GitHub Actions has not been run remotely; no push was authorized or performed. Database migration execution was tested on SQLite only. MySQL/PostgreSQL servers, production app migrations, every older Filament 5 minor, and Laravel 11 were not exercised. PHP 8.2 emits an existing missing-Imagick startup warning, and the local Composer 2.5.1 emits PHP 8.4 deprecation notices; tests/analysis still exit 0 and system configuration was not changed. Local code coverage remains unmeasured because Xdebug/PCOV is not installed. Stage 4 has not begun.

Reference documentation reviewed: [Filament 4 upgrade guide](https://filamentphp.com/docs/4.x/upgrade-guide), [Filament 5 upgrade guide](https://filamentphp.com/docs/5.x/upgrade-guide), and [Laravel migrations](https://laravel.com/docs/12.x/migrations). Version-floor conclusions above come from installed-version tests and source inspection, rather than a blanket API-compatibility claim.
