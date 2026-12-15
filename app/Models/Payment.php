<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pembayaran atas satu Sales Order; konfirmasi dan pembatalan diproses lewat PembayaranService. */
class Payment extends Model
{
    protected $fillable = [
        'so_id', 'user_id', 'jumlah_bayar', 'metode_pembayaran', 'bukti_transfer',
        'status_konfirmasi', 'confirmed_by', 'tanggal_konfirmasi', 'catatan',
        'dibatalkan_oleh', 'tanggal_dibatalkan', 'alasan_pembatalan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_konfirmasi' => 'datetime',
            'tanggal_dibatalkan' => 'datetime',
        ];
    }

    public function salesOrder() { return $this->belongsTo(SalesOrder::class, 'so_id'); }
    public function pengaju() { return $this->belongsTo(User::class, 'user_id'); } // yang mengajukan
    public function pengonfirmasi() { return $this->belongsTo(User::class, 'confirmed_by'); } // yang mengonfirmasi
    public function pembatalOleh() { return $this->belongsTo(User::class, 'dibatalkan_oleh'); } // yang membatalkan
}
