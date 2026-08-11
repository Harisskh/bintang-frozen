<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user() || !in_array($request->user()->role, $roles)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}

// Cara kerjanya: ...$roles menampung role apa saja yang boleh lewat (misalnya role:owner atau role:owner,staf_gudang). 
// Kalau role user login nggak ada di daftar itu → abort(403). Ini langsung memenuhi skenario SEC-06 dan SEC-07 (staf gudang/sales coba akses fitur khusus owner → 403 Forbidden).