<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi akses berdasarkan izin (permission).
 *
 * Pemakaian di route:
 *   ->middleware('can.aqwa:aqwa.presensi')
 *   ->middleware('can.aqwa:aqwa.member,aqwa.membership')  // salah satu
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Halaman ini hanya untuk admin.');
        }

        // Tanpa parameter izin: cukup pastikan dia admin.
        if ($permissions === []) {
            return $next($request);
        }

        if (! $user->hasAnyPermission($permissions)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
