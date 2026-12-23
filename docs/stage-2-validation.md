# Stage 2 validation

Work is on `test/trait-ci-analysis`. Stage 1 documentation changes are retained. No push, tag, release or database migration change was made.

## Results

Before this stage: **15 tests, 30 assertions**, passing on PHP 8.4.12.

After this stage: **81 tests, 347 assertions**: 47 Livewire trait cases, 19 locale parity cases, and the original 15 cases.

| Runtime | Filament | Laravel | Livewire | Tests | Larastan level 5 |
|---|---|---|---|---|---|
| PHP 8.2.28 | 5.12.7 | 12.78.0 | 4.4.13 | 81 passed / 347 assertions | Passed |
| PHP 8.3.25 | 5.12.7 | 12.78.0 | 4.4.13 | 81 passed / 347 assertions | Passed |
| PHP 8.4.12 | 5.12.7 | 12.78.0 | 4.4.13 | 81 passed / 347 assertions | Passed |

The PHP 8.2 and 8.3 runs used separate temporary copies of the package and freshly resolved dependencies, rather than reusing a lock file generated on PHP 8.4. Larastan resolved to 3.16.0 and PHPStan to 2.4.1. These are local results; GitHub Actions has not been run remotely.

## What the tests exercise

The fixture registers real Filament panels, an Eloquent resource, and a `ListRecords` page using the production trait and header actions. It uses SQLite in memory and Livewire's test harness, with no replacements for the trait's state or action implementations.

The table has a select filter, a ternary filter, searchable and sortable columns, toggleable/reorderable columns (including a grouped-column variant), grouping, pagination and list-page tabs. Both immediate and deferred filters are tested. The fixture explicitly binds individual column searches to the URL, as an application may choose to do. The tenant cases use a second panel configured with an actual tenant model.

Coverage of behavior includes:

- Saving every enabled state part and reading the complete state back from the database.
- Applying saved state and verifying both Livewire state and actual matching/excluded records.
- Initial `?view=` loading, malformed/missing/private IDs, personal defaults, preset defaults and default suppression by URL state.
- Presets and shared views, ownership protections, forged management IDs, and visibility when public sharing is disabled.
- Modified indicators, updating owned views, renaming, reordering, exclusive defaults, sharing toggles and deleting the active view.
- Server-side view limits, unlimited configuration, tenant/table isolation and disabled tenant scoping.
- Removed filters, searches, columns, sorts, groups and tabs, plus default visibility for columns absent from an old saved state.
- Reset behavior, invalid page sizes, all eight remember toggles, modal validation and anonymous-user action visibility.
- Exact flattened translation-key parity against English for every locale directory (19 cases, including English itself).

## Proven bug fixes

Only two runtime changes were made. Both overlap correctness work originally listed for stage 3 and are completed here because the new stage 2 tests proved the bugs.

1. **Default view overwrote a URL containing only individual column searches.** The `does not apply the default over existing URL table state` case, dataset `column searches`, failed before the fix: `activeTableView` was `1`, expected an empty string. `requestHasTableState()` now includes `tableColumnSearches`. The test checks that the bound column-search state survives.
2. **Reset retained a remembered page size.** `resets a remembered page size to the table default` failed before the fix: 25, expected 10. Reset now clears the persisted page-size session preference, obtains Filament's default option, and invokes its normal update hook. The ordinary reset tests also continue to pass for immediate/deferred filters.

Model/query PHPDoc generics were corrected for Larastan; they do not change runtime behavior or method signatures. No public API or configuration key changed.

## Static analysis

`phpstan.neon` includes Larastan and analyses all `src/` files **and the concrete list-page fixture**, so the trait body is actually checked in a Filament host. Level 5 passes on all three PHP versions.

The initial run reported 18 findings. Correct model/query generics resolve the dynamic Eloquent scope and collection typing findings. `treatPhpDocTypesAsCertain: false` retains defensive runtime checks against potentially malformed saved state instead of assuming PHPDoc array shapes prove user data valid.

