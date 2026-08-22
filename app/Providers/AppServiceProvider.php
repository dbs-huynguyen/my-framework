<?php

namespace App\Providers;

use Core\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\Core\Auth\AuthManager::class, function ($app) {
            $driver = config('auth.driver', 'database');

            $provider = $driver === 'csv'
                ? new CsvUserProvider()
                : new DatabaseUserProvider();

            return new \Core\Auth\AuthManager($provider);
        });
    }

    public function boot(): void
    {
        //
    }

}
