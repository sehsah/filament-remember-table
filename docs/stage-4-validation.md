# Stage 4 validation

Work is on `feature/daily-use-views`. All changes from stages 1–3, including the two stage 2 correctness fixes and the Filament 4 floor, are retained. No push, tag, release, or migration against the user's demo/application database was performed.

## Results

Before this stage: **106 passing tests / 543 assertions**. After this stage: **157 passing tests / 1113 assertions**. The extra assertions include rendering all 324 offered Heroicon SVG assets, in addition to the state, permission, preference and migration assertions.

| PHP | Filament | Livewire | Tests | Larastan level 5 |
|---|---|---|---|---|
| 8.2.28 | 4.17.7 | 3.8.15 | 157 passed / 1113 assertions | Passed |
| 8.3.25 | 4.17.7 | 3.8.15 | 157 passed / 1113 assertions | Passed |
| 8.4.12 | 4.17.7 | 3.8.15 | 157 passed / 1113 assertions | Passed |
| 8.2.28 | 5.12.7 | 4.4.13 | 157 passed / 1113 assertions | Passed |
| 8.3.25 | 5.12.7 | 4.4.13 | 157 passed / 1113 assertions | Passed |
| 8.4.12 | 5.12.7 | 4.4.13 | 157 passed / 1113 assertions | Passed |
| 8.2.28 | 4.17.5 (exact floor) | 3.8.15 | 157 passed / 1113 assertions | Passed |
| 8.4.12 | 4.17.5 (exact floor) | 3.8.15 | 157 passed / 1113 assertions | Passed |

The Composer constraint remains `^4.17.5|^5.0`. Tests use Laravel 12.78.0 and in-memory SQLite. Analysis uses Larastan 3.16.0 / PHPStan 2.4.1 and checks the production trait through the real ListRecords fixture. No new baseline suppression was added; the eight existing compatibility-guard diagnostics remain unchanged. The main workspace stays installed on Filament 5.12.7.

## Feature 1: remember the last-used view

**Built:** `remember_last_used_view = false` opts out by default, preserving existing personal/preset default behavior. `last_used_cache_store = null` selects the application's configured default Laravel cache store. Turning the feature on remembers both database views and preset keys across requests, using a key scoped by user morph type + string-normalized user ID + table key + tenant ID + panel ID. Preferences remain per tenant even when the saved-view tenant scope is disabled.

The initial-load order is explicit URL table state, explicit view link, last-used choice, personal default, then preset default. Explicit URL state now takes precedence even when `?view=` is also present. Invalid explicit view links retain the existing behavior of clearing the active choice without substituting a different view. Deleted/inaccessible last-used choices fall back safely. Reset clears the preference. Saving a new active view remembers its new key.

**Storage/default rationale:** Laravel cache avoids adding another preference table or requiring plugin registration. Default off avoids changing the table a returning user sees unexpectedly. The application needs a configured persistent store (file/Redis/database) for cross-request persistence; the array driver is used only in tests. Preference reads/writes happen on initial selection or explicit view changes, not a render hook. A stored key is only written when its value changes. Cache eviction/clearing safely restores normal default behavior.

**Tests:** explicit URL state versus `?view=` versus the last choice, filters/search/column searches/sort/tab/page-size precedence, last choice before defaults, deleted/private/removed preset fallback, per-user/table/panel/tenant isolation, a separate named cache store, remembering a newly saved view, resetting the preference, and restoring it with default application disabled. A real cache event listener verifies one write for the first choice, none for re-applying it, changing table state, rendering, reloading, or invalid IDs, and another write only for a different choice.

**Migration:** no preference-table migration; use an existing Laravel cache store. Cross-browser persistence was not exercised in a browser; the tests exercise multiple initial Livewire requests sharing a scoped store.

## Feature 2: icons and colors

**Built:** save and management modals include an optional asynchronous, searchable outline-Heroicon picker with real SVG previews and a bounded 30-result search. Searches accept human-readable English names or canonical asset identifiers. Six standard Filament color choices require no custom theme. The dropdown displays the chosen icon/color, while unset appearance retains the previous check/eye and active/gray defaults. Existing non-picker icons may be retained when managing their own rows. Presets gain `color()` / `getColor()` metadata without changing serialized table state.

**Tests:** modal save/update/clearing, action icon/color values, preset appearance, rejecting unknown icon/color values and supplied markup, preserving a legacy mini icon, bounded case-insensitive search, canonical-identifier search, escaped unknown labels, and genuine rendering of every offered SVG.

**Migration:** new installations include nullable `color` in the create-table stub. Existing installations, including those that already applied the panel upgrade, must run:

```bash
php artisan vendor:publish --tag="filament-remember-table-color-migration"
php artisan migrate
```

The tag is separate from fresh-install, panel and optional string-owner migrations. Tests verify publication metadata, nullable fresh schema, repeated upgrade safety, legacy icons/state preservation, and rollback without deleting views. The color rollback removes only color metadata. Legacy ownership/panel upgrade tests explicitly apply this new required column before exercising the current save/manage actions.

## Feature 3: revert and save as my copy

**Built:** modified owned and read-only views expose `revertTableViewAction()`. Owned views keep Update current view. Presets/shared views expose `saveTableViewAsCopyAction()`, reusing normal save validation, current-state capture, limits and authorization. A copy starts private and non-default, becomes the active owned view, and leaves the source untouched. Supported source appearance is prefilled; custom preset colors outside the user color selector are not preselected as invalid options.