The commented baseline contains **8 narrowly matched diagnostics** for existing compatibility guards: redundant null fallbacks and method/property-existence checks when analysed specifically inside `ListRecords`. The trait also supports other table hosts, so these guards were retained. No behavior, undefined-method or ownership finding is baselined. New findings and unmatched baseline entries fail analysis.

## Commands and observed outcomes

Commands below omit only log redirection. Repeated full runs during development are condensed.

```bash
composer test
# Before: 15 passed / 30 assertions. Final: 81 passed / 347 assertions.

composer test -- --filter=HasRememberTableTest
# First completed trait run: 39 passed, 1 failed (column-search URL regression).

vendor/bin/pest --filter='resets a remembered page size'
# Before reset fix: 1 failed, 25 did not match expected 10.

vendor/bin/pest --filter='URL table state'
# After fix and explicit fixture URL binding: 6 passed / 12 assertions.

vendor/bin/pest
# Expanded suite: 81 passed / 347 assertions.

composer analyse
# Initially failed (18 findings); final: [OK] No errors.

vendor/bin/phpstan analyse --generate-baseline=phpstan-baseline.neon --no-progress
# After typing corrections: baseline generated with 8 compatibility-guard findings.

composer validate --strict
# composer.json is valid; exit 0.

git diff --check
# Passed; exit 0.

composer test -- --coverage-clover=/tmp/filament-stage2-coverage.xml
# 81 passed / 347 assertions, but WARN: No code coverage driver available.
# No coverage file or percentage was produced.
```

New/changed test PHP files were formatted with `vendor/bin/pint`, passing the explicit file paths under `tests/Feature/`, `tests/Unit/`, `tests/Fixtures/` and `tests/TestCase.php`.

From each isolated copy, the matrix commands were:

```bash
# PHP 8.2 copy:
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer update --prefer-dist --no-interaction --no-progress --with-all-dependencies
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer test
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer analyse

# PHP 8.3 copy:
env PATH="/opt/homebrew/opt/php@8.3/bin:$PATH" /opt/homebrew/opt/php@8.3/bin/php /usr/local/bin/composer update --prefer-dist --no-interaction --no-progress --with-all-dependencies
env PATH="/opt/homebrew/opt/php@8.3/bin:$PATH" /opt/homebrew/opt/php@8.3/bin/php /usr/local/bin/composer test
env PATH="/opt/homebrew/opt/php@8.3/bin:$PATH" /opt/homebrew/opt/php@8.3/bin/php /usr/local/bin/composer analyse
```

All six commands exited 0. The existing PHP 8.2 installation emits an unrelated missing `imagick.so` startup warning; the PHP 8.4 Composer 2.5.1 executable emits deprecation notices. Neither prevented tests or analysis from passing, and system configuration was left untouched.

## CI and limitations

`.github/workflows/tests.yml` runs dependency resolution, Composer validation, tests and analysis for PHP 8.2, 8.3 and 8.4, with Filament as an independent matrix axis (`^5.0` currently). Adding Filament 4 is reserved for stage 3. The workflow also generates a Clover artifact under Xdebug on PHP 8.4 and fails the upload if the report is absent. The workflow YAML was parsed locally using Ruby's YAML parser; remote runner execution remains unverified.

Trait line/branch coverage is **not measured locally**: none of the installed PHP versions has Xdebug or PCOV. No percentage is claimed. Coverage should be reviewed from CI after the maintainer pushes the branch. Local compatibility checks exercised the resolved Filament 5.12.7 release, not every Filament 5 minor or the minimum dependency set. Filament 4, UUID users, panel scoping and the remaining stage 3 work have not been implemented or claimed as verified.

The fixture follows Filament's [resource testing](https://filamentphp.com/docs/5.x/testing/testing-resources) and [action testing](https://filamentphp.com/docs/5.x/testing/testing-actions) APIs.
