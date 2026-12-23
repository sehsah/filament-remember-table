<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures\Pages;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Sehsah\FilamentRememberTable\Concerns\HasRememberTable;
use Sehsah\FilamentRememberTable\PresetView;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Resources\OrderResource;

class ListOrders extends ListRecords
{
    use HasRememberTable;

    protected static string $resource = OrderResource::class;

    protected $queryString = ['tableColumnSearches'];

    protected function getHeaderActions(): array
    {
        return $this->getTableViewActions();
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'pending' => Tab::make('Pending')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),
        ];
    }

    public function getPresetTableViews(): array
    {
        return [
            PresetView::make('Pending')
                ->filters(['status' => ['value' => 'pending']])
                ->sort('name', 'desc')
                ->default((bool) config('testing.preset_default', false)),
        ];
    }
}
