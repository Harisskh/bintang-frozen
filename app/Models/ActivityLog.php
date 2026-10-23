<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Riwayat aksi penting pengguna, dicatat lewat ActivityLog::catat(). */
class ActivityLog extends Model
{
    public $timestamps = false; // hanya created_at, log tidak pernah diubah

    protected $fillable = ['user_id', 'modul', 'aksi', 'detail', 'id_referensi'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Catat satu aksi bisnis (sengaja manual, bukan Observer, agar deskripsinya bermakna). */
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