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

    // Apps may opt into URL binding for individual column searches.
    protected $queryString = ['tableColumnSearches', 'tableRecordsPerPage'];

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

    public function getTableViewsKey(): string
    {
        return config('testing.table_key', static::class);
    }

    public function getPresetTableViews(): array
    {
        if (config('testing.hide_presets', false)) {
            return [];
        }

        $presets = [
            PresetView::make('Pending')
                ->icon(config('testing.preset_icon'))
                ->color(config('testing.preset_color'))
                ->filters(['status' => ['value' => 'pending']])
                ->sort('name', 'desc')
                ->default((bool) config('testing.preset_default', false)),
        ];

        if ($filters = config('testing.dynamic_preset_filter')) {
            $presets[] = PresetView::make('Dynamic')->filters($filters)->default((bool) config('testing.dynamic_preset_default', false));
        }

        return $presets;
    }
}
