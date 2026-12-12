<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Izinkan kamera untuk halaman admin.
 *
 * Server produksi mengirim header "Permissions-Policy: camera=()" yang
 * memblokir getUserMedia sebelum browser sempat meminta izin ke pengguna.
 * Middleware ini menimpanya supaya fitur scan QR presensi dan foto member
 * bisa berjalan.
 */
class AllowCamera
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set(
            'Permissions-Policy',
            'camera=(self), microphone=(), geolocation=(self)'
        );

        return $response;
    }
}
