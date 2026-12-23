<?php

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Exceptions\Halt;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Sehsah\FilamentRememberTable\FilamentRememberTableServiceProvider;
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

afterEach(function () {
    Carbon::setTestNow();
});

it('keeps last-used restoration off by default', function () {
    $view = savedTableView(['search' => 'chosen']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '')->assertSet('tableSearch', '');
});

it('restores the last view ahead of a personal or preset default', function () {
    config()->set('remember-table.remember_last_used_view', true);
    config()->set('testing.preset_default', true);
    savedTableView(['search' => 'default'], ['is_default' => true, 'name' => 'Default']);
    $view = savedTableView(['search' => 'chosen'], ['name' => 'Last']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id)->assertSet('tableSearch', 'chosen');
});

it('uses explicit URL state ahead of a view link and the remembered view', function (array $query, string $active, string $search) {
    config()->set('remember-table.remember_last_used_view', true);
    $last = savedTableView(['search' => 'last'], ['name' => 'Last']);
    $link = savedTableView(['search' => 'link'], ['name' => 'Link']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $last->id);
    if (isset($query['view'])) {
        $query['view'] = (string) $link->id;
    }
    Livewire::withQueryParams($query)->test(ListOrders::class)
        ->assertSet('activeTableView', $active === 'link' ? (string) $link->id : '')
        ->assertSet('tableSearch', $search);
})->with([
    'view link' => [['view' => 'link'], 'link', 'link'],
    'explicit search' => [['search' => 'URL'], '', 'URL'],
    'search with view link' => [['search' => 'URL', 'view' => 'link'], '', 'URL'],
    'column search with view link' => [['tableColumnSearches' => ['name' => 'URL'], 'view' => 'link'], '', ''],
    'filters with view link' => [['filters' => ['status' => ['value' => 'paid']], 'view' => 'link'], '', ''],
    'sort with view link' => [['sort' => 'name:desc', 'view' => 'link'], '', ''],
    'tab with view link' => [['tab' => 'pending', 'view' => 'link'], '', ''],
    'page size with view link' => [['tableRecordsPerPage' => 25, 'view' => 'link'], '', ''],
]);

it('falls back safely when the last-used view is deleted or becomes private', function (bool $deleted) {
    config()->set('remember-table.remember_last_used_view', true);
    $default = savedTableView(['search' => 'default'], ['name' => 'Default', 'is_default' => true]);
    $bob = User::create(['name' => 'Bob']);
    $view = savedTableView(['search' => 'shared'], ['name' => 'Shared', 'user_id' => $bob->id, 'is_public' => true]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    $deleted ? $view->delete() : $view->update(['is_public' => false]);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $default->id)->assertSet('tableSearch', 'default');
})->with([true, false]);

it('restores a preset and handles its removal before falling back to defaults', function () {
    config()->set('remember-table.remember_last_used_view', true);
    Livewire::test(ListOrders::class)->call('applyTableView', 'preset-pending');
    Livewire::test(ListOrders::class)->assertSet('activeTableView', 'preset-pending');
    config()->set('testing.hide_presets', true);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '')->assertSet('tableSearch', '');
});

it('restores the preset default after an inaccessible last-used view', function () {
    config()->set('remember-table.remember_last_used_view', true);
    config()->set('testing.preset_default', true);
    $view = savedTableView(['search' => 'last']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    $view->delete();
    Livewire::test(ListOrders::class)->assertSet('activeTableView', 'preset-pending');
});

it('remembers choices independently for users', function () {
    config()->set('remember-table.remember_last_used_view', true);
    $alice = auth()->user();
    $first = savedTableView(['search' => 'Alice']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $first->id);
    $bob = User::create(['name' => 'Bob']);
    $this->actingAs($bob);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '');
    $second = savedTableView(['search' => 'Bob']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $second->id);
    $this->actingAs($alice);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $first->id)->assertSet('tableSearch', 'Alice');
});

