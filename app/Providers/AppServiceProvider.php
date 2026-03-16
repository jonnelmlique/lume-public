<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        // Enable query logging in development for debugging (but not during tests)
        if (config('app.debug') && !app()->runningInConsole()) {
            DB::listen(function ($query) {
                if ($query->time > 1000) { // Log slow queries (> 1 second)
                    Log::warning('Slow query detected', [
                        'sql' => $query->sql,
                        'time' => $query->time . 'ms'
                    ]);
                }
            });
        }
    }
}
