<?php

use Filament\Facades\Filament;
use Sehsah\FilamentRememberTable\Models\TableView;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Pages\ListOrders;

function savedTableView(array $state = [], array $attributes = []): TableView
{
    $user = auth()->user();

    return TableView::create(array_merge([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'table_key' => ListOrders::class,
        'panel_id' => Filament::getCurrentPanel()?->getId(),
        'name' => 'Saved',
        'state' => $state,
    ], $attributes));
}

function fullTableState(): array
{
    return [
        'v' => 1,
        'filters' => ['status' => ['value' => 'pending'], 'is_paid' => ['value' => false], 'created_at' => ['from' => null]],
        'search' => 'Order',
        'columnSearches' => ['name' => 'First'],
        'sort' => 'name:desc',
        'grouping' => 'status:asc',
        'columns' => [['name' => 'notes', 'toggled' => false], ['name' => 'name', 'toggled' => true]],
        'columnOrder' => ['notes', 'name', 'status', 'id'],
        'perPage' => 25,
        'tab' => 'pending',
    ];
}

function tableColumnState($page): array
{
    return collect($page->get('tableColumns'))->keyBy('name')->all();
}