it('remembers choices independently for panels and table keys', function (string $scope) {
    config()->set('remember-table.remember_last_used_view', true);
    $first = savedTableView(['search' => 'first']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $first->id);
    if ($scope === 'panel') {
        Filament::setCurrentPanel(Filament::getPanel('second'));
    } else {
        config()->set('testing.table_key', 'other table');
    }
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '');
    $second = savedTableView(['search' => 'second'], ['table_key' => $scope === 'table' ? 'other table' : ListOrders::class]);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $second->id);
    Filament::setCurrentPanel(Filament::getPanel('test'));
    config()->set('testing.table_key', ListOrders::class);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $first->id);
})->with(['panel', 'table']);

it('remembers choices per tenant even when view tenant scoping is disabled', function () {
    config()->set('remember-table.remember_last_used_view', true);
    config()->set('remember-table.scope_to_tenant', false);
    Filament::setCurrentPanel(Filament::getPanel('tenants'));
    $one = Tenant::create(['name' => 'One']);
    $two = Tenant::create(['name' => 'Two']);
    Filament::setTenant($one, isQuiet: true);
    $first = savedTableView(['search' => 'first']);
    $second = savedTableView(['search' => 'second'], ['name' => 'Second']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $first->id);
    Filament::setTenant($two, isQuiet: true);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '');
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $second->id);
    Filament::setTenant($one, isQuiet: true);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $first->id);
});

it('writes a preference only when a successfully applied choice changes', function () {
    config()->set('remember-table.remember_last_used_view', true);
    $writes = [];
    Event::listen(KeyWritten::class, function (KeyWritten $event) use (&$writes) {
        if (str_starts_with($event->key, 'remember-table:last-used:')) {
            $writes[] = $event->value;
        }
    });
    $first = savedTableView(['search' => 'first']);
    $second = savedTableView(['search' => 'second'], ['name' => 'Second']);
    $page = Livewire::test(ListOrders::class)
        ->call('applyTableView', (string) $first->id)
        ->call('applyTableView', (string) $first->id)
        ->searchTable('changed')->call('$refresh')
        ->call('applyTableView', 'missing')->assertReturned(false);
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $first->id);
    expect($writes)->toBe([(string) $first->id]);
    $page->call('applyTableView', (string) $second->id);
    expect($writes)->toBe([(string) $first->id, (string) $second->id]);
});

it('clears the last choice on reset and can restore with default application disabled', function () {
    config()->set('remember-table.remember_last_used_view', true);
    config()->set('remember-table.apply_default_view_on_load', false);
    $view = savedTableView(['search' => 'last']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    $page = Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id);
    $page->callAction('resetTableView');
    Livewire::test(ListOrders::class)->assertSet('activeTableView', '');
});

it('uses an explicitly configured cache store', function () {
    config()->set('remember-table.remember_last_used_view', true);
    config()->set('remember-table.last_used_cache_store', 'preferences');
    config()->set('cache.stores.preferences', ['driver' => 'array']);
    $view = savedTableView(['search' => 'last']);
    Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id);
    Cache::store('array')->flush();
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id);
});

it('saves icon and color through the modal and displays them on the dropdown action', function () {
    $page = Livewire::test(ListOrders::class)->callAction('saveTableView', data: [
        'name' => 'Styled', 'icon' => 'heroicon-o-clock', 'color' => 'warning',
    ])->assertHasNoActionErrors();
    $view = TableView::sole();
    expect($view->icon)->toBe('heroicon-o-clock')->and($view->color)->toBe('warning');
    $page->assertActionExists('applyTableView_'.md5((string) $view->id), fn (Action $action): bool => $action->getIcon() === 'heroicon-o-clock' && $action->getColor() === 'warning');
});

it('updates and clears appearance in the management modal', function () {
    $view = savedTableView([], ['icon' => 'heroicon-o-clock', 'color' => 'warning']);
    $page = Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $view->id, 'name' => 'Changed', 'icon' => 'heroicon-o-star', 'color' => 'success'],
    ]])->assertHasNoActionErrors();
    expect($view->fresh()->icon)->toBe('heroicon-o-star')->and($view->fresh()->color)->toBe('success');
    $page->callAction('manageTableViews', data: ['views' => [
        ['id' => $view->id, 'name' => 'Changed', 'icon' => null, 'color' => null],
    ]])->assertHasNoActionErrors();
    expect($view->fresh()->icon)->toBeNull()->and($view->fresh()->color)->toBeNull();
});

