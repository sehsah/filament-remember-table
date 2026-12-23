<?php

use Filament\Facades\Filament;
use Livewire\Livewire;
use Sehsah\FilamentRememberTable\Models\TableView;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Order;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Pages\ListOrders;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Tenant;
use Sehsah\FilamentRememberTable\Tests\Fixtures\User;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('test'));
    Filament::bootCurrentPanel();
    $this->actingAs(User::create(['name' => 'Alice']));
});

it('renders a real resource table and saves a view through its action', function () {
    $order = Order::create(['name' => 'First', 'status' => 'pending']);

    Livewire::test(ListOrders::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$order])
        ->callAction('saveTableView', data: ['name' => 'My view'])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('remember_table_views', ['name' => 'My view']);
});

it('stores all enabled parts of the current table state in the database', function () {
    config()->set('remember-table.remember.per_page', true);
    $page = Livewire::test(ListOrders::class);
    $columns = $page->get('tableColumns');
    $columns = collect($columns)->sortBy(fn ($column) => array_search($column['name'], fullTableState()['columnOrder']))->values()->all();
    foreach ($columns as &$column) {
        if ($column['name'] === 'notes') {
            $column['isToggled'] = false;
        }
    }
    unset($column);

    $page->filterTable('status', 'pending')
        ->filterTable('is_paid', false)
        ->searchTable('Order')
        ->searchTableColumns(['name' => 'First'])
        ->sortTable('name', 'desc')
        ->set('tableGrouping', 'status:asc')
        ->set('activeTab', 'pending')
        ->set('tableRecordsPerPage', 25)
        ->call('applyTableColumnManager', $columns, true)
        ->callAction('saveTableView', data: ['name' => 'Everything', 'is_default' => true, 'is_public' => true])
        ->assertHasNoActionErrors();

    $view = TableView::sole();
    $expected = fullTableState();
    $expected['columns'] = [
        ['name' => 'notes', 'toggled' => false],
        ['name' => 'name', 'toggled' => true],
        ['name' => 'status', 'toggled' => true],
    ];
    expect($view->fresh()->state)->toEqual($expected)
        ->and($view->is_default)->toBeTrue()
        ->and($view->is_public)->toBeTrue()
        ->and((string) $view->user_id)->toBe((string) auth()->id())
        ->and($view->table_key)->toBe(ListOrders::class);
    $page->assertSet('activeTableView', (string) $view->id);
});

it('applies stored state to the real table and its query', function (bool $deferred) {
    config()->set('testing.deferred_filters', $deferred);
    config()->set('remember-table.remember.per_page', true);
    $matching = Order::create(['name' => 'First Order', 'status' => 'pending', 'is_paid' => false]);
    $excluded = Order::create(['name' => 'Other', 'status' => 'paid', 'is_paid' => true]);
    $view = savedTableView(fullTableState());

    $page = Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$matching, $excluded])
        ->call('applyTableView', (string) $view->id)
        ->assertReturned(true)
        ->assertSet('tableFilters.status.value', 'pending')
        ->assertSet('tableFilters.is_paid.value', false)
        ->assertSet('tableSearch', 'Order')
        ->assertSet('tableColumnSearches', ['name' => 'First'])
        ->assertSet('tableSort', 'name:desc')
        ->assertSet('tableGrouping', 'status:asc')
        ->assertSet('activeTab', 'pending')
        ->assertSet('tableRecordsPerPage', 25)
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$excluded]);

    expect(array_keys(tableColumnState($page)))->toBe(fullTableState()['columnOrder'])
        ->and(tableColumnState($page)['notes']['isToggled'])->toBeFalse();
    if ($deferred) {
        $page->assertSet('tableDeferredFilters.status.value', 'pending');
    }
})->with(['immediate filters' => false, 'deferred filters' => true]);

