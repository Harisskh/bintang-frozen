<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris produk dalam barang masuk: jumlah dan harga beli satuan. */
class StockInItem extends Model
{
    protected $fillable = ['stock_in_id', 'product_id', 'jumlah', 'harga_satuan'];

    public function stockIn() { return $this->belongsTo(StockIn::class); }
    public function product() { return $this->belongsTo(Product::class); }
}