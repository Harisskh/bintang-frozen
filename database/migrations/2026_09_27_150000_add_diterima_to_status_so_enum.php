<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->enum('status_so', ['menunggu', 'diproses', 'diterima', 'selesai', 'dibatalkan'])
                ->default('menunggu')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->enum('status_so', ['menunggu', 'diproses', 'selesai', 'dibatalkan'])
                ->default('menunggu')
                ->change();
        });
    }
};