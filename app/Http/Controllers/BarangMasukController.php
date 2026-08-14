<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockInRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarangMasukController extends Controller
{
    public function index(Request $request)
    {
        $query = StockIn::with(['supplier', 'user'])->withCount('items');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_masuk', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_masuk', '<=', $request->sampai);
        }

        $stockIns = $query->latest('tanggal_masuk')->paginate(10)->withQueryString();

        $daftarSupplier = Supplier::orderBy('nama_supplier')->get();

        $pendingStockIns = collect();
        if (auth()->user()->role === 'owner') {
            $pendingStockIns = StockIn::with(['supplier', 'user'])
                ->withCount('items')
                ->where('status_konfirmasi', 'menunggu')
                ->latest('tanggal_masuk')
                ->get();
        }

        return view('barang-masuk.index', compact('stockIns', 'pendingStockIns', 'daftarSupplier'));
    }

    public function create()
    {
        $supplier = Supplier::orderBy('nama_supplier')->get();
        $produk = Product::orderBy('nama_produk')->get();

        $hargaTerakhir = [];
        foreach ($produk as $p) {
            $terakhir = StockInItem::where('product_id', $p->id)
                ->whereHas('stockIn', fn ($q) => $q->where('status_konfirmasi', 'dikonfirmasi'))
                ->latest('created_at')
                ->first();
            $hargaTerakhir[$p->id] = $terakhir?->harga_satuan;
        }

        return view('barang-masuk.create', compact('supplier', 'produk', 'hargaTerakhir'));
    }

    public function store(StoreStockInRequest $request)
    {
        $stockIn = DB::transaction(function () use ($request) {
            $stockIn = StockIn::create([
                // nomor_bm dibuat di dalam transaction yang sama dengan penyimpanan data,
                // supaya nomor dan datanya konsisten kalau ada kegagalan di tengah proses.
                'nomor_bm' => StockIn::nomorBmBerikutnya($request->tanggal_masuk),
                'supplier_id' => $request->supplier_id,
                'user_id' => auth()->id(),
                'tanggal_masuk' => $request->tanggal_masuk,
                'keterangan' => $request->keterangan,
                'status_konfirmasi' => 'menunggu',
            ]);

            foreach ($request->items as $item) {
                StockInItem::create([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $item['product_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                ]);
                // Stok SENGAJA belum ditambah di sini -- baru bertambah setelah Owner konfirmasi
            }

            return $stockIn;
        });

        $stockIn->load('supplier');
        ActivityLog::catat(
            'Barang Masuk',
            'Ajukan',
            "Mengajukan barang masuk {$stockIn->nomor_bm} dari {$stockIn->supplier->nama_supplier}, " . count($request->items) . " jenis produk, menunggu konfirmasi Owner",
            $stockIn->id
        );

        return redirect()->route('barang-masuk.index')->with('success', "Barang masuk {$stockIn->nomor_bm} berhasil diajukan, menunggu konfirmasi Owner.");
    }

    public function edit(StockIn $barangMasuk)
    {
        $barangMasuk->load('items');
        $supplier = Supplier::orderBy('nama_supplier')->get();
        $produk = Product::orderBy('nama_produk')->get();

        $hargaTerakhir = [];
        foreach ($produk as $p) {
            $terakhir = StockInItem::where('product_id', $p->id)
                ->whereHas('stockIn', fn ($q) => $q->where('status_konfirmasi', 'dikonfirmasi'))
                ->latest('created_at')
                ->first();
            $hargaTerakhir[$p->id] = $terakhir?->harga_satuan;
        }

        return view('barang-masuk.edit', compact('barangMasuk', 'supplier', 'produk', 'hargaTerakhir'));
    }

    public function update(StoreStockInRequest $request, StockIn $barangMasuk)
    {
        DB::transaction(function () use ($request, $barangMasuk) {
            $barangMasuk->update([
                // nomor_bm SENGAJA tidak diubah -- ini pengajuan yang sama, hanya diperbaiki lalu diajukan ulang
                'supplier_id' => $request->supplier_id,
                'tanggal_masuk' => $request->tanggal_masuk,
                'keterangan' => $request->keterangan,
                'status_konfirmasi' => 'menunggu',
                'confirmed_by' => null,
                'tanggal_konfirmasi' => null,
                'catatan_konfirmasi' => null,
            ]);

            $barangMasuk->items()->delete();

            foreach ($request->items as $item) {
                StockInItem::create([
                    'stock_in_id' => $barangMasuk->id,
                    'product_id' => $item['product_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                ]);
            }
        });

        $barangMasuk->load('supplier');
        ActivityLog::catat('Barang Masuk', 'Ajukan Ulang', "Mengajukan ulang barang masuk {$barangMasuk->nomor_bm} dari {$barangMasuk->supplier->nama_supplier} setelah ditolak", $barangMasuk->id);

        return redirect()->route('barang-masuk.index')->with('success', "Barang masuk {$barangMasuk->nomor_bm} berhasil diajukan ulang, menunggu konfirmasi Owner.");
    }

    public function show(StockIn $barangMasuk)
    {
        $barangMasuk->load(['supplier', 'user', 'confirmedBy', 'items.product']);

        if (auth()->user()->role === 'owner' && $barangMasuk->status_konfirmasi === 'menunggu') {
            foreach ($barangMasuk->items as $item) {
                $hargaSebelumnya = StockInItem::where('product_id', $item->product_id)
                    ->whereHas('stockIn', fn ($q) => $q->where('status_konfirmasi', 'dikonfirmasi'))
                    ->latest('created_at')
                    ->first();

                $item->harga_sebelumnya = $hargaSebelumnya?->harga_satuan;
                $item->harga_naik = $hargaSebelumnya && $item->harga_satuan > $hargaSebelumnya->harga_satuan;
                $item->harga_turun = $hargaSebelumnya && $item->harga_satuan < $hargaSebelumnya->harga_satuan;
            }
        }

        return view('barang-masuk.show', compact('barangMasuk'));
    }

    public function konfirmasi(Request $request, StockIn $barangMasuk)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak. Hanya Owner yang dapat mengonfirmasi barang masuk.');
        }

        if ($barangMasuk->status_konfirmasi !== 'menunggu') {
            abort(403, 'Barang masuk ini sudah pernah diproses sebelumnya.');
        }

        $request->validate([
            'aksi' => ['required', 'in:konfirmasi,tolak'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $barangMasuk->load('supplier');

        if ($request->aksi === 'tolak') {
            $barangMasuk->update([
                'status_konfirmasi' => 'ditolak',
                'confirmed_by' => auth()->id(),
                'tanggal_konfirmasi' => now(),
                'catatan_konfirmasi' => $request->catatan,
            ]);

            ActivityLog::catat('Barang Masuk', 'Tolak', "Menolak barang masuk {$barangMasuk->nomor_bm} dari {$barangMasuk->supplier->nama_supplier}: {$request->catatan}", $barangMasuk->id);

            return back()->with('success', "Barang masuk {$barangMasuk->nomor_bm} ditolak.");
        }

        DB::transaction(function () use ($barangMasuk) {
            $barangMasuk->update([
                'status_konfirmasi' => 'dikonfirmasi',
                'confirmed_by' => auth()->id(),
                'tanggal_konfirmasi' => now(),
            ]);

            foreach ($barangMasuk->items as $item) {
                Product::where('id', $item->product_id)->increment('stok', $item->jumlah);
            }
        });

        ActivityLog::catat('Barang Masuk', 'Konfirmasi', "Mengonfirmasi barang masuk {$barangMasuk->nomor_bm} dari {$barangMasuk->supplier->nama_supplier}, stok diperbarui", $barangMasuk->id);

        return back()->with('success', "Barang masuk {$barangMasuk->nomor_bm} dikonfirmasi, stok telah diperbarui.");
    }
}