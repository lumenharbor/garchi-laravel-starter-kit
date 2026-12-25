<?php

namespace App\Providers;

use GarchiCMS\GarchiCMS;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(GarchiCMS::class, function () {
            return new GarchiCMS((string) config('services.garchi.key'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
