<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /** Paksa logout pengguna yang akunnya dinonaktifkan (dicatat dulu sebelum logout, selagi data pengguna masih ada). */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! Auth::user()->is_active) {
            SecurityLog::catat('AKUN_NONAKTIF_DITOLAK', [], $request);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'Akun Anda telah dinonaktifkan. Hubungi Owner untuk informasi lebih lanjut.',
            ]);
        }

        return $next($request);
    }
}