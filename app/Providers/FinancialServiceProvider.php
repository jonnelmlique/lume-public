<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class FinancialServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register EncryptionService first (no dependencies)
        $this->app->singleton(\App\Services\EncryptionService::class, function ($app) {
            return new \App\Services\EncryptionService();
        });

        // Register other services with dependency injection
        $this->app->singleton(\App\Services\TransactionService::class, function ($app) {
            return new \App\Services\TransactionService(
                $app->make(\App\Services\EncryptionService::class)
            );
        });

        $this->app->singleton(\App\Services\ProjectionService::class, function ($app) {
            return new \App\Services\ProjectionService();
        });

        $this->app->singleton(\App\Services\GoalService::class, function ($app) {
            return new \App\Services\GoalService();
        });

        $this->app->singleton(\App\Services\DashboardService::class, function ($app) {
            return new \App\Services\DashboardService();
        });

        $this->app->singleton(\App\Services\NotificationService::class, function ($app) {
            return new \App\Services\NotificationService();
        });

        $this->app->singleton(\App\Services\ExportService::class, function ($app) {
            return new \App\Services\ExportService();
        });

        $this->app->singleton(\App\Services\CurrencyService::class, function ($app) {
            return new \App\Services\CurrencyService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish configuration files if needed
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/financial.php' => config_path('financial.php'),
            ], 'financial-config');
        }
    }
}
