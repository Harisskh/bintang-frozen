<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Toko pelanggan yang memesan barang lewat Sales Order. */
class Customer extends Model
{
    protected $fillable = ['nama_toko', 'no_hp', 'alamat', 'is_active'];
}