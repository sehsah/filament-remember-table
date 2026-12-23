# Filament Remember Table

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sehsah/filament-remember-table.svg?style=flat-square)](https://packagist.org/packages/sehsah/filament-remember-table)
[![License](https://img.shields.io/packagist/l/sehsah/filament-remember-table.svg?style=flat-square)](LICENSE.md)

Save and restore named Filament table views, so users can return to their filters, search, sorting and columns in one click.

- Save, switch, update, rename, reorder and delete views from a header dropdown.
- Open a personal default view automatically, or offer presets defined in code.
- Share public views and link directly to a view with `?view=12`.
- Remember grouping, column visibility and order, and list-page tabs; optionally remember page size.
- Keep views separate per panel and per tenant in multi-tenant apps.
- Available in 19 languages, including English and Arabic.

## Installation

```bash
composer require sehsah/filament-remember-table
php artisan filament-remember-table:install
```

The install command publishes the config and migration and asks to run the migration. You can also do it by hand:

```bash
php artisan vendor:publish --tag="filament-remember-table-config"
php artisan vendor:publish --tag="filament-remember-table-migrations"
php artisan migrate
```

## Minimal usage

Add the trait to a page that has a table (usually a resource's list page) and put the actions in the header:

```php
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Sehsah\FilamentRememberTable\Concerns\HasRememberTable;

class ListOrders extends ListRecords
{
    use HasRememberTable;

    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getTableViewActions(),
            CreateAction::make(),
        ];
    }
}
```

That's it. A **Views** button appears in the page header.

## Compatibility

- PHP `^8.2` (8.2 and later PHP 8.x releases).
- Filament `^4.17.5` or `^5.0` (Livewire 3 or 4 respectively).
- Integer, UUID and ULID user keys. New installations store ownership keys as strings.

The tested Filament 4 floor is 4.17.5: earlier tested releases failed table initialization or column-order reset. This floor is based on running the real resource/trait tests, including column management, grouping, tabs and deferred filters. See [the compatibility report](docs/stage-3-validation.md) for exact versions and results.

## Upgrading from v1.0.0

New installations only need the normal installer above. Existing installations should back up the saved-view table and deploy the package update together with the panel migration before serving requests with the new code:

```bash
php artisan vendor:publish --tag="filament-remember-table-panel-migration"
php artisan migrate
```

The panel migration adds nullable `panel_id`. If exactly one Filament panel is registered when the migration runs, existing views are assigned to it automatically, preserving their visibility and defaults. New views are stored and queried in the current panel. Sharing, defaults, names and limits are independent per panel; sharing is still subject to tenant scoping.

**Multiple panels:** legacy rows cannot be assigned safely from the old schema. They remain in the database with `panel_id = null` and are hidden from panel pages until you map them explicitly. Before reopening the app, assign each set of legacy rows to its intended panel. For example, in Tinker (replace the table key and panel ID with your app's values):

```php
DB::table(config('remember-table.table_name', 'remember_table_views'))
    ->whereNull('panel_id')
    ->where('table_key', YourListPage::class)
    ->update(['panel_id' => 'admin']);
```

If you override `getTableViewsKey()`, use that stored key instead of the page class. A legacy view can belong to one panel; users can save separate views in other panels. When no panel is registered, rows remain nullable and available only in a context without a current panel. Do not expose nullable legacy rows as a fallback in every panel.

**UUID / ULID users on existing installations:** publish this additional, optional migration before saving views for string-keyed users, then migrate:

```bash
php artisan vendor:publish --tag="filament-remember-table-user-id-migration"
php artisan migrate
```

It widens `user_id` from a big integer to `varchar(36)`, preserving numeric IDs, indexes and view data. Apps using integer user IDs can keep the existing column. Review and test the migration on your database engine before deployment; the automated migration tests use SQLite. You may publish all required upgrade tags first and run `migrate` once. Keep your existing create-table migration; do not overwrite or republish it with `--force`.

The user-ID migration deliberately keeps string IDs on rollback: converting UUID/ULID owners back to integers would lose ownership data. The panel migration's rollback removes panel assignments while retaining saved-view rows.

## Screenshots

**Placeholders — genuine UI screenshots have not been captured yet.** The image paths below are reserved for captures from a real Filament 5 application; no mock UI images are supplied.

| Capture | Placeholder image reference |
|---|---|
| Views dropdown open | `![Views dropdown open](docs/screenshots/views-dropdown.png)` |
| Save-view modal | `![Save-view modal](docs/screenshots/save-view-modal.png)` |
| Manage-views modal | `![Manage-views modal](docs/screenshots/manage-views-modal.png)` |

To capture these images, install the package in a Filament 5 app, follow the minimal usage example above, migrate the database, and sign in. Save two named views, then capture the open **Views** dropdown, the save-view modal, and the manage-views modal using sample data. Put the PNGs in [`docs/screenshots/`](docs/screenshots/README.md) and replace the placeholder references above with rendered Markdown images. See the capture guide for details.

## Usage details

### Preset views

Views defined in code show up for everyone and can't be edited or deleted by users:

```php
use Sehsah\FilamentRememberTable\PresetView;

public function getPresetTableViews(): array
{
    return [
        PresetView::make('Pending orders')
            ->icon('heroicon-o-clock')
            ->filters(['status' => ['value' => 'pending']])
            ->sort('created_at', 'desc')
            ->default(), // used when the user has no default of their own

        PresetView::make('Big spenders')
            ->filters(['total' => ['total_from' => 1000]])
            ->hiddenColumns(['notes'])
            ->visibleColumns(['customer.email'])
            ->grouping('customer.name'),
    ];
}
```

`filters()` takes the raw filter form state, keyed by filter name. For a `SelectFilter` or `TernaryFilter` that is `['value' => ...]`; for a multiple `SelectFilter` it is `['values' => [...]]`; for a custom filter it is whatever its form fields are named.

Other preset options: `search()`, `tab()` (a key from the list page's `getTabs()`), `perPage()` and `key()` (a stable id for the URL).

### Several tables on one page

Views are stored per page class. If you reuse the same page class for different tables, override the key:

```php
public function getTableViewsKey(): string
{
    return static::class . ':' . $this->type;
}
```

## What is saved

| Part | Config key | Default |
|---|---|---|
| Filters | `filters` | on |
| Global search | `search` | on |
| Per-column searches | `column_searches` | on |
| Sort column and direction | `sort` | on |
| Grouping | `grouping` | on |
| Column visibility and order | `columns` | on |
| List page tab | `tab` | on |
| Records per page | `per_page` | off |

Turn parts on or off in `config/remember-table.php` under `remember`.

Saved views are validated when they are applied: filters, columns, groups and tabs that no longer exist on the table are ignored, and columns you added after a view was saved still show up.

## Translations

English, Arabic, Azerbaijani, Turkish, Russian, Ukrainian, Uzbek, German, French, Spanish, Portuguese (Brazil), Dutch, Italian, Persian, Hindi, Indonesian, Malay, Polish and Chinese (Simplified) translations are included. RTL contexts are supported where applicable.

## Configuration

```php
return [
    'table_name' => 'remember_table_views',
    'model' => \Sehsah\FilamentRememberTable\Models\TableView::class,

    'remember' => [ /* see table above */ ],

    'allow_public_views' => true,        // "Share with everyone" toggle
    'apply_default_view_on_load' => true,
    'scope_to_tenant' => true,           // separate views per Filament tenant
    'max_views_per_table' => 50,         // per user; null for no limit
];
```

## How it behaves

- **Default view**: applied when a user opens the table, unless the URL already has table state (`?filters=`, `?search=`, `?sort=`, `?tab=`...), so links to a filtered table keep working.
- **Modified indicator**: after applying a view, changing the table shows `View name (modified)` on the button, and **Update current view** appears for owned views.
- **Shared views**: other users can apply them, and they are labelled *Shared*. Only the owner can update, rename or delete them.
- **Reset table**: clears the active view and puts the table back to its defaults.

## Customizing the actions

Each action is a normal Filament action. To tweak one, alias the trait method and wrap it:

```php
use HasRememberTable {
    saveTableViewAction as baseSaveTableViewAction;
}

public function saveTableViewAction(): \Filament\Actions\Action
{
    return $this->baseSaveTableViewAction()->modalWidth('lg');
}
```

Available: `saveTableViewAction()`, `updateTableViewAction()`, `manageTableViewsAction()`, `resetTableViewAction()`.

## Testing

```bash
composer test
composer analyse
```

Feature tests run a real Filament resource list page with Livewire on an in-memory SQLite database. GitHub Actions checks PHP 8.2, 8.3 and 8.4 with Filament 4 and 5. Larastan runs at level 5 and analyses the trait through its concrete list-page fixture; the baseline only covers existing compatibility guards.

With Xdebug or PCOV enabled, you can generate coverage locally:

```bash
XDEBUG_MODE=coverage composer test -- --coverage-clover=coverage.xml
```

See the [stage 2](docs/stage-2-validation.md) and [stage 3](docs/stage-3-validation.md) validation reports for verified results and known limitations.

## Roadmap

- Team-level sharing (share with specific roles or users)
- Record count badges on views
- Views as tabs above the table
- A panel page listing all views
- Import / export views as JSON

## Changelog

See [CHANGELOG](CHANGELOG.md).

## License

The MIT License (MIT). See [License File](LICENSE.md).
