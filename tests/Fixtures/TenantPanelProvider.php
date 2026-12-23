<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Sehsah\FilamentRememberTable\Tests\Fixtures\Resources\OrderResource;

class TenantPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('tenants')->path('tenants')->tenant(Tenant::class)->resources([OrderResource::class]);
    }
}
