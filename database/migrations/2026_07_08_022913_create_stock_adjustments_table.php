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
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->enum('jenis_penyesuaian', ['pengurangan', 'penambahan']); // wajib pilih, tidak ada default
            $table->unsignedInteger('jumlah');
            $table->string('kategori_alasan'); // keperluan_sendiri / rusak / koreksi_selisih / lainnya
            $table->text('alasan_penyesuaian')->nullable(); // wajib HANYA jika kategori_alasan = "lainnya"
            $table->date('tanggal_penyesuaian');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};