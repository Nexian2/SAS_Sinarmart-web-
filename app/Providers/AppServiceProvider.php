<?php

namespace App\Providers;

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
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', base_path());
        }

        if (!defined('VIEW_PATH')) {
            define('VIEW_PATH', resource_path('views'));
        }
    }
}
