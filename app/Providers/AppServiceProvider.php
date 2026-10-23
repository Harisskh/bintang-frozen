<?php

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerHealthCheck();
        $this->configurePagination();
    }

    /** Health check (/up) ikut memeriksa koneksi database. */
    private function registerHealthCheck(): void
    {
        Event::listen(function (DiagnosingHealth $event) {
            DB::connection()->getPdo(); // melempar error bila koneksi database gagal
        });
    }

    /** Tampilan pagination memakai gaya Bootstrap 5. */
    private function configurePagination(): void
    {
        Paginator::useBootstrapFive();
    }
}