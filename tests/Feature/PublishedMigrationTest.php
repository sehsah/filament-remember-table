<?php

use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Sehsah\FilamentRememberTable\FilamentRememberTableServiceProvider;
use Sehsah\FilamentRememberTable\Models\TableView;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Pages\ListOrders;
use Sehsah\FilamentRememberTable\Tests\Fixtures\User;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('test'));
    Filament::bootCurrentPanel();
    $this->actingAs(User::create(['name' => 'Upgrade owner']));
    Carbon::setTestNow('2026-12-22 12:00:00');

    $root = sys_get_temp_dir().'/filament-published-'.Str::random(16);
    config()->set('testing.review_database_root', $root);
    config()->set('testing.original_database_path', database_path());
    $this->app->useDatabasePath($root.'/database');
    File::makeDirectory(database_path('migrations'), 0755, true);
});

afterEach(function () {
    $root = config('testing.review_database_root');
    $this->app->useDatabasePath(config('testing.original_database_path'));
    Carbon::setTestNow();
    File::deleteDirectory($root);
});

function publishReviewUpgradeMigrations($test, ?array $tags = null): void
{
    // Re-register publication targets after selecting an isolated application path.
    app()->getProvider(FilamentRememberTableServiceProvider::class)->boot();
    $test->artisan('vendor:publish', ['--tag' => $tags ?? [
        'filament-remember-table-migrations',
        'filament-remember-table-panel-migration',
        'filament-remember-table-user-id-migration',
        'filament-remember-table-color-migration',
    ]])->assertSuccessful();
}

it('runs all published migrations on a fresh database in filename order', function () {
    Schema::drop('remember_table_views');
    publishReviewUpgradeMigrations($this);
    $files = glob(database_path('migrations/*.php'));
    sort($files);
    expect($files)->toHaveCount(4)
        ->and(basename($files[0]))->toContain('create_remember_table_views_table');

    $this->artisan('migrate', ['--database' => 'testing', '--path' => database_path('migrations'), '--realpath' => true])->assertSuccessful();
    expect(Schema::hasColumns('remember_table_views', ['user_id', 'panel_id', 'color']))->toBeTrue()
        ->and(Schema::getColumnType('remember_table_views', 'user_id'))->toBe('varchar');
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Fresh'])->assertHasNoActionErrors();
    expect(TableView::sole()->panel_id)->toBe('test');
});

it('upgrades published v1.0 migrations without overwriting or rerunning the original create migration', function () {
    config()->set('remember-table.table_name', 'published_legacy_views');
    $legacyFile = __DIR__.'/../Fixtures/migrations/create_legacy_table.php';
    $legacyName = '2026_09_30_000000_create_remember_table_views_table';
    File::copy($legacyFile, database_path('migrations/'.$legacyName.'.php'));
    $migration = require $legacyFile;
    $migration->up();
    $legacy = TableView::create([
        'user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => ListOrders::class,
        'name' => 'Legacy default', 'state' => ['search' => 'legacy state'], 'is_default' => true,
    ]);
    $repository = app('migration.repository');
    if (! $repository->repositoryExists()) {
        $repository->createRepository();
    }
    $repository->log($legacyName, 1);

    publishReviewUpgradeMigrations($this);
    expect(File::get(database_path('migrations/'.$legacyName.'.php')))->toBe(File::get($legacyFile));
    $manager = Filament::getFacadeRoot();
    $panel = Filament::getPanel('test');
    Filament::partialMock()->shouldReceive('getPanels')->once()->andReturn(['test' => $panel]);
    try {
        $this->artisan('migrate', ['--database' => 'testing', '--path' => database_path('migrations'), '--realpath' => true])->assertSuccessful();
    } finally {
        Filament::swap($manager);
    }
    expect($legacy->fresh()->state)->toBe(['search' => 'legacy state'])
        ->and($legacy->fresh()->panel_id)->toBe('test')
        ->and($legacy->fresh()->user->is(auth()->user()))->toBeTrue();
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $legacy->id)->assertSet('tableSearch', 'legacy state');
    $this->artisan('migrate', ['--database' => 'testing', '--path' => database_path('migrations'), '--realpath' => true])->assertSuccessful();
});

it('upgrades v1.0 through v1.1 and then applies only the v1.2 color migration', function () {
    config()->set('remember-table.table_name', 'staged_legacy_views');
    $legacyFile = __DIR__.'/../Fixtures/migrations/create_legacy_table.php';
    $legacyName = '2026_09_30_000000_create_remember_table_views_table';
    File::copy($legacyFile, database_path('migrations/'.$legacyName.'.php'));
    $migration = require $legacyFile;
    $migration->up();
    $legacy = TableView::create([
        'user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => ListOrders::class,
        'name' => 'Legacy default', 'state' => ['search' => 'kept'], 'is_default' => true,
    ]);
    $repository = app('migration.repository');
    if (! $repository->repositoryExists()) {
        $repository->createRepository();
    }
    $repository->log($legacyName, 1);
    publishReviewUpgradeMigrations($this, [
        'filament-remember-table-migrations',
        'filament-remember-table-panel-migration',
        'filament-remember-table-user-id-migration',
    ]);
    $manager = Filament::getFacadeRoot();
    $panel = Filament::getPanel('test');
    Filament::partialMock()->shouldReceive('getPanels')->once()->andReturn(['test' => $panel]);
    try {
        $this->artisan('migrate', ['--database' => 'testing', '--path' => database_path('migrations'), '--realpath' => true])->assertSuccessful();
    } finally {
        Filament::swap($manager);
    }
    expect(Schema::hasColumn('staged_legacy_views', 'color'))->toBeFalse()
        ->and($legacy->fresh()->panel_id)->toBe('test')
        ->and(Schema::getColumnType('staged_legacy_views', 'user_id'))->toBe('varchar');

    publishReviewUpgradeMigrations($this, ['filament-remember-table-color-migration']);
    $this->artisan('migrate', ['--database' => 'testing', '--path' => database_path('migrations'), '--realpath' => true])->assertSuccessful();
    expect($legacy->fresh()->state)->toBe(['search' => 'kept'])
        ->and($legacy->fresh()->user->is(auth()->user()))->toBeTrue()
        ->and(File::get(database_path('migrations/'.$legacyName.'.php')))->toBe(File::get($legacyFile));
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $legacy->id)
        ->callAction('saveTableView', data: ['name' => 'Styled after upgrade', 'icon' => 'heroicon-o-clock', 'color' => 'warning'])
        ->assertHasNoActionErrors();
    expect(TableView::where('name', 'Styled after upgrade')->sole()->color)->toBe('warning');
});
