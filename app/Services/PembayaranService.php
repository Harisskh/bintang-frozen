<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Receivable;
use Illuminate\Support\Facades\DB;

class PembayaranService
{
    /** Konfirmasi pembayaran: validasi jumlah, hitung sisa piutang, lalu perbarui Payment, SalesOrder, dan Receivable (melempar DomainException bila jumlah tidak valid). */
    public static function konfirmasi(Payment $payment, int $confirmedBy): void
    {
        $salesOrder = $payment->salesOrder;
        $jumlahBayar = $payment->jumlah_bayar;

        // Sisa piutang = total SO dikurangi pembayaran yang sudah dikonfirmasi (label "Node n" = CFG pengujian white-box)
        $saldoPiutang = $salesOrder->total_harga
            - $salesOrder->payments()->where('status_konfirmasi', 'dikonfirmasi')->sum('jumlah_bayar');

        // Node 1 (gagal = Node 7)
        if ($jumlahBayar <= 0) {
            throw new \DomainException('Jumlah bayar harus lebih dari 0.');
        }

        // Node 2 (gagal = Node 6)
        if ($jumlahBayar > $saldoPiutang) {
            throw new \DomainException('Jumlah bayar melebihi saldo piutang.');
        }

        // Node 3
        if ($jumlahBayar == $saldoPiutang) {
            $status = 'lunas';      // Node 4
            $saldoBaru = 0;
        } else {
            $status = 'sebagian';   // Node 5
            $saldoBaru = $saldoPiutang - $jumlahBayar;
        }

        // Node 8: simpan semua perubahan dalam satu transaksi
        DB::transaction(function () use ($payment, $confirmedBy, $salesOrder, $status, $saldoBaru) {
            $payment->update([
                'status_konfirmasi' => 'dikonfirmasi',
                'confirmed_by' => $confirmedBy,
                'tanggal_konfirmasi' => now(),
            ]);

            $salesOrder->update([
                'status_bayar' => $status,
                'metode_pembayaran' => $payment->metode_pembayaran,
                // pembayaran yang dikonfirmasi dianggap bukti barang sudah diterima (tidak ada langkah konfirmasi terpisah)
                'status_so' => $status === 'lunas' ? 'selesai' : 'diterima',
            ]);

            Receivable::updateOrCreate(['so_id' => $salesOrder->id], [
                'customer_id' => $salesOrder->customer_id,
                'saldo_awal' => $salesOrder->total_harga,
                'saldo_sisa' => $saldoBaru,
                'status_piutang' => $status,
            ]);
        });
    }
}