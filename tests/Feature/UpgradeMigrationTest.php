<?php

use Filament\Facades\Filament;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Sehsah\FilamentRememberTable\Models\TableView;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Pages\ListOrders;
use Sehsah\FilamentRememberTable\Tests\Fixtures\UlidUser;
use Sehsah\FilamentRememberTable\Tests\Fixtures\User;
use Sehsah\FilamentRememberTable\Tests\Fixtures\UuidUser;

function upgradeMigration(string $name): Migration
{
    return require dirname(__DIR__, 2).'/database/migrations/'.$name.'.php.stub';
}

function runPanelUpgrade(array $panels): void
{
    $manager = Filament::getFacadeRoot();
    Filament::partialMock()->shouldReceive('getPanels')->once()->andReturn($panels);
    try {
        upgradeMigration('add_panel_id_to_remember_table_views_table')->up();
    } finally {
        Filament::swap($manager);
    }
}

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('test'));
    Filament::bootCurrentPanel();
    $this->actingAs(User::create(['name' => 'Legacy owner']));
    config()->set('remember-table.table_name', 'legacy_views');
    $migration = require __DIR__.'/../Fixtures/migrations/create_legacy_table.php';
    $migration->up();
    upgradeMigration('add_color_to_remember_table_views_table')->up();
});

it('upgrades legacy integer ownership without losing rows states or indexes', function (string $model) {
    $old = TableView::create([
        'user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => ListOrders::class,
        'name' => 'Legacy default', 'state' => ['search' => 'legacy state'], 'is_default' => true,
    ]);
    $before = DB::table('legacy_views')->first();
    $indexes = collect(Schema::getIndexes('legacy_views'))->pluck('name')->all();
    upgradeMigration('widen_remember_table_views_user_id')->up();
    expect(Schema::getColumnType('legacy_views', 'user_id'))->toBe('varchar');
    runPanelUpgrade(['test' => Filament::getPanel('test')]);
    expect((string) $old->fresh()->user_id)->toBe((string) $before->user_id)
        ->and($old->fresh()->state)->toBe(['search' => 'legacy state'])
        ->and($old->fresh()->user->is(auth()->user()))->toBeTrue()
        ->and(collect(Schema::getIndexes('legacy_views'))->pluck('name')->all())->toContain(...$indexes);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $old->id)->assertSet('tableSearch', 'legacy state');

    $user = $model::create(['name' => 'String owner']);
    $this->actingAs($user);
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'String owner view'])->assertHasNoActionErrors();
    $new = TableView::where('name', 'String owner view')->sole();
    expect($new->user_id)->toBe($user->getKey())->and($new->user->is($user))->toBeTrue();
    upgradeMigration('widen_remember_table_views_user_id')->down();
    expect($new->fresh()->user_id)->toBe($user->getKey());
})->with(['UUID' => fn () => UuidUser::class, 'ULID' => fn () => UlidUser::class]);

it('keeps integer schemas working when the optional string upgrade is not published', function () {
    runPanelUpgrade(['test' => Filament::getPanel('test')]);
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Still integer'])->assertHasNoActionErrors();
    $view = TableView::sole();
    expect((string) $view->user_id)->toBe((string) auth()->id());
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertReturned(true);
});

it('leaves multi-panel legacy views unassigned until explicitly mapped', function () {
    $view = TableView::create([
        'user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => ListOrders::class,
        'name' => 'Legacy', 'state' => ['search' => 'private history'], 'is_public' => true,
    ]);
    runPanelUpgrade(Filament::getPanels());
    expect($view->fresh()->panel_id)->toBeNull();
    foreach (['test', 'second'] as $panel) {
        Filament::setCurrentPanel(Filament::getPanel($panel));
        Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertReturned(false);
    }
    DB::table('legacy_views')->where('id', $view->id)->update(['panel_id' => 'test']);
    Filament::setCurrentPanel(Filament::getPanel('test'));
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertReturned(true);
    Filament::setCurrentPanel(Filament::getPanel('second'));
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertReturned(false);
});

it('preserves nullable unscoped rows when no panels are registered', function () {
    DB::table('legacy_views')->insert([
        'user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => 'legacy', 'name' => 'Unscoped', 'state' => '{}',
    ]);
    runPanelUpgrade([]);
    expect(TableView::sole()->panel_id)->toBeNull();
});

it('can rerun the panel upgrade and roll it back without deleting saved views', function () {
    TableView::create([
        'user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => 'legacy', 'name' => 'Kept', 'state' => [],
    ]);
    $panels = ['test' => Filament::getPanel('test')];
    runPanelUpgrade($panels);
    runPanelUpgrade($panels);
    expect(TableView::sole()->panel_id)->toBe('test');
    upgradeMigration('add_panel_id_to_remember_table_views_table')->down();
    expect(Schema::hasColumn('legacy_views', 'panel_id'))->toBeFalse()->and(TableView::count())->toBe(1);
});
