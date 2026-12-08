<?php

use App\Http\Middleware\BindEstimateUser;
use App\Http\Middleware\EnsureAccess;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\PanelRedirects;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('vendors:sync-global-sheet')->everyFifteenMinutes()->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
        $middleware->alias([
            'role' => EnsureRole::class,
            'access' => EnsureAccess::class,
        ]);
        $middleware->web(append: [
            BindEstimateUser::class,
            PanelRedirects::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'vendors/sheet-hook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
