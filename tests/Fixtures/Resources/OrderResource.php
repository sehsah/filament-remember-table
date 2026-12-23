<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Order;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Pages\ListOrders;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static bool $isScopedToTenant = false;

    public static function table(Table $table): Table
    {
        $details = [
            TextColumn::make('status')->toggleable(),
            TextColumn::make('notes')->toggleable(),
        ];

        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('name')->searchable(isIndividual: true)->sortable()->toggleable(),
                ...(config('testing.column_groups', false) ? [ColumnGroup::make('Details', $details)] : $details),
                ...(config('testing.nested_column', false) ? [
                    TextColumn::make('details.label')
                        ->state(fn (): string => 'Nested value')
                        ->searchable(isIndividual: true, query: fn (Builder $query, string $search): Builder => $query->where('name', 'like', '%'.$search.'%')),
                ] : []),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pending' => 'Pending', 'paid' => 'Paid']),
                TernaryFilter::make('is_paid'),
                Filter::make('created_at')
                    ->schema([DatePicker::make('from')])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['from'] ?? null,
                        fn (Builder $query, string $from): Builder => $query->whereDate('created_at', '>=', $from),
                    )),
            ])
            ->groups([Group::make('status')])
            ->reorderableColumns()
            ->deferFilters(fn (): bool => (bool) config('testing.deferred_filters', false))
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    public static function getPages(): array
    {
        return ['index' => ListOrders::route('/')];
    }
}
