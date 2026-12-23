<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Resources\OrderResource;

class SecondPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('second')->path('second')->resources([OrderResource::class]);
    }
}
