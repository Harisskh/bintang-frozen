<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /** Tolak (403) bila role pengguna tidak termasuk daftar role yang diizinkan route. */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        abort_if(! $request->user() || ! in_array($request->user()->role, $roles), 403, 'Akses ditolak.');

        return $next($request);
    }
}