**Tests:** owned-view revert restores saved state, does not write the stored view state, and clears the modified indicator. Shared/preset copies store the edited current state under the current owner, protect the original, retain supported shared appearance, start private, enforce limits, respect create authorization, and handle custom preset colors.

**Migration:** no separate schema beyond color. No tabs bar, team/role sharing or import/export was added.

## Feature 4: dynamic preset filters

**Built:** `PresetView::filters()` accepts an array or a zero-argument Closure returning an array. Array usage and the serialized state shape stay compatible. The UI resolves closures when a preset is applied, including reverting it. A locked Livewire snapshot of the applied preset state keeps modified comparisons stable across later requests/date changes, and avoids evaluating developer closures during rendering. The README demonstrates a `created_at` filter with `DatePicker::make('from')` and a rolling seven-day cutoff.

**Tests:** lazy closure evaluation and repeated explicit state resolution, actual date-filter changes and matching/excluded database records, one evaluation on initial URL/default loading, no re-evaluation for a refresh or modified check after time advances, re-evaluation on revert, and rejecting client changes to the locked snapshot. Preset colors do not alter table state.

**Migration:** none. Copies store the current evaluated state; they do not serialize PHP closures into the database.

## Feature 5: optional authorization

**Built:** `authorization.create`, `.share` and `.set_default` accept optional Laravel Gate ability names. Each defaults to null, preserving existing authenticated-user behavior. Gates receive the authenticated user, table key, current tenant ID and current panel ID. Ability names keep the config serializable for `config:cache`, while application-defined Gates integrate with existing policies/permissions without package registration.

Controls are hidden when denied and permissions are checked in the server callbacks. Denied creation halts before insertion, including copies. Denied sharing/default flags cannot be forged into a newly created view. Renaming/styling existing views preserves protected sharing/default values when permission to change them is absent. Global `allow_public_views = false` remains stronger than a permitting share Gate. An undefined configured ability denies access.

**Tests:** hidden create/copy controls and direct server callback denial, actual Gate context, hidden sharing/default fields, forged flags, preserved existing flags during management, global prohibition versus a permitting Gate, undefined ability safety, and existing default/null-Gate behavior through all earlier suites.

**Migration:** none. The README shows opt-in ability names and a Gate using an existing application policy.

## Feature 6: docs and translations

The README includes opt-in configuration, precedence, storage tradeoffs, the new migration step, icon/color usage, revert/copy behavior, dynamic-filter examples and authorization examples. CHANGELOG Unreleased records the additions. Eleven new interface translation keys were added to each of the 19 locales; parity passes. Heroicon catalog names remain canonical English asset names, documented for searching.

## Commands and review

Main workspace checks, with log redirection omitted:

```bash
composer test
# Before stage 4: 106 passed / 543 assertions.
# Final: 157 passed / 1113 assertions.

composer analyse
# [OK] No errors, level 5, unchanged baseline.

composer validate --strict
# composer.json is valid; exit 0.

git diff --check
# Passed; exit 0.
```

Source/test PHP files were formatted with `vendor/bin/pint` using explicit paths. Existing trait formatting was retained to avoid unrelated formatting changes. Configuration and README examples use the same keys as the implementation. The existing seven-job CI matrix (PHP 8.2–8.4 with both majors, plus exact Filament 4.17.5 on PHP 8.2) was retained and parsed/verified with Ruby YAML.

Initially, old temporary matrix folders had incomplete vendor trees: Pest's executable target and autoloaded files were missing. Those infrastructure runs are not counted as passing tests. The incomplete trees were preserved under `.vendor-incomplete-stage4`, then each isolated copy was repaired with a clean install from its existing lock file:

```bash
composer install --prefer-dist --no-interaction --no-progress
composer test
composer analyse
```

PHP 8.2/8.3 copies ran Composer using their actual installed interpreters, for example:

```bash
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer install --prefer-dist --no-interaction --no-progress
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer test
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /opt/homebrew/opt/php@8.2/bin/php /usr/local/bin/composer analyse
```

The same three commands with `php@8.3` selected PHP 8.3. For the additional latest-compatible Filament 4/PHP 8.2 cell, after the exact-floor run, the isolated copy was updated and retested with:

```bash
env PATH="/opt/homebrew/opt/php@8.2/bin:$PATH" /bin/sh -c 'composer require "filament/filament:^4.17.5" --no-update --no-interaction && composer update --prefer-dist --no-interaction --no-progress --with-all-dependencies && composer test && composer analyse'
# Resolved Filament 4.17.7; 157 passed / 1113 assertions; analysis passed; exit 0.
```

All eight final matrix combinations in the table produced actual Pest summaries and successful analysis, rather than relying only on a process exit code. Detailed local logs use `/tmp/filament-stage4-*` names.

## Limits

No GitHub Actions run or release was triggered. No migration was executed against the user's MySQL demo database; automated migration execution covers SQLite only. Browser interaction, screenshots/visual layout, MySQL/PostgreSQL execution, Laravel 11 and every historical Filament 5 minor were not verified. Server-rendered modals, selected metadata and SVG assets were exercised through real Filament/Livewire tests. Local coverage remains unmeasured because Xdebug/PCOV is absent; CI retains the Clover generation/upload step. Existing PHP 8.2 Imagick startup warnings and old Composer deprecation notices do not prevent tests/analysis from passing; system configuration was left unchanged.

References reviewed: [Filament 4 Select](https://filamentphp.com/docs/4.x/forms/select), [Laravel authorization](https://laravel.com/docs/12.x/authorization), and [Laravel cache](https://laravel.com/docs/12.x/cache).
