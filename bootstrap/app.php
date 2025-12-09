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
        // Middlewares globaux de sécurité
        $middleware->use([
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        // Alias de middlewares
        $middleware->alias([
            'security.headers' => \App\Http\Middleware\SecurityHeaders::class,
            'rate.limit.advanced' => \App\Http\Middleware\RateLimitAdvanced::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
