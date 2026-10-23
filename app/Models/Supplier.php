<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pemasok yang mengirim barang (dicatat di StockIn). */
class Supplier extends Model
{
    protected $fillable = ['nama_supplier', 'no_hp', 'alamat', 'is_active'];
}