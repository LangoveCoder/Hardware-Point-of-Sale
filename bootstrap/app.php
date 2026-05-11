<?php

use App\Http\Middleware\RequireAuth;
use App\Http\Middleware\RequireRole;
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
        // Register named middleware aliases.
        $middleware->alias([
            'auth' => RequireAuth::class,
            'role' => RequireRole::class,
        ]);

        // Harden session cookies for all web requests.
        // In production the SESSION_SECURE_COOKIE env var should be true.
        // http_only is already true by default in config/session.php.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
