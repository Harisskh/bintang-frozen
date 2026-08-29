<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Receivable;
use Illuminate\Support\Facades\DB;

class PembayaranService
{
    public static function konfirmasi(Payment $payment, int $confirmedBy): void
    {
        $salesOrder = $payment->salesOrder;
        $jumlahBayar = $payment->jumlah_bayar;

        $saldoPiutang = $salesOrder->total_harga - $salesOrder->payments()
            ->where('status_konfirmasi', 'dikonfirmasi')
            ->sum('jumlah_bayar');

        // Node 1
        if ($jumlahBayar <= 0) {
            throw new \Exception('Jumlah bayar harus lebih dari 0.');
        }

        // Node 2
        if ($jumlahBayar > $saldoPiutang) {
            throw new \Exception('Jumlah bayar melebihi saldo piutang.');
        }

        // Node 3
        if ($jumlahBayar == $saldoPiutang) {
            $status = 'lunas';       // Node 4
            $saldoBaru = 0;
        } else {
            $status = 'sebagian';    // Node 5
            $saldoBaru = $saldoPiutang - $jumlahBayar;
        }

        // Node 8
        DB::transaction(function () use ($payment, $confirmedBy, $salesOrder, $status, $saldoBaru) {
            $payment->update([
                'status_konfirmasi' => 'dikonfirmasi',
                'confirmed_by' => $confirmedBy,
                'tanggal_konfirmasi' => now(),
            ]);

            $salesOrder->update([
                'status_bayar' => $status,
                'metode_pembayaran' => $payment->metode_pembayaran,
                'status_so' => $status === 'lunas' ? 'selesai' : $salesOrder->status_so,
            ]);

            Receivable::updateOrCreate(
                ['so_id' => $salesOrder->id],
                [
                    'customer_id' => $salesOrder->customer_id,
                    'saldo_awal' => $salesOrder->total_harga,
                    'saldo_sisa' => $saldoBaru,
                    'status_piutang' => $status,
                ]
            );
        });
    }
}