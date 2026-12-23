# Final release review

Status: locally reviewed and committed; unpublished. This report supersedes the stage 2, 3 and 4 validation reports for the final source. Those reports remain historical snapshots with their original counts and dependency versions.

## Findings resolved

| Finding | Resolution and regression evidence |
| --- | --- |
| Fresh publication could place optional upgrades before table creation | Upgrade filenames now follow Package Tools' create timestamp. A real `vendor:publish`/`migrate` test failed before the fix and passes with all tags on a fresh database. |
| Manage edits could create duplicate names under case-insensitive database collation | A transaction checks grouped names using the database's collation and raises translated validation before deletions. The NOCASE regression rejects the conflict and preserves both original rows. Existing name swaps remain supported. |
| Applying views dropped nested per-column searches | Dot/undot normalization matches actual column names and discards removed nested columns. The regression failed before the fix and now checks both retained state and matching records. |
| Release history attributed all 19 locales to v1.0.0 | Checked the actual `v1.0.0` tag (`38d2d467f7529447b031d89acbf7bd64f8c3b5d5`): only English/Arabic existed there. The 17 subsequent additions are attributed to v1.1. |

No unresolved blocker was found within the automated review scope. Application-level name validation has no database unique constraint and cannot guarantee uniqueness for concurrent writes.

## Ordered local commits and release cut points

| Commit | Purpose | Independently verified checkpoint |
| --- | --- | --- |
| `cf57dc55c95c10983c51c82621e4e72f8babb259` | Discovery docs, keywords, release history | Original 15 tests / 30 assertions |
| `97b340f3cf96b2712f86112adc5a3bb551d18e0b` | Stages 2–3: tests, CI, analysis, Filament 4, string owners, panel scoping and final safety fixes | **v1.1 source**: 110 tests / 577 assertions and Larastan on Filament 5.12.7 and exact 4.17.5, PHP 8.4 |
| `0acf0e5e3bf4f688ed179eeb543c5f0d321a1a9b` | Stage 4: last-used cache, appearance, copies/revert, dynamic presets, Gate abilities | **v1.2 source**: matrix below |
| Final documentation commit following the above | PR description, release drafts and this review | Documentation links and diff checks |

The branch is `review/release-readiness`; its base before these commits was `5ecc328f6afcd9ce7f1f098b08cb3dd74b0e1fa7`.

To release v1.1 later, use the v1.1 source commit rather than the final branch tip, which includes v1.2 code. Preserve that cut point when merging; squashing the entire branch would require reconstructing a separate v1.1 release branch. The v1.1 draft is currently stored in a later documentation commit and can be copied when preparing that release. No new tags, remote PR, push or release were created.

## Final verification matrix

Each row passed `composer test` with **162 tests / 1,165 assertions** and `composer analyse` with **no errors**:

| PHP | Filament | Result |
| --- | --- | --- |
| 8.2 | 4.17.7 | Pass |
| 8.3 | 4.17.7 | Pass |
| 8.4 | 4.17.7 | Pass |
| 8.2 | 5.12.7 | Pass |
| 8.3 | 5.12.7 | Pass |
| 8.4 | 5.12.7 | Pass |
| 8.2 | 4.17.5 exact minimum | Pass |
| 8.4 | 4.17.5 exact minimum | Pass |

`composer validate --strict` passed on the main tree. Analysis uses Larastan/PHPStan level 5, including the concrete trait fixture, with the existing eight compatibility guards in the baseline; the final fixes did not add baseline suppressions. Tests use actual Filament resources and Livewire, including URL state, ownership boundaries, appearances, Gate enforcement, cache scoping and dynamic presets.

The GitHub Actions configuration contains PHP 8.2–8.4 against both supported Filament majors plus an exact-minimum job, with Xdebug Clover artifacts on PHP 8.4. This is a local matrix result, not evidence of a remote Actions run. No local coverage percentage is claimed. The host emits an existing missing-imagick startup warning on PHP 8.2 and Composer deprecation notices on PHP 8.4; the test/analysis commands nevertheless exited successfully.

Local execution logs are ephemeral `/tmp/filament-final-main.log`, `/tmp/filament-final-{4,5}-php{82,83,84}.log` (the main log covers 5/PHP8.4), `/tmp/filament-final-4-floor-php{82,84}.log` and `/tmp/filament-checkpoint-v1.1{-floor,}-final.log`. Reproduce with isolated dependency installations and `composer test && composer analyse`; do not modify a production application's vendor directory for matrix testing.

## Upgrade rehearsal

`tests/Feature/PublishedMigrationTest.php` performs real publication and migration execution in isolated application directories with SQLite:

1. Publish the create migration and every optional upgrade on a fresh database; execute filename order successfully.
2. Start with the actual v1.0.0 create migration and recorded migration history; retain that file byte-for-byte, apply upgrades, preserve legacy ownership/default/state, and rerun safely.
3. Start from v1.0.0, apply only the v1.1 panel/owner upgrades, then publish only the v1.2 color upgrade and preserve the saved view through both steps.

Fresh installs use the current create migration. Existing installs retain their original create migration. The required panel migration resolves the previously observed missing `panel_id`; v1.2 additionally requires the separate color migration even when panel scoping is already installed. String-keyed owners on old integer schemas require the optional owner widening migration. Multi-panel legacy rows need explicit assignment before reopening the application. The widening rollback intentionally preserves strings; panel/color rollback drops that metadata. Detailed commands are in the [v1.1 draft](releases/v1.1.0.md) and [v1.2 draft](releases/v1.2.0.md).

## Remaining application and release checks

- Rehearse backed-up migrations on the actual production database engine and inspect multi-panel legacy mappings. Automated execution here used SQLite; no MySQL/PostgreSQL server was exercised and no user application database was changed.
- Run remote CI after a separately authorized push. No local coverage percentage substitutes for the configured CI artifacts.
- Capture genuine UI screenshots before replacing the explicit placeholders. Plugin-directory submission and public publishing remain future manual work.
- Review the chosen cache store's persistence/eviction and application Gate definitions before enabling optional features. Defaults leave last-used restoration off and Gate restrictions unset.

Prepared artifacts: [PR description](pull-request.md), [v1.1 release notes](releases/v1.1.0.md), [v1.2 release notes](releases/v1.2.0.md). All release dates remain unset.
