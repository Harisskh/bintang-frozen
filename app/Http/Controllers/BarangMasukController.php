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
    /** Daftar barang masuk dengan filter; Owner juga melihat pengajuan yang menunggu konfirmasi. */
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

        // tanpa filter is_active: dropdown ini untuk mencari riwayat barang masuk lama
        $daftarSupplier = Supplier::orderBy('nama_supplier')->get();

        $pendingStockIns = auth()->user()->role === 'owner'
            ? StockIn::with(['supplier', 'user'])->withCount('items')->where('status_konfirmasi', 'menunggu')->latest('tanggal_masuk')->get()
            : collect();

        return view('barang-masuk.index', compact('stockIns', 'pendingStockIns', 'daftarSupplier'));
    }

    /** Form pengajuan barang masuk baru. */
    public function create()
    {
        $supplier = Supplier::where('is_active', true)->orderBy('nama_supplier')->get();
        $produk = Product::orderBy('nama_produk')->get();
        $hargaTerakhir = $this->hargaTerakhir($produk);

        return view('barang-masuk.create', compact('supplier', 'produk', 'hargaTerakhir'));
    }

    /** Simpan pengajuan barang masuk (status menunggu); stok SENGAJA baru bertambah setelah Owner konfirmasi. */
    public function store(StoreStockInRequest $request)
    {
        // nomor_bm dibuat di dalam transaction yang sama dengan datanya, supaya tetap konsisten bila gagal di tengah proses
        $stockIn = DB::transaction(function () use ($request) {
            $stockIn = StockIn::create([
                'nomor_bm' => StockIn::nomorBmBerikutnya($request->tanggal_masuk),
                'supplier_id' => $request->supplier_id,
                'user_id' => auth()->id(),
                'tanggal_masuk' => $request->tanggal_masuk,
                'keterangan' => $request->keterangan,
                'status_konfirmasi' => 'menunggu',
            ]);
            $this->simpanItems($stockIn, $request->items);

            return $stockIn;
        });

        $stockIn->load('supplier');
        ActivityLog::catat('Barang Masuk', 'Ajukan', "Mengajukan barang masuk {$stockIn->nomor_bm} dari {$stockIn->supplier->nama_supplier}, " . count($request->items) . " jenis produk, menunggu konfirmasi Owner", $stockIn->id);

        return redirect()->route('barang-masuk.index')->with('success', "Barang masuk {$stockIn->nomor_bm} berhasil diajukan, menunggu konfirmasi Owner.");
    }

    /** Form ubah pengajuan barang masuk untuk diajukan ulang. */
    public function edit(StockIn $barangMasuk)
    {
        $barangMasuk->load('items');

        // supplier nonaktif yang dipakai pengajuan ini tetap ikut tampil, agar form ajukan-ulang tidak rusak
        $supplier = Supplier::where('is_active', true)->orWhere('id', $barangMasuk->supplier_id)->orderBy('nama_supplier')->get();
        $produk = Product::orderBy('nama_produk')->get();
        $hargaTerakhir = $this->hargaTerakhir($produk);

        return view('barang-masuk.edit', compact('barangMasuk', 'supplier', 'produk', 'hargaTerakhir'));
    }

    /** Simpan perbaikan lalu ajukan ulang: nomor_bm SENGAJA tetap, status kembali menunggu. */
    public function update(StoreStockInRequest $request, StockIn $barangMasuk)
    {
        DB::transaction(function () use ($request, $barangMasuk) {
            $barangMasuk->update([
                'supplier_id' => $request->supplier_id,
                'tanggal_masuk' => $request->tanggal_masuk,
                'keterangan' => $request->keterangan,
                'status_konfirmasi' => 'menunggu',
                'confirmed_by' => null,
                'tanggal_konfirmasi' => null,
                'catatan_konfirmasi' => null,
            ]);
            $barangMasuk->items()->delete();
            $this->simpanItems($barangMasuk, $request->items);
        });

        $barangMasuk->load('supplier');
        ActivityLog::catat('Barang Masuk', 'Ajukan Ulang', "Mengajukan ulang barang masuk {$barangMasuk->nomor_bm} dari {$barangMasuk->supplier->nama_supplier} setelah ditolak", $barangMasuk->id);

        return redirect()->route('barang-masuk.index')->with('success', "Barang masuk {$barangMasuk->nomor_bm} berhasil diajukan ulang, menunggu konfirmasi Owner.");
    }

    /** Detail barang masuk; untuk Owner yang sedang menilai pengajuan, tampilkan perbandingan harga dengan pembelian terakhir. */
    public function show(StockIn $barangMasuk)
    {
        $barangMasuk->load(['supplier', 'user', 'confirmedBy', 'items.product']);

        if (auth()->user()->role === 'owner' && $barangMasuk->status_konfirmasi === 'menunggu') {
            foreach ($barangMasuk->items as $item) {
                $sebelumnya = $this->pembelianTerakhir($item->product_id);

                $item->harga_sebelumnya = $sebelumnya?->harga_satuan;
                $item->harga_naik = $sebelumnya && $item->harga_satuan > $sebelumnya->harga_satuan;
                $item->harga_turun = $sebelumnya && $item->harga_satuan < $sebelumnya->harga_satuan;
            }
        }

        return view('barang-masuk.show', compact('barangMasuk'));
    }

    /** Owner mengonfirmasi (stok bertambah) atau menolak pengajuan barang masuk; baris dikunci agar klik ganda tidak menambah stok dua kali. */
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
        $tolak = $request->aksi === 'tolak';

        DB::transaction(function () use ($request, $barangMasuk, $tolak) {
            // kunci baris lalu cek ulang status: dua request serentak tidak boleh sama-sama lolos
            $terkunci = StockIn::lockForUpdate()->findOrFail($barangMasuk->id);
            abort_if($terkunci->status_konfirmasi !== 'menunggu', 403, 'Barang masuk ini sudah pernah diproses sebelumnya.');

            if ($tolak) {
                $terkunci->update([
                    'status_konfirmasi' => 'ditolak',
                    'confirmed_by' => auth()->id(),
                    'tanggal_konfirmasi' => now(),
                    'catatan_konfirmasi' => $request->catatan,
                ]);
                return;
            }

            $terkunci->update([
                'status_konfirmasi' => 'dikonfirmasi',
                'confirmed_by' => auth()->id(),
                'tanggal_konfirmasi' => now(),
            ]);

            foreach ($terkunci->items as $item) {
                Product::where('id', $item->product_id)->increment('stok', $item->jumlah);
            }
        });

        if ($tolak) {
            ActivityLog::catat('Barang Masuk', 'Tolak', "Menolak barang masuk {$barangMasuk->nomor_bm} dari {$barangMasuk->supplier->nama_supplier}: {$request->catatan}", $barangMasuk->id);

            return back()->with('success', "Barang masuk {$barangMasuk->nomor_bm} ditolak.");
        }

        ActivityLog::catat('Barang Masuk', 'Konfirmasi', "Mengonfirmasi barang masuk {$barangMasuk->nomor_bm} dari {$barangMasuk->supplier->nama_supplier}, stok diperbarui", $barangMasuk->id);

        return back()->with('success', "Barang masuk {$barangMasuk->nomor_bm} dikonfirmasi, stok telah diperbarui.");
    }

    /** Simpan baris produk barang masuk. */
    private function simpanItems(StockIn $stockIn, array $items): void
    {
        foreach ($items as $item) {
            StockInItem::create([
                'stock_in_id' => $stockIn->id,
                'product_id' => $item['product_id'],
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $item['harga_satuan'],
            ]);
        }
    }

    /** Pembelian terakhir (yang sudah dikonfirmasi) untuk satu produk; null bila belum pernah. */
    private function pembelianTerakhir(int $productId): ?StockInItem
    {
        return StockInItem::where('product_id', $productId)
            ->whereHas('stockIn', fn ($q) => $q->where('status_konfirmasi', 'dikonfirmasi'))
            ->latest('created_at')
            ->first();
    }

    /** Harga beli terakhir per produk (kunci = id produk), dipakai form untuk membandingkan harga. */
    private function hargaTerakhir($produk): array
    {
        return $produk->mapWithKeys(fn ($p) => [$p->id => $this->pembelianTerakhir($p->id)?->harga_satuan])->all();
    }
}