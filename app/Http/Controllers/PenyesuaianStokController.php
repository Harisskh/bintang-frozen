<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenyesuaianStokController extends Controller
{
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

        $penyesuaian = $query->latest('tanggal_penyesuaian')->paginate(10)->withQueryString();

        return view('penyesuaian-stok.index', compact('penyesuaian'));
    }

    public function create()
    {
        $produk = Product::orderBy('nama_produk')->get();
        return view('penyesuaian-stok.create', compact('produk'));
    }

    public function store(StoreStockAdjustmentRequest $request)
    {
        $penyesuaian = DB::transaction(function () use ($request) {
            $penyesuaian = StockAdjustment::create([
                'product_id' => $request->product_id,
                'user_id' => auth()->id(),
                'jenis_penyesuaian' => $request->jenis_penyesuaian,
                'jumlah' => $request->jumlah,
                'kategori_alasan' => $request->kategori_alasan,
                'alasan_penyesuaian' => $request->alasan_penyesuaian,
                'tanggal_penyesuaian' => $request->tanggal_penyesuaian,
            ]);

            if ($request->jenis_penyesuaian === 'pengurangan') {
                Product::where('id', $request->product_id)->decrement('stok', $request->jumlah);
            } else {
                Product::where('id', $request->product_id)->increment('stok', $request->jumlah);
            }

            return $penyesuaian;
        });

        $penyesuaian->load('product');
        $jenisLabel = $request->jenis_penyesuaian === 'pengurangan' ? 'Pengurangan' : 'Penambahan';

        ActivityLog::catat(
            'Penyesuaian Stok',
            $jenisLabel,
            "{$jenisLabel} stok {$penyesuaian->product->nama_produk} sebanyak {$request->jumlah} {$penyesuaian->product->satuan}",
            $penyesuaian->id
        );

        return redirect()->route('penyesuaian-stok.index')->with('success', 'Penyesuaian stok berhasil dicatat.');
    }
}