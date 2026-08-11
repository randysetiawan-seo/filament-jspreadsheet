<?php

namespace RandySetiawan\FilamentJspreadsheet;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * Registers everything the package needs.
 *
 * Auto-discovered by Laravel, so there is nothing to add to a panel: no
 * ->plugin() call, no Vite entry, no npm dependency. Consumers only run
 * `php artisan filament:assets` after install to publish dist/ into public/.
 */
class FilamentJspreadsheetServiceProvider extends ServiceProvider
{
    /** Must match the package name Filament publishes the assets under. */
    public const PACKAGE = 'randysetiawan/filament-jspreadsheet';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-jspreadsheet.php', 'filament-jspreadsheet');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-jspreadsheet');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-jspreadsheet');

        // Resolved through the view namespace rather than a filesystem path, so
        // views published into resources/views/vendor/ override the packaged ones.
        Blade::anonymousComponentNamespace('filament-jspreadsheet::components', 'filament-jspreadsheet');

        FilamentAsset::register([
            AlpineComponent::make('grid', __DIR__.'/../dist/components/grid.js'),
            Css::make('filament-jspreadsheet', __DIR__.'/../dist/filament-jspreadsheet.css'),
        ], static::PACKAGE);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/filament-jspreadsheet.php' => config_path('filament-jspreadsheet.php'),
            ], 'filament-jspreadsheet-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-jspreadsheet'),
            ], 'filament-jspreadsheet-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/filament-jspreadsheet'),
            ], 'filament-jspreadsheet-translations');
        }
    }
}
