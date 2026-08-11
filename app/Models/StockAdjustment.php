<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $table = 'stock_adjustments';

    protected $fillable = [
        'product_id', 'user_id', 'jenis_penyesuaian', 'jumlah',
        'kategori_alasan', 'alasan_penyesuaian', 'tanggal_penyesuaian',
    ];

    protected function casts(): array
    {
        return ['tanggal_penyesuaian' => 'date'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function labelKategori(string $kode): string
    {
        return match ($kode) {
            'keperluan_sendiri' => 'Keperluan Sendiri (Toko)',
            'rusak' => 'Barang Rusak/Tidak Layak',
            'koreksi_selisih' => 'Koreksi Selisih Stok',
            default => 'Lainnya',
        };
    }
}