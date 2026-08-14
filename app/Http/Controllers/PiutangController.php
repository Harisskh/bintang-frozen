<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Receivable;
use App\Services\PembayaranService;
use Illuminate\Http\Request;

class PiutangController extends Controller
{
    public function index(Request $request)
    {
        $query = Receivable::with(['salesOrder', 'customer'])
            ->where('status_piutang', '!=', 'lunas');

        if (auth()->user()->role !== 'owner') {
            $query->whereHas('salesOrder', fn ($q) => $q->where('assigned_to', auth()->id()));
        }

        if ($request->filled('cari')) {
            $keyword = $request->cari;
            $query->whereHas('customer', fn ($q) => $q->where('nama_toko', 'like', "%{$keyword}%"));
        }

        $totalPiutangAktif = (clone $query)->sum('saldo_sisa');
        $jumlahPiutangAktif = (clone $query)->count();

        $receivables = $query->latest()->paginate(10)->withQueryString();

        $pendingPayments = auth()->user()->role === 'owner'
            ? Payment::with(['salesOrder.customer', 'pengaju'])
                ->where('status_konfirmasi', 'menunggu')
                ->latest()
                ->get()
            : collect();

        $riwayatKonfirmasi = Payment::with(['salesOrder.customer', 'pengaju', 'pengonfirmasi'])
            ->where('status_konfirmasi', 'dikonfirmasi')
            ->when(auth()->user()->role !== 'owner', fn ($q) => $q->whereHas('salesOrder', fn ($sq) => $sq->where('assigned_to', auth()->id())))
            ->latest('tanggal_konfirmasi')
            ->paginate(10, ['*'], 'riwayat_page');

        $riwayatDitolak = auth()->user()->role === 'owner'
            ? Payment::with(['salesOrder.customer', 'pengaju', 'pengonfirmasi'])
                ->where('status_konfirmasi', 'ditolak')
                ->latest('tanggal_konfirmasi')
                ->paginate(10, ['*'], 'ditolak_page')
            : null;

        return view('piutang.index', compact(
            'receivables', 'pendingPayments', 'riwayatKonfirmasi', 'riwayatDitolak', 'totalPiutangAktif', 'jumlahPiutangAktif'
        ));
    }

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

        if ($request->aksi === 'tolak') {
            $payment->update([
                'status_konfirmasi' => 'ditolak',
                'confirmed_by' => auth()->id(),
                'tanggal_konfirmasi' => now(),
                'catatan' => $request->catatan,
            ]);

            ActivityLog::catat(
                'Piutang',
                'Tolak Pembayaran',
                "Menolak pembayaran Rp" . number_format($payment->jumlah_bayar, 0, ',', '.') . " untuk SO {$salesOrder->nomor_so}: {$request->catatan}",
                $payment->id
            );

            return back()->with('success', 'Pembayaran ditolak.');
        }

        PembayaranService::konfirmasi($payment, auth()->id());

        ActivityLog::catat(
            'Piutang',
            'Konfirmasi Pembayaran',
            "Mengonfirmasi pembayaran Rp" . number_format($payment->jumlah_bayar, 0, ',', '.') . " untuk SO {$salesOrder->nomor_so}",
            $payment->id
        );

        return back()->with('success', 'Pembayaran berhasil dikonfirmasi.');
    }
}