<?php

use App\Http\Middleware\AdminAkses;
use App\Http\Middleware\AdminIp;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceJsonResponse;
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
        $middleware->api(prepend: [ForceJsonResponse::class]);
        $middleware->alias([
            'role'  => EnsureRole::class,           // role:user
            'admin.ip' => AdminIp::class,           // pagar IP opsional untuk panel admin
            'admin' => AdminAkses::class,           // wajib login sebagai admin (username + password)
            'aktif' => EnsureAccountActive::class,  // email sudah terverifikasi
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
