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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('so_id')->constrained('sales_orders');
            $table->foreignId('user_id')->constrained(); // sales/staf yang mencatat
            $table->unsignedInteger('jumlah_bayar');
            $table->enum('metode_pembayaran', ['tunai', 'transfer']);
            $table->string('bukti_transfer')->nullable(); // path file, wajib jika transfer
            $table->enum('status_konfirmasi', ['menunggu', 'dikonfirmasi', 'ditolak'])->default('menunggu');
            $table->foreignId('confirmed_by')->nullable()->constrained('users'); // owner
            $table->timestamp('tanggal_konfirmasi')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
