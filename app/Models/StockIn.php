<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Barang masuk dari supplier (header), rinciannya di StockInItem. */
class StockIn extends Model
{
    protected $fillable = [
        'nomor_bm', 'supplier_id', 'user_id', 'tanggal_masuk', 'keterangan',
        'status_konfirmasi', 'confirmed_by', 'tanggal_konfirmasi', 'catatan_konfirmasi',
    ];

    protected function casts(): array
    {
        return ['tanggal_masuk' => 'date', 'tanggal_konfirmasi' => 'datetime'];
    }

    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function user() { return $this->belongsTo(User::class); } // yang mencatat
    public function confirmedBy() { return $this->belongsTo(User::class, 'confirmed_by'); } // yang mengonfirmasi
    public function items() { return $this->hasMany(StockInItem::class); }

    /** Nomor BM berikutnya, format BM-2026-0001 (urut per tahun dari $tanggalMasuk, bawaan tahun ini); wajib dipanggil di dalam transaksi karena baris terakhir dikunci. */
    public static function nomorBmBerikutnya(?string $tanggalMasuk = null): string
    {
        $tahun = Carbon::parse($tanggalMasuk ?? now())->year;

        $terakhir = static::where('nomor_bm', 'like', "BM-{$tahun}-%")->orderByDesc('nomor_bm')->lockForUpdate()->value('nomor_bm');
        $urutan = $terakhir ? ((int) Str::afterLast($terakhir, '-')) + 1 : 1;

        return sprintf('BM-%d-%04d', $tahun, $urutan);
    }
}