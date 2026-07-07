<?php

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
    ->withMiddleware(function (Middleware $middleware) {
        // Trust specific proxies in production, all in local (for ngrok)
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

        // Auto-cancel expired orders on every request.
        // NOTE: jangan tambahkan middleware yang memanggil date_default_timezone_set()
        // per-request di sini — itu membuat penyimpanan & pengecekan payment_expires_at
        // memakai timezone berbeda, sehingga order baru bisa batal seketika.
        // Semua logika waktu memakai satu timezone tetap (config app.timezone).
        $middleware->web(append: [
            \App\Http\Middleware\CancelExpiredOrders::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->append([
            \App\Http\Middleware\ProxyPrefix::class,
        ]);

        // Register role middleware alias
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
