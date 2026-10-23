<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Produk frozen food yang dijual, lengkap dengan harga default dan stok. */
class Product extends Model
{
    protected $fillable = ['nama_produk', 'kategori', 'satuan', 'isi_per_satuan', 'harga_default', 'stok'];

    protected function casts(): array
    {
        return ['harga_default' => 'integer', 'isi_per_satuan' => 'integer', 'stok' => 'integer'];
    }

    /** Nama untuk ditampilkan, mis. "Nugget XYZ (12 pcs)", dipakai sebagai $produk->nama_tampil. */
    public function getNamaTampilAttribute(): string
    {
        return "{$this->nama_produk} ({$this->isi_per_satuan} pcs)";
    }
}