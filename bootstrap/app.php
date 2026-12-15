<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(
            at: null,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        // Redirect already-authenticated users away from guest-only pages.
        $middleware->redirectUsersTo('/');

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'can.aqwa' => \App\Http\Middleware\EnsurePermission::class,
        ]);

        // Server produksi mengirim Permissions-Policy: camera=() yang memblokir
        // kamera. Timpa supaya scan QR & foto member bisa dipakai.
        $middleware->web(append: [
            \App\Http\Middleware\AllowCamera::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Kirim error tak terduga ke grup developer Telegram.
        // Hanya untuk error server (5xx), bukan validasi/404 yang wajar.
        $exceptions->report(function (\Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Auth\Access\AuthorizationException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return;
            }

            try {
                app(\App\Services\Aqwa\AqwaTelegramService::class)->alertError($e, [
                    'URL' => request()?->fullUrl(),
                    'User' => auth()->user()?->email ?? 'guest',
                ]);
            } catch (\Throwable) {
                // Jangan pernah menggagalkan pelaporan error.
            }
        });
    })->create();
