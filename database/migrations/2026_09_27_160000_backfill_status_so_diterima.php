<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SO yang status_bayar-nya 'sebagian' tapi status_so masih 'diproses' -- ini data dari
        // sebelum PembayaranService diperbaiki, jadi perlu dibetulkan manual sekali ini.
        // Pembayaran yang dikonfirmasi setelah perbaikan sudah otomatis benar dengan sendirinya.
        DB::table('sales_orders')
            ->where('status_bayar', 'sebagian')
            ->where('status_so', 'diproses')
            ->update(['status_so' => 'diterima']);
    }

    public function down(): void
    {
        // Sengaja tidak reversible -- begitu digabung balik ke 'diproses', tidak ada cara
        // membedakan lagi mana yang aslinya diambil manual vs hasil migration ini.
    }
};