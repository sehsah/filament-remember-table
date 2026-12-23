<?php

namespace Sehsah\FilamentRememberTable;

use Carbon\Carbon;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentRememberTableServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-remember-table';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile('remember-table')
            ->hasTranslations()
            ->hasMigration('create_remember_table_views_table')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->askToStarRepoOnGitHub('sehsah/filament-remember-table');
            });
    }

    public function packageBooted(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        // Package Tools timestamps the create migration one second ahead.
        // Keep optional upgrades after it when all tags are published together.
        $migrationOffset = 2;

        foreach ([
            'add_panel_id_to_remember_table_views_table' => 'filament-remember-table-panel-migration',
            'widen_remember_table_views_user_id' => 'filament-remember-table-user-id-migration',
            'add_color_to_remember_table_views_table' => 'filament-remember-table-color-migration',
        ] as $migration => $tag) {
            $this->publishes([
                $this->package->basePath("/../database/migrations/{$migration}.php.stub") => $this->generateMigrationName($migration, Carbon::now()->addSeconds($migrationOffset++)),
            ], $tag);
        }
    }
}
