<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || (int) $user->is_admin !== 1) {
            abort(403, 'Halaman ini hanya untuk admin Sportainment.');
        }

        return $next($request);
    }
}
