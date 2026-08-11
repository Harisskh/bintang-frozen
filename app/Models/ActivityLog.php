<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public $timestamps = false; // cuma created_at, tidak ada updated_at (log tidak pernah diubah)

    protected $fillable = [
        'user_id',
        'modul',
        'aksi',
        'detail',
        'id_referensi',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper pencatat log, dipanggil dari controller manapun setelah aksi penting berhasil.
     * Sengaja bukan lewat Model Observer (auto-hook create/update/delete) karena banyak
     * aksi di sistem ini bersifat bisnis (misal "Ambil SO", "Konfirmasi Pembayaran"),
     * bukan sekadar CRUD polos — jadi butuh deskripsi yang ditulis manual per aksi
     * supaya log-nya bermakna, bukan cuma "Model X diubah".
     */
    public static function catat(string $modul, string $aksi, ?string $detail = null, ?int $idReferensi = null): void
    {
        self::create([
            'user_id' => auth()->id(),
            'modul' => $modul,
            'aksi' => $aksi,
            'detail' => $detail,
            'id_referensi' => $idReferensi,
        ]);
    }
}