it('keeps an existing non-picker icon valid when editing its view', function () {
    $view = savedTableView([], ['icon' => 'heroicon-m-clock']);
    Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $view->id, 'name' => 'Renamed', 'icon' => 'heroicon-m-clock'],
    ]])->assertHasNoActionErrors();
    expect($view->fresh()->icon)->toBe('heroicon-m-clock');
});

it('validates appearance values before inserting views', function (array $data, string $field) {
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Invalid', ...$data])
        ->assertHasActionErrors([$field]);
    expect(TableView::count())->toBe(0);
})->with([
    'unknown icon' => [['icon' => 'not-an-icon'], 'icon'],
    'HTML icon' => [['icon' => '<script>bad</script>'], 'icon'],
    'unknown color' => [['color' => 'not-a-color'], 'color'],
]);

it('shows preset icon and color without changing its table state', function () {
    config()->set('testing.preset_icon', 'heroicon-o-star');
    config()->set('testing.preset_color', 'success');
    Livewire::test(ListOrders::class)->call('applyTableView', 'preset-pending')
        ->assertActionExists('applyTableView_'.md5('preset-pending'), fn (Action $action): bool => $action->getIcon() === 'heroicon-o-star' && $action->getColor() === 'success')
        ->assertSet('tableFilters.status.value', 'pending');
});

it('reverts a modified owned view without updating its stored state', function () {
    $view = savedTableView(['search' => 'saved']);
    $page = Livewire::test(ListOrders::class)->call('applyTableView', (string) $view->id)->assertActionHidden('revertTableView');
    $page->searchTable('modified')->assertActionVisible('revertTableView')->assertActionVisible('updateTableView')
        ->callAction('revertTableView')->assertSet('tableSearch', 'saved')->assertActionHidden('revertTableView');
    expect($view->fresh()->state)->toBe(['search' => 'saved'])->and($page->instance()->isActiveTableViewModified())->toBeFalse();
});

it('copies a shared view or preset into a private owned view', function (bool $preset) {
    $source = null;
    if ($preset) {
        $key = 'preset-pending';
    } else {
        $bob = User::create(['name' => 'Bob']);
        $source = savedTableView(['search' => 'shared'], ['user_id' => $bob->id, 'is_public' => true, 'icon' => 'heroicon-o-clock', 'color' => 'info']);
        $key = (string) $source->id;
    }
    $page = Livewire::test(ListOrders::class)->call('applyTableView', $key)
        ->assertActionVisible('saveTableViewAsCopy')->assertActionHidden('updateTableView')
        ->searchTable('my edits')->assertActionVisible('revertTableView')
        ->callAction('saveTableViewAsCopy', data: ['name' => 'My copy'])->assertHasNoActionErrors();
    $copy = TableView::where('name', 'My copy')->sole();
    expect($copy->isOwnedBy(auth()->user()))->toBeTrue()->and($copy->is_public)->toBeFalse()
        ->and($copy->state['search'])->toBe('my edits');
    $page->assertSet('activeTableView', (string) $copy->id);
    if ($source) {
        expect($source->fresh()->state)->toBe(['search' => 'shared'])
            ->and($copy->icon)->toBe('heroicon-o-clock')->and($copy->color)->toBe('info');
    }
})->with([true, false]);

