<?php

namespace App\Providers;

use Carbon\Carbon;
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
        // Set timezone for date() functions
        date_default_timezone_set(config('app.timezone'));
        
        // Carbon will automatically use the app timezone from config
        // All Carbon instances created with now() or Carbon::now() will use app.timezone
    }
}
