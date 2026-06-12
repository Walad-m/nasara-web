<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\EnforceDataMinimization;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureProviderRole;
use App\Http\Middleware\EnsureRiderRole;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'minimize.data' => EnforceDataMinimization::class,
            'admin.role' => EnsureAdminRole::class,
            'provider.role' => EnsureProviderRole::class,
            'rider.role' => EnsureRiderRole::class,
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
