<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CatatAkses
{
    /** Tandai waktu mulai request untuk menghitung durasi akses. */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('akses_mulai', microtime(true));
        return $next($request);
    }

    /** Setelah respons terkirim, catat akses beserta status HTTP dan durasinya (ms). */
    public function terminate(Request $request, Response $response): void
    {
        $mulai = $request->attributes->get('akses_mulai');
        SecurityLog::catatAkses($request, $response->getStatusCode(), $mulai ? (int) round((microtime(true) - $mulai) * 1000) : null);
    }
}