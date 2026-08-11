<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ins', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_bm')->unique();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('user_id')->constrained(); // staf gudang yang input
            $table->date('tanggal_masuk');
            $table->text('keterangan')->nullable();
            $table->enum('status_konfirmasi', ['menunggu', 'dikonfirmasi', 'ditolak'])->default('menunggu');
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->timestamp('tanggal_konfirmasi')->nullable();
            $table->text('catatan_konfirmasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ins');
    }
};