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
        // Aktifkan hanya bila seluruh trafik melewati reverse proxy terpercaya.
        if (env('TRUST_PROXIES', false)) {
            $middleware->trustProxies(at: '*');
        }

        $middleware->alias(['role' => \App\Http\Middleware\RoleMiddleware::class]);
        $middleware->web(append: [\App\Http\Middleware\EnsureAccountReady::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash('setup_code');
    })->create();
