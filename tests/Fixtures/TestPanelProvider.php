<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Resources\OrderResource;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('test')->path('test')->resources([OrderResource::class]);
    }
}
