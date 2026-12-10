<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        if (! $this->app->runningInConsole() && str_contains(request()->getBaseUrl(), '/index.php')) {
            URL::forceRootUrl(
                request()->getSchemeAndHttpHost().str_replace('/index.php', '', request()->getBaseUrl())
            );
        }

        if (config('database.default') !== 'mysql') {
            return;
        }

        try {
            DB::statement("SET time_zone = '+05:30'");
        } catch (\Throwable $e) {
            //
        }
    }
}
