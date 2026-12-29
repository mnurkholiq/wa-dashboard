<?php

use App\Http\Middleware\ActiveAccountMiddleware;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Middleware\LocalOnlyMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Cloudflare Tunnel meneruskan request dari 127.0.0.1 agar URL https terbaca benar
        $middleware->trustProxies(at: ['127.0.0.1']);

        $middleware->alias([
            'account.active' => ActiveAccountMiddleware::class,
            'admin' => AdminMiddleware::class,
            'api.key' => ApiKeyMiddleware::class,
            'local.only' => LocalOnlyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();