it('applies an explicit view from the initial URL', function () {
    $view = savedTableView(['search' => 'from link']);
    Livewire::withQueryParams(['view' => (string) $view->id])->test(ListOrders::class)
        ->assertSet('activeTableView', (string) $view->id)
        ->assertSet('tableSearch', 'from link');
});

it('ignores invalid or inaccessible view links safely', function (string $key) {
    $bob = User::create(['name' => 'Bob']);
    $private = savedTableView(['search' => 'secret'], ['user_id' => $bob->id]);
    $key = $key === 'private' ? (string) $private->id : $key;
    Livewire::withQueryParams(['view' => $key])->test(ListOrders::class)
        ->assertSuccessful()
        ->assertSet('activeTableView', '')
        ->assertSet('tableSearch', '');
})->with(['missing' => '9999', 'malformed' => 'invalid', 'private' => 'private', 'missing preset' => 'preset-missing']);

it('loads the users default view on initial load', function () {
    $view = savedTableView(['search' => 'default'], ['is_default' => true]);
    Livewire::test(ListOrders::class)->assertSet('tableSearch', 'default')->assertSet('activeTableView', (string) $view->id);
});

it('does not apply the default over existing URL table state', function (array $query, string $property, mixed $value) {
    savedTableView(['search' => 'default'], ['is_default' => true]);
    Livewire::withQueryParams($query)->test(ListOrders::class)
        ->assertSet('activeTableView', '')
        ->assertSet($property, $value);
})->with([
    'filters' => [['filters' => ['status' => ['value' => 'paid']]], 'tableFilters.status.value', 'paid'],
    'search' => [['search' => 'URL search'], 'tableSearch', 'URL search'],
    'sort' => [['sort' => 'name:desc'], 'tableSort', 'name:desc'],
    'grouping' => [['grouping' => 'status:asc'], 'tableGrouping', 'status:asc'],
    'tab' => [['tab' => 'pending'], 'activeTab', 'pending'],
    'column searches' => [['tableColumnSearches' => ['name' => 'URL']], 'tableColumnSearches', ['name' => 'URL']],
]);

it('can disable initial default application', function () {
    config()->set('remember-table.apply_default_view_on_load', false);
    savedTableView(['search' => 'default'], ['is_default' => true]);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '')->assertSet('tableSearch', '');
});

it('applies presets without allowing updates or management of them', function () {
    $page = Livewire::test(ListOrders::class)
        ->call('applyTableView', 'preset-pending')
        ->assertReturned(true)
        ->assertSet('tableFilters.status.value', 'pending')
        ->assertSet('tableSort', 'name:desc')
        ->assertActionHidden('updateTableView')
        ->assertActionHidden('manageTableViews');
    $page->call('mountAction', 'updateTableView')->call('callMountedAction');
    $page->call('mountAction', 'manageTableViews')->call('callMountedAction');
    expect(TableView::count())->toBe(0)
        ->and($page->instance()->getPresetTableViews())->toHaveCount(1);
});

it('uses the preset default only when there is no user default', function () {
    config()->set('testing.preset_default', true);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', 'preset-pending');
    $view = savedTableView(['search' => 'personal'], ['is_default' => true]);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id)->assertSet('tableSearch', 'personal');
});

it('makes public views applicable but protects another users data', function () {
    $bob = User::create(['name' => 'Bob']);
    $public = savedTableView(['search' => 'shared'], ['user_id' => $bob->id, 'is_public' => true]);
    $private = savedTableView(['search' => 'private'], ['user_id' => $bob->id, 'name' => 'Secret']);
    $page = Livewire::test(ListOrders::class);
    expect($page->instance()->getTableViews()->modelKeys())->toBe([$public->id]);
    $page->call('applyTableView', (string) $private->id)->assertReturned(false)
        ->call('applyTableView', (string) $public->id)->assertReturned(true)
        ->assertSet('tableSearch', 'shared')
        ->searchTable('modified')
        ->assertActionHidden('updateTableView')
        ->assertActionHidden('manageTableViews')
        ->call('mountAction', 'updateTableView')->call('callMountedAction');
    expect($public->fresh()->state)->toBe(['search' => 'shared']);
});

