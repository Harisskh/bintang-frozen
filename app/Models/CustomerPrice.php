<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Harga khusus satu produk untuk satu customer. */
class CustomerPrice extends Model
{
    protected $fillable = ['customer_id', 'product_id', 'harga_khusus'];

    protected function casts(): array
    {
        return ['harga_khusus' => 'integer'];
    }

    public function customer() { return $this->belongsTo(Customer::class); }
    public function product() { return $this->belongsTo(Product::class); }
}