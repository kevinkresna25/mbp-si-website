<?php

use App\Http\Middleware\PastikanDataDiri;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tunnel Cloudflare di deploy uji datang dari network Docker; di Hostinger alamat ini tidak pernah muncul.
        $middleware->trustProxies(at: '172.16.0.0/12');
        $middleware->alias([
            'data-diri' => PastikanDataDiri::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
