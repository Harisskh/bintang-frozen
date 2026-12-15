<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status_konfirmasi', ['menunggu', 'dikonfirmasi', 'ditolak', 'dibatalkan'])
                ->default('menunggu')
                ->change();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users');
            $table->timestamp('tanggal_dibatalkan')->nullable();
            $table->text('alasan_pembatalan')->nullable();
        });
    }

    public function down(): void
    {
        // enum sengaja dibiarkan agar data berstatus 'dibatalkan' tidak rusak
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibatalkan_oleh');
            $table->dropColumn(['tanggal_dibatalkan', 'alasan_pembatalan']);
        });
    }
};
