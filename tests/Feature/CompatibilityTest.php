<?php

use Filament\Facades\Filament;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Sehsah\FilamentRememberTable\FilamentRememberTableServiceProvider;
use Sehsah\FilamentRememberTable\Models\TableView;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Pages\ListOrders;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Tenant;
use Sehsah\FilamentRememberTable\Tests\Fixtures\UlidUser;
use Sehsah\FilamentRememberTable\Tests\Fixtures\User;
use Sehsah\FilamentRememberTable\Tests\Fixtures\UuidUser;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('test'));
    Filament::bootCurrentPanel();
    $this->actingAs(User::create(['name' => 'Alice']));
});

it('saves applies updates and resolves an owner with integer UUID or ULID keys', function (string $model) {
    $user = $model::create(['name' => 'Owner']);
    $this->actingAs($user);
    $page = Livewire::test(ListOrders::class)->searchTable('owned state')
        ->callAction('saveTableView', data: ['name' => 'My view', 'is_default' => true])
        ->assertHasNoActionErrors();
    $view = TableView::sole();
    expect((string) $view->user_id)->toBe((string) $user->getKey())
        ->and($view->user->is($user))->toBeTrue();
    Livewire::withQueryParams(['view' => (string) $view->id])->test(ListOrders::class)
        ->assertSet('tableSearch', 'owned state')
        ->searchTable('updated')
        ->callAction('updateTableView')->assertHasNoActionErrors();
    expect($view->fresh()->state['search'])->toBe('updated');
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id);
})->with([User::class, UuidUser::class, UlidUser::class]);

it('isolates the same page class between panels including public and default views', function () {
    $view = savedTableView(['search' => 'first panel'], ['is_default' => true, 'is_public' => true]);
    Filament::setCurrentPanel(Filament::getPanel('second'));
    $page = Livewire::withQueryParams(['view' => (string) $view->id])->test(ListOrders::class)
        ->assertSet('activeTableView', '')->assertSet('tableSearch', '')
        ->call('applyTableView', (string) $view->id)->assertReturned(false);
    expect($page->instance()->getTableViews())->toBeEmpty();
    $page->callAction('saveTableView', data: ['name' => 'Second panel', 'is_default' => true]);
    $second = TableView::where('panel_id', 'second')->sole();
    expect($second->is_default)->toBeTrue()->and($view->fresh()->is_default)->toBeTrue();
    Livewire::withQueryParams([])->test(ListOrders::class)->assertSet('activeTableView', (string) $second->id);
    Filament::setCurrentPanel(Filament::getPanel('test'));
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id)->assertSet('tableSearch', 'first panel');
});

it('cannot manage another panels rows using forged ids', function () {
    $other = savedTableView([], ['name' => 'First panel', 'is_public' => true]);
    Filament::setCurrentPanel(Filament::getPanel('second'));
    $own = savedTableView([], ['name' => 'Second panel']);
    Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $own->id, 'name' => 'Own renamed'],
        ['id' => $other->id, 'name' => 'Forged'],
    ]])->assertHasNoActionErrors();
    expect($other->fresh()->name)->toBe('First panel')->and($own->fresh()->name)->toBe('Own renamed');
});

it('keeps panel isolation when tenant scoping is disabled', function () {
    config()->set('remember-table.scope_to_tenant', false);
    $view = savedTableView(['search' => 'first'], ['tenant_id' => '123']);
    Filament::setCurrentPanel(Filament::getPanel('second'));
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertReturned(false);
});

it('scopes unassigned views explicitly to no panel', function () {
    $unassigned = savedTableView([], ['panel_id' => null]);
    $assigned = savedTableView();
    expect(TableView::forPanel(null)->pluck('id')->all())->toBe([$unassigned->id])
        ->and(TableView::forPanel('test')->pluck('id')->all())->toBe([$assigned->id]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $unassigned->id)->assertReturned(false);
});

it('counts the maximum number of views independently per panel', function () {
    config()->set('remember-table.max_views_per_table', 1);
    savedTableView();
    Filament::setCurrentPanel(Filament::getPanel('second'));
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Second'])->assertHasNoActionErrors();
    expect(TableView::count())->toBe(2);
});

it('rejects a duplicate view name on save with the translated message', function () {
    savedTableView([], ['name' => 'Repeated']);
    $page = Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Repeated'])
        ->assertHasActionErrors(['name']);
    expect($page->instance()->getErrorBag()->all())->toContain(__('filament-remember-table::remember-table.validation.unique_name'));
    expect(TableView::count())->toBe(1);
});

