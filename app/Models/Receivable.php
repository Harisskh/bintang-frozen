<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Piutang: sisa tagihan satu Sales Order yang belum dibayar customer. */
class Receivable extends Model
{
    protected $fillable = ['so_id', 'customer_id', 'saldo_awal', 'saldo_sisa', 'status_piutang'];

    public function salesOrder() { return $this->belongsTo(SalesOrder::class, 'so_id'); }
    public function customer() { return $this->belongsTo(Customer::class); }
}