<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\Receivable;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanPenjualanController extends Controller
{
    public function index(Request $request)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak.');
        }

        $dari = $request->filled('dari') ? $request->dari : now()->startOfMonth()->format('Y-m-d');
        $sampai = $request->filled('sampai') ? $request->sampai : now()->format('Y-m-d');

        return view('laporan.index', array_merge(
            $this->hitungLaporan($dari, $sampai, $request),
            compact('dari', 'sampai')
        ));
    }

    public function cetak(Request $request)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak.');
        }

        $dari = $request->filled('dari') ? $request->dari : now()->startOfMonth()->format('Y-m-d');
        $sampai = $request->filled('sampai') ? $request->sampai : now()->format('Y-m-d');

        $data = $this->hitungLaporan($dari, $sampai, $request, untukCetak: true);

        $pdf = Pdf::loadView('laporan.cetak', array_merge($data, compact('dari', 'sampai')));

        return $pdf->stream("Laporan-Penjualan-{$dari}-sd-{$sampai}.pdf");
    }

    /**
     * Logic inti laporan, dipakai bareng oleh index() (tampilan web) dan cetak() (PDF)
     * supaya angka yang ditampilkan di layar dan di PDF DIJAMIN sama persis.
     */
    private function hitungLaporan(string $dari, string $sampai, Request $request, bool $untukCetak = false): array
    {
        $soSelesai = SalesOrder::with('customer')
            ->where('status_so', 'selesai')
            ->whereDate('tanggal_so', '>=', $dari)
            ->whereDate('tanggal_so', '<=', $sampai);

        $totalPenjualan = (clone $soSelesai)->sum('total_harga');
        $jumlahSo = (clone $soSelesai)->count();
        $jumlahCustomerAktif = (clone $soSelesai)->pluck('customer_id')->unique()->count();

        $produkTerlaris = SoItem::query()
            ->join('sales_orders', 'so_items.so_id', '=', 'sales_orders.id')
            ->join('products', 'so_items.product_id', '=', 'products.id')
            ->where('sales_orders.status_so', 'selesai')
            ->whereDate('sales_orders.tanggal_so', '>=', $dari)
            ->whereDate('sales_orders.tanggal_so', '<=', $sampai)
            ->selectRaw('products.nama_produk, products.satuan, SUM(so_items.jumlah) as total_terjual, SUM(so_items.subtotal) as total_omzet')
            ->groupBy('products.id', 'products.nama_produk', 'products.satuan')
            ->orderByDesc('total_terjual')
            ->take(5)
            ->get();

        $grafikHarian = (clone $soSelesai)
            ->selectRaw('DATE(tanggal_so) as tanggal, SUM(total_harga) as total')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        $totalPiutangAktif = Receivable::where('status_piutang', '!=', 'lunas')->sum('saldo_sisa');

        // Halaman cetak (PDF) tampilkan semua transaksi tanpa pagination
        $transaksi = $untukCetak
            ? (clone $soSelesai)->orderByDesc('tanggal_so')->get()
            : (clone $soSelesai)->orderByDesc('tanggal_so')->paginate(10)->withQueryString();

        return compact('totalPenjualan', 'jumlahSo', 'jumlahCustomerAktif', 'produkTerlaris', 'grafikHarian', 'totalPiutangAktif', 'transaksi');
    }
}