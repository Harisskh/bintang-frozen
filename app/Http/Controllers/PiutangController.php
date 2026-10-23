<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\SalesOrder;
use App\Services\PembayaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class PiutangController extends Controller
{
    /** Daftar piutang aktif, pembayaran menunggu konfirmasi (Owner), serta riwayat konfirmasi dan penolakan. */
    public function index(Request $request)
    {
        $isOwner = auth()->user()->role === 'owner';
        // non-Owner hanya melihat data dari SO yang ditugaskan kepadanya
        $hanyaMilikSaya = fn ($q) => $q->whereHas('salesOrder', fn ($sq) => $sq->where('assigned_to', auth()->id()));

        $query = Receivable::with(['salesOrder', 'customer'])
            ->where('status_piutang', '!=', 'lunas')
            ->when(! $isOwner, $hanyaMilikSaya);

        if ($request->filled('cari')) {
            $keyword = $request->cari;
            $query->whereHas('customer', fn ($q) => $q->where('nama_toko', 'like', "%{$keyword}%"));
        }

        $totalPiutangAktif = (clone $query)->sum('saldo_sisa');
        $jumlahPiutangAktif = (clone $query)->count();

        $receivables = $query->latest()->paginate(10)->withQueryString();

        $pendingPayments = $isOwner
            ? Payment::with(['salesOrder.customer', 'pengaju'])->where('status_konfirmasi', 'menunggu')->latest()->get()
            : collect();

        $riwayatKonfirmasi = Payment::with(['salesOrder.customer', 'pengaju', 'pengonfirmasi'])
            ->where('status_konfirmasi', 'dikonfirmasi')
            ->when(! $isOwner, $hanyaMilikSaya)
            ->latest('tanggal_konfirmasi')
            ->paginate(10, ['*'], 'riwayat_page');

        $riwayatDitolak = $isOwner
            ? Payment::with(['salesOrder.customer', 'pengaju', 'pengonfirmasi'])->where('status_konfirmasi', 'ditolak')->latest('tanggal_konfirmasi')->paginate(10, ['*'], 'ditolak_page')
            : null;

        return view('piutang.index', compact(
            'receivables', 'pendingPayments', 'riwayatKonfirmasi', 'riwayatDitolak', 'totalPiutangAktif', 'jumlahPiutangAktif'
        ));
    }

    /** Owner mengonfirmasi atau menolak pembayaran yang diajukan (baris dikunci agar klik ganda tidak memprosesnya dua kali). */
    public function konfirmasiPembayaran(Request $request, Payment $payment)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak. Hanya Owner yang dapat mengonfirmasi pembayaran.');
        }
        if ($payment->status_konfirmasi !== 'menunggu') {
            abort(403, 'Pembayaran ini sudah pernah diproses sebelumnya.');
        }

        $request->validate([
            'aksi' => ['required', 'in:konfirmasi,tolak'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $salesOrder = $payment->salesOrder;
        $tolak = $request->aksi === 'tolak';

        try {
            DB::transaction(function () use ($request, $payment, $tolak) {
                // kunci baris lalu cek ulang status: dua request serentak tidak boleh sama-sama lolos
                $terkunci = Payment::lockForUpdate()->findOrFail($payment->id);
                abort_if($terkunci->status_konfirmasi !== 'menunggu', 403, 'Pembayaran ini sudah pernah diproses sebelumnya.');

                if ($tolak) {
                    $terkunci->update([
                        'status_konfirmasi' => 'ditolak',
                        'confirmed_by' => auth()->id(),
                        'tanggal_konfirmasi' => now(),
                        'catatan' => $request->catatan,
                    ]);
                    return;
                }

                SalesOrder::lockForUpdate()->findOrFail($terkunci->so_id); // kunci SO agar saldo piutang tidak dihitung ganda
                PembayaranService::konfirmasi($terkunci, auth()->id());
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage()); // nominal tidak valid: tampilkan pesan ramah, bukan halaman 500
        }

        $nominal = number_format($payment->jumlah_bayar, 0, ',', '.');

        if ($tolak) {
            ActivityLog::catat('Piutang', 'Tolak Pembayaran', "Menolak pembayaran Rp{$nominal} untuk SO {$salesOrder->nomor_so}: {$request->catatan}", $payment->id);

            return back()->with('success', 'Pembayaran ditolak.');
        }

        ActivityLog::catat('Piutang', 'Konfirmasi Pembayaran', "Mengonfirmasi pembayaran Rp{$nominal} untuk SO {$salesOrder->nomor_so}", $payment->id);

        return back()->with('success', 'Pembayaran berhasil dikonfirmasi.');
    }

    /** Cetak kwitansi pembayaran ke PDF (Owner atau staf yang ditugaskan; yang ditolak tidak bisa dicetak). */
    public function cetakKwitansi(Payment $payment)
    {
        $salesOrder = $payment->salesOrder;

        if (auth()->user()->role !== 'owner' && $salesOrder->assigned_to !== auth()->id()) {
            abort(403, 'Akses ditolak.');
        }
        if ($payment->status_konfirmasi === 'ditolak') {
            abort(403, 'Kwitansi tidak dapat dicetak untuk pembayaran yang ditolak.');
        }

        $payment->load(['salesOrder.customer', 'pengaju']);

        ActivityLog::catat('Piutang', 'Cetak Kwitansi', "Mencetak kwitansi pembayaran Rp" . number_format($payment->jumlah_bayar, 0, ',', '.') . " untuk SO {$salesOrder->nomor_so} (status: " . str_replace('_', ' ', $payment->status_konfirmasi) . ")", $payment->id);

        $pdf = Pdf::loadView('piutang.kwitansi', compact('payment'))->setPaper('a5', 'landscape');

        return $pdf->stream("Kwitansi-{$salesOrder->nomor_so}-{$payment->id}.pdf");
    }
}