it('updates an owned active view and clears its modified indicator', function () {
    $view = savedTableView(['search' => 'original']);
    $page = Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    expect($page->instance()->isActiveTableViewModified())->toBeFalse();
    $page->searchTable('changed')->assertSee('Saved (modified)')->assertActionVisible('updateTableView');
    expect($page->instance()->isActiveTableViewModified())->toBeTrue();
    $page->callAction('updateTableView')->assertHasNoActionErrors();
    expect($view->fresh()->state['search'])->toBe('changed')
        ->and($page->instance()->isActiveTableViewModified())->toBeFalse();
});

it('manages names order defaults sharing and deletion through the modal', function () {
    $first = savedTableView([], ['name' => 'First', 'is_default' => true]);
    $second = savedTableView([], ['name' => 'Second']);
    $deleted = savedTableView([], ['name' => 'Delete']);
    $page = Livewire::test(ListOrders::class)
        ->call('applyTableView', (string) $deleted->id)
        ->callAction('manageTableViews', data: ['views' => [
            ['id' => $second->id, 'name' => 'Renamed', 'is_default' => true, 'is_public' => true],
            ['id' => $first->id, 'name' => 'First', 'is_default' => true, 'is_public' => false],
        ]])->assertHasNoActionErrors()->assertSet('activeTableView', '');
    expect($second->fresh()->name)->toBe('Renamed')
        ->and($second->fresh()->sort_order)->toBe(0)
        ->and($second->fresh()->is_default)->toBeTrue()
        ->and($second->fresh()->is_public)->toBeTrue()
        ->and($first->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->is_default)->toBeFalse()
        ->and($deleted->fresh())->toBeNull();
    $page->callAction('manageTableViews', data: ['views' => [
        ['id' => $second->id, 'name' => 'Renamed', 'is_default' => false, 'is_public' => false],
        ['id' => $first->id, 'name' => 'First', 'is_default' => false, 'is_public' => false],
    ]])->assertHasNoActionErrors();
    expect($second->fresh()->is_default)->toBeFalse()->and($second->fresh()->is_public)->toBeFalse();
});

it('does not manage another users public view even with a forged repeater id', function () {
    $own = savedTableView([], ['name' => 'Own']);
    $bob = User::create(['name' => 'Bob']);
    $shared = savedTableView([], ['user_id' => $bob->id, 'name' => 'Shared', 'is_public' => true]);
    Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $own->id, 'name' => 'Own'],
        ['id' => $shared->id, 'name' => 'Forged', 'is_default' => true],
    ]])->assertHasNoActionErrors();
    expect($shared->fresh()->name)->toBe('Shared')->and($shared->fresh()->is_default)->toBeFalse();
});

it('clears the previous default when saving a new default', function () {
    $old = savedTableView([], ['is_default' => true]);
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'New', 'is_default' => true]);
    expect($old->fresh()->is_default)->toBeFalse()
        ->and(TableView::where('is_default', true)->count())->toBe(1);
});

it('enforces the view limit on the server', function () {
    config()->set('remember-table.max_views_per_table', 1);
    savedTableView();
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Too many'])
        ->assertActionHalted('saveTableView')
        ->assertNotified(__('filament-remember-table::remember-table.notifications.limit_reached', ['limit' => 1]));
    expect(TableView::count())->toBe(1);
});

it('allows saving when the view limit is disabled', function () {
    config()->set('remember-table.max_views_per_table', null);
    savedTableView();
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Unlimited'])->assertHasNoActionErrors();
    expect(TableView::count())->toBe(2);
});

