<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class MonitoringStokController extends Controller
{
    /** Monitoring stok produk dengan pencarian, filter kategori, dan pengurutan stok. */
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('cari')) {
            $query->where('nama_produk', 'like', '%' . $request->cari . '%');
        }
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        match ($request->urutan) {
            'terkecil' => $query->orderBy('stok'),
            'terbesar' => $query->orderByDesc('stok'),
            default => $query->orderBy('nama_produk'),
        };

        $produk = $query->paginate(10)->withQueryString();
        $daftarKategori = Product::distinct()->pluck('kategori');
        $totalProduk = Product::count();
        $totalStok = Product::sum('stok');

        return view('monitoring-stok.index', compact('produk', 'daftarKategori', 'totalProduk', 'totalStok'));
    }
}