<?php

use App\Support\SecurityLog;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'izin' => \App\Http\Middleware\CheckPermission::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureUserIsActive::class);

        // Global (bukan grup web) supaya alamat yang tidak ada (404) dan rute di luar
        // grup web juga tercatat di access log.
        $middleware->append(\App\Http\Middleware\CatatAkses::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Catat penolakan akses di satu tempat, tanpa mengubah CheckRole / CheckPermission /
        // FormRequest satu per satu. Callback mengembalikan null, jadi halaman error
        // bawaan tetap tampil seperti biasa.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $kejadian = match ($e->getStatusCode()) {
                403 => 'AKSES_DITOLAK',
                419 => 'SESI_KEDALUWARSA',
                429 => 'TERLALU_BANYAK_REQUEST',
                default => null,
            };

            if ($kejadian !== null) {
                SecurityLog::catat($kejadian, ['ket' => $e->getMessage()], $request);
            }

            return null;
        });

        // Membuka halaman terproteksi tanpa login.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            SecurityLog::catat('AKSES_TANPA_LOGIN', [], $request);

            return null;
        });
    })->create();