<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'nama_produk', 'kategori', 'satuan', 'isi_per_satuan', 'harga_default', 'stok',
    ];

    protected function casts(): array
    {
        return [
            'harga_default' => 'integer',
            'isi_per_satuan' => 'integer',
            'stok' => 'integer',
        ];
    }

    // Accessor: nama gabungan buat ditampilkan, misal "Nugget XYZ (12 pcs)"
    public function getNamaTampilAttribute(): string
    {
        return "{$this->nama_produk} ({$this->isi_per_satuan} pcs)";
    }
}