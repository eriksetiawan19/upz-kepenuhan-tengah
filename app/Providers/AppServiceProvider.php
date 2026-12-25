<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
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
        // Komponen form di resources/views/components/form dipanggil tanpa prefix folder: <x-form-input>, <x-form-select2-ajax>, ...
        Blade::anonymousComponentPath(resource_path('views/components/form'));
    }
}
