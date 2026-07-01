<?php

namespace App\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (Config::get('database.default') === 'sqlite') {
            $database = Config::get('database.connections.sqlite.database');

            if (is_string($database) && $database !== ':memory:' && ! file_exists($database)) {
                touch($database);
            }
        }
    }
}
