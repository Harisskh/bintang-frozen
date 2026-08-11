<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockIn extends Model
{
    protected $fillable = [
        'nomor_bm',
        'supplier_id',
        'user_id',
        'tanggal_masuk',
        'keterangan',
        'status_konfirmasi',
        'confirmed_by',
        'tanggal_konfirmasi',
        'catatan_konfirmasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_konfirmasi' => 'datetime',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items()
    {
        return $this->hasMany(StockInItem::class);
    } 
    
    public static function nomorBmBerikutnya(?string $tanggalMasuk = null): string
    {
        $tahun = $tanggalMasuk ? \Carbon\Carbon::parse($tanggalMasuk)->year : now()->year;

        $terakhir = static::where('nomor_bm', 'like', "BM-{$tahun}-%")
            ->orderByDesc('nomor_bm')
            ->value('nomor_bm');

        $urutan = 1;
        if ($terakhir && preg_match('/(\d+)$/', $terakhir, $match)) {
            $urutan = ((int) $match[1]) + 1;
        }

        return sprintf('BM-%d-%04d', $tahun, $urutan);
    }
}