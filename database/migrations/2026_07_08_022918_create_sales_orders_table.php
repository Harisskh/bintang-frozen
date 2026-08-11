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
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_so')->unique(); // format SO-YYYY-XXXX
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('user_id')->constrained(); // pembuat SO
            $table->foreignId('assigned_to')->constrained('users'); // petugas ditugaskan
            $table->date('tanggal_so');
            $table->date('tanggal_pengiriman');
            $table->enum('metode_pembayaran', ['tunai', 'transfer', 'kredit'])->nullable();
            $table->enum('status_so', ['menunggu', 'diproses', 'selesai', 'dibatalkan'])->default('menunggu');
            $table->enum('status_bayar', ['belum_lunas', 'sebagian', 'lunas'])->default('belum_lunas');
            $table->unsignedBigInteger('total_harga');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};