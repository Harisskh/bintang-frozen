<?php

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerHealthCheck();
        $this->configurePagination();
    }

    private function registerHealthCheck(): void
    {
        Event::listen(function (DiagnosingHealth $event) {
            // getPdo() akan melempar PDOException kalau koneksi database
            // gagal (misal MySQL down, kredensial salah, dsb).
            DB::connection()->getPdo();
        });
    }

    private function configurePagination(): void
    {
        Paginator::useBootstrapFive();
    }
}