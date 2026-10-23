<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\ActivityLog;
use App\Models\CustomerPrice;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdukController extends Controller
{
    /** Daftar produk dengan pencarian, filter kategori, dan harga beli terakhir. */
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('cari')) {
            $query->where('nama_produk', 'like', '%' . $request->cari . '%');
        }
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $produk = $query->orderBy('nama_produk')->paginate(10)->withQueryString();
        $daftarKategori = Product::distinct()->pluck('kategori');

        // harga beli terakhir hanya dihitung untuk produk di halaman ini, supaya tetap cepat walau katalog ratusan produk
        $hargaBeliTerakhir = DB::table('stock_in_items')
            ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
            ->whereIn('stock_in_items.product_id', $produk->pluck('id'))
            ->where('stock_ins.status_konfirmasi', 'dikonfirmasi')
            ->orderByDesc('stock_in_items.created_at')
            ->get(['stock_in_items.product_id', 'stock_in_items.harga_satuan'])
            ->groupBy('product_id')
            ->map(fn($items) => $items->first()->harga_satuan);

        return view('produk.index', compact('produk', 'daftarKategori', 'hargaBeliTerakhir'));
    }

    /** Form tambah produk. */
    public function create()
    {
        $daftarKategori = Product::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        return view('produk.create', compact('daftarKategori'));
    }

    /** Simpan produk baru. */
    public function store(StoreProductRequest $request)
    {
        $produk = Product::create($request->validated());

        ActivityLog::catat('Produk', 'Tambah', "Menambahkan produk {$produk->nama_produk}", $produk->id);

        return redirect()->route('produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    /** Form ubah produk. */
    public function edit(Product $produk)
    {
        $daftarKategori = Product::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        return view('produk.edit', compact('produk', 'daftarKategori'));
    }

    /** Simpan perubahan produk; bila harga jual berubah, harga khusus terkait disesuaikan agar selisihnya (diskon) tetap sama. */
    public function update(UpdateProductRequest $request, Product $produk)
    {
        $hargaLama = $produk->harga_default;
        $hargaBaru = $request->harga_default;

        $produk->update($request->validated());

        ActivityLog::catat('Produk', 'Ubah', "Memperbarui data produk {$produk->nama_produk}", $produk->id);

        if ($hargaBaru != $hargaLama) {
            $adaYangDisesuaikan = false;

            foreach (CustomerPrice::where('product_id', $produk->id)->get() as $cp) {
                $selisih = $hargaLama - $cp->harga_khusus;
                $hargaKhususBaru = max(1, $hargaBaru - $selisih);

                if ($hargaKhususBaru != $cp->harga_khusus) {
                    $cp->update(['harga_khusus' => $hargaKhususBaru]);
                    $adaYangDisesuaikan = true;
                }
            }

            if ($adaYangDisesuaikan) {
                session()->flash('warning', 'Harga jual berubah — harga khusus pelanggan yang terkait produk ini otomatis disesuaikan supaya selisihnya tetap konsisten. Mohon cek kembali di halaman Harga Khusus.');
            }
        }

        return redirect()->route('produk.index')->with('success', 'Produk berhasil diperbarui.');
    }

    /** Hapus produk; ditolak bila sudah punya riwayat transaksi. */
    public function destroy(Product $produk)
    {
        $punyaRiwayat = DB::table('so_items')->where('product_id', $produk->id)->exists()
            || DB::table('stock_in_items')->where('product_id', $produk->id)->exists();

        if ($punyaRiwayat) {
            return back()->with('error', 'Produk tidak dapat dihapus karena memiliki riwayat transaksi.');
        }

        $produk->delete();
        ActivityLog::catat('Produk', 'Hapus', "Menghapus produk {$produk->nama_produk}", $produk->id);

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}