it('rejects duplicate names in the management modal without changing rows', function () {
    $first = savedTableView([], ['name' => 'First']);
    $second = savedTableView([], ['name' => 'Second']);
    $page = Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $first->id, 'name' => 'Repeated'],
        ['id' => $second->id, 'name' => 'Repeated'],
    ]])->assertHasActionErrors();
    expect($page->instance()->getErrorBag()->all())->toContain(__('filament-remember-table::remember-table.validation.unique_name'));
    expect($first->fresh()->name)->toBe('First')->and($second->fresh()->name)->toBe('Second');
});

it('allows unchanged management names and swapping names', function () {
    $first = savedTableView([], ['name' => 'First']);
    $second = savedTableView([], ['name' => 'Second']);
    $page = Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $first->id, 'name' => 'First'], ['id' => $second->id, 'name' => 'Second'],
    ]])->assertHasNoActionErrors();
    $page->callAction('manageTableViews', data: ['views' => [
        ['id' => $first->id, 'name' => 'Second'], ['id' => $second->id, 'name' => 'First'],
    ]])->assertHasNoActionErrors();
    expect($first->fresh()->name)->toBe('Second')->and($second->fresh()->name)->toBe('First');
});

it('allows the same name for different users tables tenants or panels', function (string $scope) {
    $attributes = ['name' => 'Repeated'];
    match ($scope) {
        'user' => $attributes['user_id'] = User::create(['name' => 'Bob'])->id,
        'table' => $attributes['table_key'] = 'another table',
        'tenant' => $attributes['tenant_id'] = (string) Tenant::create(['name' => 'Other tenant'])->id,
        'panel' => $attributes['panel_id'] = 'second',
    };
    savedTableView([], $attributes);
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Repeated'])->assertHasNoActionErrors();
    expect(TableView::count())->toBe(2);
})->with(['user', 'table', 'tenant', 'panel']);

it('does not trust a forged public flag when public sharing is disabled', function () {
    config()->set('remember-table.allow_public_views', false);
    $page = Livewire::test(ListOrders::class);
    $action = $page->instance()->saveTableViewAction();
    ($action->getActionFunction())(['name' => 'Forged', 'is_public' => true], $action);
    expect(TableView::sole()->is_public)->toBeFalse();
});

it('halts saving safely if authentication expires before the action executes', function () {
    $page = Livewire::test(ListOrders::class);
    $action = $page->instance()->saveTableViewAction();
    auth()->logout();
    expect(fn () => ($action->getActionFunction())(['name' => 'Anonymous'], $action))->toThrow(Halt::class);
    expect(TableView::count())->toBe(0);
});

it('publishes upgrade migrations separately from new installation migrations', function () {
    $panel = ServiceProvider::pathsToPublish(FilamentRememberTableServiceProvider::class, 'filament-remember-table-panel-migration');
    $user = ServiceProvider::pathsToPublish(FilamentRememberTableServiceProvider::class, 'filament-remember-table-user-id-migration');
    $fresh = ServiceProvider::pathsToPublish(FilamentRememberTableServiceProvider::class, 'filament-remember-table-migrations');
    expect($panel)->toHaveCount(1)->and($user)->toHaveCount(1)->and($fresh)->toHaveCount(1);
    foreach (array_keys($panel + $user + $fresh) as $stub) {
        expect(is_file($stub))->toBeTrue();
    }
});

it('creates a string owner key and nullable panel column on fresh installations', function () {
    expect(Schema::getColumnType('remember_table_views', 'user_id'))->toBe('varchar');
    $panel = collect(Schema::getColumns('remember_table_views'))->firstWhere('name', 'panel_id');
    expect($panel['nullable'])->toBeTrue();
});

it('rejects managed duplicate names according to the database collation and rolls changes back', function () {
    Schema::table('remember_table_views', function (Blueprint $table) {
        $table->string('name')->collation('nocase')->change();
    });
    $first = savedTableView([], ['name' => 'First']);
    $second = savedTableView([], ['name' => 'Second']);
    Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $first->id, 'name' => 'review-case'],
        ['id' => $second->id, 'name' => 'REVIEW-CASE'],
    ]])->assertHasActionErrors(['views']);
    expect($first->fresh()->name)->toBe('First')->and($second->fresh()->name)->toBe('Second');
});