it('evaluates dynamic date presets on apply and keeps the modified indicator tied to the applied snapshot', function () {
    Carbon::setTestNow('2026-06-20 12:00:00');
    $calls = 0;
    config()->set('testing.dynamic_preset_filter', function () use (&$calls): array {
        $calls++;

        return ['created_at' => ['from' => now()->subDays(7)->toDateString()]];
    });
    $recent = Order::create(['name' => 'Recent', 'status' => 'pending', 'created_at' => '2026-06-18']);
    $old = Order::create(['name' => 'Old', 'status' => 'pending', 'created_at' => '2026-05-01']);
    $page = Livewire::test(ListOrders::class);
    expect($calls)->toBe(0);
    $page->call('applyTableView', 'preset-dynamic')->assertSet('tableFilters.created_at.from', '2026-06-13')
        ->assertCanSeeTableRecords([$recent])->assertCanNotSeeTableRecords([$old]);
    expect($calls)->toBe(1)->and($page->instance()->isActiveTableViewModified())->toBeFalse();
    Carbon::setTestNow('2026-06-21 12:00:00');
    $page->call('$refresh');
    expect($calls)->toBe(1)->and($page->instance()->isActiveTableViewModified())->toBeFalse();
    $page->searchTable('modified')->callAction('revertTableView')->assertSet('tableFilters.created_at.from', '2026-06-14');
    expect($calls)->toBe(2)->and($page->instance()->isActiveTableViewModified())->toBeFalse();
});

it('denies creation in both the actions and the server callback when its Gate denies access', function () {
    config()->set('remember-table.authorization.create', 'views.create');
    Gate::define('views.create', fn () => false);
    $page = Livewire::test(ListOrders::class)->assertActionHidden('saveTableView')
        ->call('applyTableView', 'preset-pending')->assertActionHidden('saveTableViewAsCopy');
    $action = $page->instance()->saveTableViewAction();
    expect(fn () => ($action->getActionFunction())(['name' => 'Forbidden'], $action))->toThrow(Halt::class);
    expect(TableView::count())->toBe(0);
});

it('passes authenticated user table tenant and panel context to configured Gate abilities', function () {
    $seen = null;
    config()->set('remember-table.authorization.create', 'views.create');
    Gate::define('views.create', function (User $user, string $table, int|string|null $tenant, ?string $panel) use (&$seen): bool {
        $seen = [$user->id, $table, $tenant, $panel];

        return true;
    });
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Allowed'])->assertHasNoActionErrors();
    expect($seen)->toBe([auth()->id(), ListOrders::class, null, 'test']);
});

it('ignores forged sharing and default flags when their abilities deny access', function () {
    config()->set('remember-table.authorization.share', 'views.share');
    config()->set('remember-table.authorization.set_default', 'views.default');
    Gate::define('views.share', fn () => false);
    Gate::define('views.default', fn () => false);
    $page = Livewire::test(ListOrders::class)->mountAction('saveTableView')
        ->assertFormFieldIsHidden('is_public')->assertFormFieldIsHidden('is_default');
    $action = $page->instance()->saveTableViewAction();
    ($action->getActionFunction())(['name' => 'Forged', 'is_public' => true, 'is_default' => true], $action);
    $view = TableView::sole();
    expect($view->is_public)->toBeFalse()->and($view->is_default)->toBeFalse();
});

it('preserves existing protected sharing and default values when renaming views', function () {
    config()->set('remember-table.authorization.share', 'views.share');
    config()->set('remember-table.authorization.set_default', 'views.default');
    Gate::define('views.share', fn () => false);
    Gate::define('views.default', fn () => false);
    $existing = savedTableView([], ['name' => 'Existing', 'is_public' => true, 'is_default' => true]);
    $private = savedTableView([], ['name' => 'Private']);
    Livewire::test(ListOrders::class)->callAction('manageTableViews', data: ['views' => [
        ['id' => $existing->id, 'name' => 'Renamed', 'is_public' => false, 'is_default' => false],
        ['id' => $private->id, 'name' => 'Private', 'is_public' => true, 'is_default' => true],
    ]])->assertHasNoActionErrors();
    expect($existing->fresh()->name)->toBe('Renamed')->and($existing->fresh()->is_public)->toBeTrue()
        ->and($existing->fresh()->is_default)->toBeTrue()->and($private->fresh()->is_public)->toBeFalse()
        ->and($private->fresh()->is_default)->toBeFalse();
});

