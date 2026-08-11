<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Receivable;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\StockAdjustment;  
use App\Models\StockIn; 

class DashboardController extends Controller
{
    public function index()
    {
        if (auth()->user()->role === 'owner') {
            return $this->dashboardOwner();
        }

        return $this->dashboardStaf();
    }

    private function dashboardOwner()
    {
        $hariIni = now()->toDateString();
        $awalBulan = now()->startOfMonth()->toDateString();

        $jumlahSoHariIni = SalesOrder::whereDate('tanggal_so', $hariIni)->count();

        $penjualanBulanIni = SalesOrder::where('status_so', 'selesai')
            ->whereDate('tanggal_so', '>=', $awalBulan)
            ->whereDate('tanggal_so', '<=', $hariIni)
            ->sum('total_harga');

        $totalPiutangAktif = Receivable::where('status_piutang', '!=', 'lunas')->sum('saldo_sisa');

        $pembayaranMenunggu = Payment::with(['salesOrder.customer', 'pengaju'])
            ->where('status_konfirmasi', 'menunggu')
            ->latest()
            ->get();

        $barangMasukMenunggu = StockIn::with(['supplier', 'user'])
            ->withCount('items')
            ->where('status_konfirmasi', 'menunggu')
            ->latest('tanggal_masuk')
            ->get();

        $soBerjalan = SalesOrder::with(['customer', 'staf'])
            ->whereIn('status_so', ['menunggu', 'diproses'])
            ->latest('tanggal_so')
            ->take(10)
            ->get();

        $grafik7Hari = SalesOrder::where('status_so', 'selesai')
            ->whereDate('tanggal_so', '>=', now()->subDays(6)->toDateString())
            ->selectRaw('DATE(tanggal_so) as tanggal, SUM(total_harga) as total')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        $produkTerlaris = SoItem::query()
            ->join('sales_orders', 'so_items.so_id', '=', 'sales_orders.id')
            ->join('products', 'so_items.product_id', '=', 'products.id')
            ->where('sales_orders.status_so', 'selesai')
            ->whereDate('sales_orders.tanggal_so', '>=', $awalBulan)
            ->selectRaw('products.nama_produk, products.satuan, SUM(so_items.jumlah) as total_terjual')
            ->groupBy('products.id', 'products.nama_produk', 'products.satuan')
            ->orderByDesc('total_terjual')
            ->take(5)
            ->get();

        return view('dashboard.owner', compact(
            'jumlahSoHariIni', 'penjualanBulanIni', 'totalPiutangAktif',
            'pembayaranMenunggu', 'soBerjalan', 'grafik7Hari', 'produkTerlaris',
            'barangMasukMenunggu'
        ));
    }

    private function dashboardStaf()
    {
        $userId = auth()->id();
        $awalBulan = now()->startOfMonth();

        $soPerluDiambil = SalesOrder::with('customer')
            ->where('assigned_to', $userId)
            ->where('status_so', 'menunggu')
            ->orderBy('tanggal_pengiriman')
            ->get();

        $soDiproses = SalesOrder::with('customer')
            ->where('assigned_to', $userId)
            ->where('status_so', 'diproses')
            ->orderBy('tanggal_pengiriman')
            ->get();

        $soSelesaiBulanIni = SalesOrder::where('assigned_to', $userId)
            ->where('status_so', 'selesai')
            ->whereDate('tanggal_so', '>=', $awalBulan)
            ->count();

        $pembayaranSaya = Payment::with('salesOrder')
            ->where('user_id', $userId)
            ->latest()
            ->take(10)
            ->get();

        $menungguKonfirmasi = $pembayaranSaya->where('status_konfirmasi', 'menunggu')->count();

        $data = compact('soPerluDiambil', 'soDiproses', 'soSelesaiBulanIni', 'pembayaranSaya', 'menungguKonfirmasi');

        if (auth()->user()->role === 'staf_gudang') {
            $data['jumlahBarangMasuk'] = StockIn::where('user_id', $userId)
                ->whereDate('tanggal_masuk', '>=', $awalBulan)
                ->count();

            $data['barangMasukTerakhir'] = StockIn::with('supplier')
                ->where('user_id', $userId)
                ->latest('tanggal_masuk')
                ->take(5)
                ->get();
        }

        return view('dashboard.staf', $data);
    }
}