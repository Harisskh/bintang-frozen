<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenyesuaianStokController extends Controller
{
    /** Daftar penyesuaian stok dengan pencarian produk dan filter tanggal. */
    public function index(Request $request)
    {
        $query = StockAdjustment::with(['product', 'user']);

        if ($request->filled('cari')) {
            $keyword = $request->cari;
            $query->whereHas('product', fn ($q) => $q->where('nama_produk', 'like', "%{$keyword}%"));
        }
        if ($request->filled('dari')) {
            $query->whereDate('tanggal_penyesuaian', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_penyesuaian', '<=', $request->sampai);
        }

        $penyesuaian = $query->latest('created_at')->paginate(10)->withQueryString();

        return view('penyesuaian-stok.index', compact('penyesuaian'));
    }

    /** Form penyesuaian stok baru. */
    public function create()
    {
        $produk = Product::orderBy('nama_produk')->get();
        return view('penyesuaian-stok.create', compact('produk'));
    }

    /** Simpan penyesuaian stok sekaligus menambah atau mengurangi stok produk. */
    public function store(StoreStockAdjustmentRequest $request)
    {
        $penyesuaian = DB::transaction(function () use ($request) {
            // kunci baris produk lalu cek ulang stok, supaya dua pengurangan bersamaan tidak sama-sama lolos
            $stok = Product::lockForUpdate()->findOrFail($request->product_id)->stok;
            $pengurangan = $request->jenis_penyesuaian === 'pengurangan';

            if ($pengurangan && $request->jumlah > $stok) {
                throw ValidationException::withMessages(['jumlah' => "Jumlah penyesuaian melebihi stok tersedia ({$stok})."]);
            }

            $penyesuaian = StockAdjustment::create([
                'product_id' => $request->product_id,
                'user_id' => auth()->id(),
                'jenis_penyesuaian' => $request->jenis_penyesuaian,
                'jumlah' => $request->jumlah,
                'kategori_alasan' => $request->kategori_alasan,
                'alasan_penyesuaian' => $request->alasan_penyesuaian,
                'tanggal_penyesuaian' => $request->tanggal_penyesuaian,
            ]);

            if ($pengurangan) {
                Product::where('id', $request->product_id)->decrement('stok', $request->jumlah);
            } else {
                Product::where('id', $request->product_id)->increment('stok', $request->jumlah);
            }

            return $penyesuaian;
        });

        $penyesuaian->load('product');
        $jenisLabel = $request->jenis_penyesuaian === 'pengurangan' ? 'Pengurangan' : 'Penambahan';

        ActivityLog::catat('Penyesuaian Stok', $jenisLabel, "{$jenisLabel} stok {$penyesuaian->product->nama_produk} sebanyak {$request->jumlah} {$penyesuaian->product->satuan}", $penyesuaian->id);

        return redirect()->route('penyesuaian-stok.index')->with('success', 'Penyesuaian stok berhasil dicatat.');
    }
}