it('scopes applying and saving views to the active tenant', function () {
    Filament::setCurrentPanel(Filament::getPanel('tenants'));
    $tenant = Tenant::create(['name' => 'Tenant one']);
    $otherTenant = Tenant::create(['name' => 'Tenant two']);
    Filament::setTenant($tenant, isQuiet: true);
    $own = savedTableView(['search' => 'tenant one'], ['tenant_id' => (string) $tenant->id]);
    $other = savedTableView(['search' => 'tenant two'], ['tenant_id' => (string) $otherTenant->id, 'is_public' => true]);
    $page = Livewire::test(ListOrders::class);
    expect($page->instance()->getTableViews()->modelKeys())->toBe([$own->id]);
    $page->call('applyTableView', (string) $other->id)->assertReturned(false)
        ->callAction('saveTableView', data: ['name' => 'Tenant saved']);
    $this->assertDatabaseHas('remember_table_views', ['name' => 'Tenant saved', 'tenant_id' => (string) $tenant->id]);
});

it('can disable tenant scoping', function () {
    config()->set('remember-table.scope_to_tenant', false);
    Filament::setCurrentPanel(Filament::getPanel('tenants'));
    Filament::setTenant(Tenant::create(['name' => 'Tenant']), isQuiet: true);
    $view = savedTableView(['search' => 'another tenant'], ['tenant_id' => '999']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->assertReturned(true)->assertSet('tableSearch', 'another tenant');
});

it('ignores removed filters columns groups sorts and tabs while applying surviving state', function () {
    $state = fullTableState();
    $state['filters']['removed'] = ['value' => 'old'];
    $state['columnSearches']['removed'] = 'old';
    $state['columns'][] = ['name' => 'removed', 'toggled' => false];
    $state['columnOrder'] = ['removed', 'notes', 'name'];
    $state['sort'] = 'removed:desc';
    $state['grouping'] = 'removed:asc';
    $state['tab'] = 'removed';
    $view = savedTableView($state);
    $page = Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->assertReturned(true)->assertSet('tableSearch', 'Order')
        ->assertSet('tableFilters.status.value', 'pending')
        ->assertSet('tableColumnSearches', ['name' => 'First'])
        ->assertSet('tableSort', null)->assertSet('tableGrouping', null)->assertSet('activeTab', 'all');
    expect($page->get('tableFilters'))->not->toHaveKey('removed')
        ->and(tableColumnState($page))->not->toHaveKey('removed')
        ->and(tableColumnState($page)['status']['isToggled'])->toBeTrue()
        ->and(tableColumnState($page)['notes']['isToggled'])->toBeFalse();
});

it('resets table state and the active view to table defaults', function (bool $deferred) {
    config()->set('testing.deferred_filters', $deferred);
    $view = savedTableView(fullTableState());
    $page = Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->callAction('resetTableView')
        ->assertSet('activeTableView', '')->assertSet('tableSearch', '')
        ->assertSet('tableColumnSearches', [])->assertSet('tableSort', null)
        ->assertSet('tableGrouping', null)->assertSet('activeTab', 'all')
        ->assertSet('tableFilters.status.value', null)->assertSet('tableFilters.is_paid.value', null);
    expect(array_keys(tableColumnState($page)))->toBe(['id', 'name', 'status', 'notes'])
        ->and(tableColumnState($page)['notes']['isToggled'])->toBeTrue();
})->with([false, true]);

it('neither applies nor stores a disabled state part', function (string $configKey, string $stateKey, string $property) {
    config()->set('remember-table.remember.per_page', true);
    config()->set("remember-table.remember.$configKey", false);
    $view = savedTableView(fullTableState());
    $page = Livewire::test(ListOrders::class);
    $before = $page->get($property);
    $page->call('applyTableView', (string) $view->id)->assertSet($property, $before)
        ->callAction('saveTableView', data: ['name' => 'Disabled part'])->assertHasNoActionErrors();
    $saved = TableView::where('name', 'Disabled part')->sole();
    expect($saved->state)->not->toHaveKey($stateKey);
    if ($configKey === 'columns') {
        expect($saved->state)->not->toHaveKey('columnOrder');
    }
})->with([
    'filters' => ['filters', 'filters', 'tableFilters'],
    'search' => ['search', 'search', 'tableSearch'],
    'column searches' => ['column_searches', 'columnSearches', 'tableColumnSearches'],
    'sort' => ['sort', 'sort', 'tableSort'],
    'grouping' => ['grouping', 'grouping', 'tableGrouping'],
    'columns' => ['columns', 'columns', 'tableColumns'],
    'tab' => ['tab', 'tab', 'activeTab'],
    'page size' => ['per_page', 'perPage', 'tableRecordsPerPage'],
]);

it('exposes no view actions to an unauthenticated user', function () {
    auth()->logout();
    $page = Livewire::withQueryParams(['view' => '123'])->test(ListOrders::class)
        ->assertSet('activeTableView', '');
    expect($page->instance()->getTableViewActions())->toBe([])
        ->and($page->instance()->getTableViews())->toBeEmpty();
});

it('resets a remembered page size to the table default', function () {
    config()->set('remember-table.remember.per_page', true);
    $view = savedTableView(['perPage' => 25]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->assertSet('tableRecordsPerPage', 25)
        ->callAction('resetTableView')
        ->assertSet('tableRecordsPerPage', 10);
});

it('preserves grouped column toggles when applying and saving views', function () {
    config()->set('testing.column_groups', true);
    $view = savedTableView([
        'columns' => [['name' => 'notes', 'toggled' => false], ['name' => 'status', 'toggled' => false]],
        'columnOrder' => ['Details', 'name', 'id'],
    ]);
    $page = Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    $group = tableColumnState($page)['Details'];
    expect($group['isToggled'])->toBeFalse()
        ->and(collect($group['columns'])->pluck('isToggled', 'name')->all())->toBe(['status' => false, 'notes' => false]);
    $page->callAction('saveTableView', data: ['name' => 'Grouped'])->assertHasNoActionErrors();
    $saved = TableView::where('name', 'Grouped')->sole();
    expect(collect($saved->state['columns'])->pluck('toggled', 'name')->all())
        ->toBe(['status' => false, 'notes' => false, 'name' => true]);
});

it('does not expose views stored under another table key', function () {
    $view = savedTableView(['search' => 'wrong table'], ['table_key' => 'another table', 'is_public' => true]);
    $page = Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->assertReturned(false)->assertSet('tableSearch', '');
    expect($page->instance()->getTableViews())->toBeEmpty();
});

it('does not expose public views when sharing is disabled', function () {
    config()->set('remember-table.allow_public_views', false);
    $bob = User::create(['name' => 'Bob']);
    $view = savedTableView(['search' => 'shared'], ['user_id' => $bob->id, 'is_public' => true]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->assertReturned(false)->assertSet('activeTableView', '');
});

it('rejects an invalid saved page size without changing the table', function () {
    config()->set('remember-table.remember.per_page', true);
    $view = savedTableView(['perPage' => 999]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertSet('tableRecordsPerPage', 10);
});

it('validates the save modal before persisting a view', function (string $name, string $error) {
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => $name])
        ->assertHasActionErrors(['name' => $error]);
    expect(TableView::count())->toBe(0);
})->with(['required name' => ['', 'required'], 'long name' => [str_repeat('x', 101), 'max']]);


it('applies nested column searches while discarding removed nested columns', function () {
    config()->set('testing.nested_column', true);
    $first = Order::create(['name' => 'Nested First', 'status' => 'pending']);
    $other = Order::create(['name' => 'Other', 'status' => 'pending']);
    $view = savedTableView(['columnSearches' => ['details' => ['label' => 'First', 'removed' => 'stale']]]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)
        ->assertSet('tableColumnSearches', ['details' => ['label' => 'First']])
        ->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$other]);
});
