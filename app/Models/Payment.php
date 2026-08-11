<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'so_id',
        'user_id',
        'jumlah_bayar',
        'metode_pembayaran',
        'bukti_transfer',
        'status_konfirmasi',
        'confirmed_by',
        'tanggal_konfirmasi',
        'catatan',
    ];

    protected function casts(): array
    {
        return ['tanggal_konfirmasi' => 'datetime'];
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function pengaju()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengonfirmasi()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}