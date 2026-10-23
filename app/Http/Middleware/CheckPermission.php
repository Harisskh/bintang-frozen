<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /** Tolak (403) bila pengguna tidak punya izin tambahan yang diminta route. */
    public function handle(Request $request, Closure $next, string $izin): Response
    {
        abort_if(! $request->user() || ! $request->user()->punyaIzin($izin), 403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');

        return $next($request);
    }
}