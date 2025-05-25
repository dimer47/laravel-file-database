<?php

namespace Dimer47\LaravelFileDatabase\Providers;

use Dimer47\LaravelFileDatabase\FileDatabaseManager;
use Illuminate\Support\ServiceProvider;

class FileDatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/file-database.php', 'file-database'
        );

        $this->app->singleton('file-database', function ($app) {
            return new FileDatabaseManager($app);
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/file-database.php' => config_path('file-database.php'),
        ], 'config');
    }
}
