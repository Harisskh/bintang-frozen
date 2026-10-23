<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sales Order (SO): pesanan penjualan ke customer, rinciannya di SoItem. */
class SalesOrder extends Model
{
    protected $fillable = [
        'nomor_so', 'customer_id', 'user_id', 'assigned_to', 'tanggal_so', 'tanggal_pengiriman',
        'metode_pembayaran', 'status_so', 'status_bayar', 'total_harga', 'catatan',
    ];

    protected function casts(): array
    {
        return ['tanggal_so' => 'date', 'tanggal_pengiriman' => 'date'];
    }

    public function customer() { return $this->belongsTo(Customer::class); }
    public function pembuat() { return $this->belongsTo(User::class, 'user_id'); } // yang membuat SO (owner/staf ber-izin)
    public function staf() { return $this->belongsTo(User::class, 'assigned_to'); } // yang ditugaskan mengerjakan SO
    public function items() { return $this->hasMany(SoItem::class, 'so_id'); }
    public function receivable() { return $this->hasOne(Receivable::class, 'so_id'); }
    public function payments() { return $this->hasMany(Payment::class, 'so_id'); }

    /** Nomor SO berikutnya, format BF0001 (urut global); WAJIB di dalam DB::transaction() karena memakai lockForUpdate(). */
    public static function generateNomorSo(): string
    {
        $terakhir = self::orderByDesc('id')->lockForUpdate()->first();
        $urutan = $terakhir ? ((int) substr($terakhir->nomor_so, 2)) + 1 : 1;

        return 'BF'.str_pad($urutan, 4, '0', STR_PAD_LEFT);
    }
}