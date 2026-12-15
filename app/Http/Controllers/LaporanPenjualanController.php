<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\Receivable;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanPenjualanController extends Controller
{
    /** Halaman laporan penjualan (khusus Owner) untuk periode yang dipilih. */
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->ambilPeriode($request);

        return view('laporan.index', array_merge($this->hitungLaporan($dari, $sampai, $request), compact('dari', 'sampai')));
    }

    /** Cetak laporan penjualan ke PDF (khusus Owner). */
    public function cetak(Request $request)
    {
        [$dari, $sampai] = $this->ambilPeriode($request);

        $data = $this->hitungLaporan($dari, $sampai, $request, untukCetak: true);
        $pdf = Pdf::loadView('laporan.cetak', array_merge($data, compact('dari', 'sampai')));

        return $pdf->stream("Laporan-Penjualan-{$dari}-sd-{$sampai}.pdf");
    }

    /** Tolak selain Owner, lalu ambil periode laporan (bawaan: awal bulan ini sampai hari ini). */
    private function ambilPeriode(Request $request): array
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak.');
        }

        return [
            $request->filled('dari') ? $request->dari : now()->startOfMonth()->format('Y-m-d'),
            $request->filled('sampai') ? $request->sampai : now()->format('Y-m-d'),
        ];
    }

    /** Logic inti laporan, dipakai bareng index() dan cetak() supaya angka di layar dan di PDF dijamin sama persis. */
    private function hitungLaporan(string $dari, string $sampai, Request $request, bool $untukCetak = false): array
    {
        // Total Penjualan = kas yang diterima & dikonfirmasi pada periode (cash basis, dari created_at pembayaran), bukan nilai total SO; piutang belum dibayar dicatat terpisah di totalPiutangAktif
        $totalPenjualan = Payment::where('status_konfirmasi', 'dikonfirmasi')
            ->whereDate('created_at', '>=', $dari)
            ->whereDate('created_at', '<=', $sampai)
            ->sum('jumlah_bayar');

        // Jumlah SO, customer aktif, produk terlaris, dan grafik berbasis SO yang barangnya sudah diterima (diterima/selesai), lepas dari status piutang
        $soTerhitung = SalesOrder::with('customer')
            ->whereIn('status_so', ['diterima', 'selesai'])
            ->whereDate('tanggal_so', '>=', $dari)
            ->whereDate('tanggal_so', '<=', $sampai);

        $jumlahSo = (clone $soTerhitung)->count();
        $jumlahCustomerAktif = (clone $soTerhitung)->pluck('customer_id')->unique()->count();

        $produkTerlaris = SoItem::query()
            ->join('sales_orders', 'so_items.so_id', '=', 'sales_orders.id')
            ->join('products', 'so_items.product_id', '=', 'products.id')
            ->whereIn('sales_orders.status_so', ['diterima', 'selesai'])
            ->whereDate('sales_orders.tanggal_so', '>=', $dari)
            ->whereDate('sales_orders.tanggal_so', '<=', $sampai)
            ->selectRaw('products.nama_produk, products.satuan, SUM(so_items.jumlah) as total_terjual, SUM(so_items.subtotal) as total_omzet')
            ->groupBy('products.id', 'products.nama_produk', 'products.satuan')
            ->orderByDesc('total_terjual')
            ->take(5)
            ->get();

        $grafikHarian = (clone $soTerhitung)
            ->selectRaw('DATE(tanggal_so) as tanggal, SUM(total_harga) as total')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        $totalPiutangAktif = Receivable::where('status_piutang', '!=', 'lunas')->sum('saldo_sisa');

        // PDF menampilkan semua transaksi tanpa pagination
        $transaksi = $untukCetak
            ? (clone $soTerhitung)->orderByDesc('tanggal_so')->get()
            : (clone $soTerhitung)->orderByDesc('tanggal_so')->paginate(10)->withQueryString();

        $riwayatPembatalan = Payment::with(['salesOrder.customer', 'pengaju', 'pengonfirmasi', 'pembatalOleh'])
            ->where('status_konfirmasi', 'dibatalkan')
            ->whereDate('tanggal_dibatalkan', '>=', $dari)
            ->whereDate('tanggal_dibatalkan', '<=', $sampai)
            ->orderBy('tanggal_dibatalkan')
            ->get();

        return compact('totalPenjualan', 'jumlahSo', 'jumlahCustomerAktif', 'produkTerlaris', 'grafikHarian', 'totalPiutangAktif', 'transaksi', 'riwayatPembatalan');
    }
}