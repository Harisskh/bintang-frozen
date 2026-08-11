<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    protected $fillable = [
        'nomor_so',
        'customer_id',
        'user_id',
        'assigned_to',
        'tanggal_so',
        'tanggal_pengiriman',
        'metode_pembayaran',
        'status_so',
        'status_bayar',
        'total_harga',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_so' => 'date',
            'tanggal_pengiriman' => 'date',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Siapa yang MEMBUAT SO (owner atau staf ber-izin)
    public function pembuat()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Siapa yang DITUGASKAN mengerjakan SO ini (sales/staf gudang)
    public function staf()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function items()
    {
        return $this->hasMany(SoItem::class, 'so_id');
    }

    /**
     * Generate nomor SO otomatis format SO-2026-0001, urut per tahun.
     * WAJIB dipanggil di dalam DB::transaction() + lockForUpdate(),
     * supaya kalau 2 orang klik "Simpan" nyaris bersamaan,
     * keduanya tidak dapat nomor yang sama (race condition).
     */
    public static function generateNomorSo(): string
    {
        $terakhir = self::orderByDesc('id')->lockForUpdate()->first();

        $urutanBaru = $terakhir
            ? ((int) substr($terakhir->nomor_so, 2)) + 1
            : 1;

        return 'BF' . str_pad($urutanBaru, 4, '0', STR_PAD_LEFT);
    }

    public function receivable()
    {
        return $this->hasOne(Receivable::class, 'so_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'so_id');
    }
}