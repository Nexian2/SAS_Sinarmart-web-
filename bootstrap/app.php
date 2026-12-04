<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.custom' => \App\Http\Middleware\EnsureAuthenticated::class,
            'guest.custom' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // Endpoint mesin-ke-mesin dari desktop memakai token, bukan session/CSRF web.
        $middleware->validateCsrfTokens(except: [
            'api/sinkronisasi',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
