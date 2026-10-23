<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris produk dalam Sales Order (jumlah, harga satuan, subtotal). */
class SoItem extends Model
{
    protected $fillable = ['so_id', 'product_id', 'jumlah', 'harga_satuan', 'subtotal'];

    public function salesOrder() { return $this->belongsTo(SalesOrder::class, 'so_id'); }
    public function product() { return $this->belongsTo(Product::class); }
}