it('keeps global public-sharing prohibition stronger than a permitting Gate', function () {
    config()->set('remember-table.allow_public_views', false);
    config()->set('remember-table.authorization.share', 'views.share');
    Gate::define('views.share', fn () => true);
    Livewire::test(ListOrders::class)->callAction('saveTableView', data: ['name' => 'Private', 'is_public' => true]);
    expect(TableView::sole()->is_public)->toBeFalse();
});

it('denies an undefined configured ability safely', function () {
    config()->set('remember-table.authorization.create', 'undefined.ability');
    Livewire::test(ListOrders::class)->assertActionHidden('saveTableView');
});

it('publishes a separate color upgrade and includes a nullable color in fresh installations', function () {
    $paths = ServiceProvider::pathsToPublish(FilamentRememberTableServiceProvider::class, 'filament-remember-table-color-migration');
    expect($paths)->toHaveCount(1)->and(is_file(array_key_first($paths)))->toBeTrue();
    expect(collect(Schema::getColumns('remember_table_views'))->firstWhere('name', 'color')['nullable'])->toBeTrue();
});

it('adds and rolls back color on the legacy schema without losing views', function () {
    config()->set('remember-table.table_name', 'legacy_views');
    $legacy = require __DIR__.'/../Fixtures/migrations/create_legacy_table.php';
    $legacy->up();
    $view = TableView::create(['user_type' => User::class, 'user_id' => auth()->id(), 'table_key' => 'legacy', 'name' => 'Legacy', 'state' => ['search' => 'kept'], 'icon' => 'heroicon-o-clock']);
    $upgrade = require dirname(__DIR__, 2).'/database/migrations/add_color_to_remember_table_views_table.php.stub';
    $upgrade->up();
    $upgrade->up();
    expect($view->fresh()->color)->toBeNull()->and($view->fresh()->icon)->toBe('heroicon-o-clock');
    $view->update(['color' => 'info']);
    $upgrade->down();
    expect(Schema::hasColumn('legacy_views', 'color'))->toBeFalse()
        ->and($view->fresh()->state)->toBe(['search' => 'kept']);
});

it('evaluates a dynamic preset exactly once on initial URL or default loading', function (bool $default) {
    $calls = 0;
    config()->set('testing.dynamic_preset_filter', function () use (&$calls): array {
        $calls++;

        return ['status' => ['value' => 'paid']];
    });
    config()->set('testing.dynamic_preset_default', $default);
    Livewire::withQueryParams($default ? [] : ['view' => 'preset-dynamic'])->test(ListOrders::class)
        ->assertSet('activeTableView', 'preset-dynamic')->assertSet('tableFilters.status.value', 'paid');
    expect($calls)->toBe(1);
})->with([true, false]);

it('protects the applied preset snapshot from client changes', function () {
    $page = Livewire::test(ListOrders::class)->call('applyTableView', 'preset-pending');
    expect(fn () => $page->set('appliedPresetTableView', ['key' => 'preset-pending', 'state' => ['search' => 'forged']]))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('copies a preset with a custom color without an invalid preselected user color', function () {
    config()->set('testing.preset_color', 'custom-theme-color');
    Livewire::test(ListOrders::class)->call('applyTableView', 'preset-pending')
        ->callAction('saveTableViewAsCopy', data: ['name' => 'My copy'])->assertHasNoActionErrors();
    expect(TableView::sole()->color)->toBeNull();
});

it('enforces the normal view limit when saving a copy', function () {
    config()->set('remember-table.max_views_per_table', 1);
    savedTableView();
    Livewire::test(ListOrders::class)->call('applyTableView', 'preset-pending')
        ->callAction('saveTableViewAsCopy', data: ['name' => 'Too many'])->assertActionHalted('saveTableViewAsCopy');
    expect(TableView::count())->toBe(1);
});

it('remembers a newly saved view as the active choice', function () {
    config()->set('remember-table.remember_last_used_view', true);
    Livewire::test(ListOrders::class)->searchTable('new saved state')
        ->callAction('saveTableView', data: ['name' => 'New view'])->assertHasNoActionErrors();
    $view = TableView::sole();
    Livewire::test(ListOrders::class)->assertSet('activeTableView', (string) $view->id)->assertSet('tableSearch', 'new saved state');
});
