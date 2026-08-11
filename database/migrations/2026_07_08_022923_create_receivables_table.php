<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('so_id')->constrained('sales_orders');
            $table->foreignId('customer_id')->constrained();
            $table->unsignedBigInteger('saldo_awal');
            $table->unsignedBigInteger('saldo_sisa');
            $table->enum('status_piutang', ['belum_lunas', 'sebagian', 'lunas'])->default('belum_lunas');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receivables');
    }
};
