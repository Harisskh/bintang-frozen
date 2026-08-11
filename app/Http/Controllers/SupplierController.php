<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('cari')) {
            $query->where('nama_supplier', 'like', '%' . $request->cari . '%');
        }

        $supplier = $query->orderBy('nama_supplier')->paginate(10)->withQueryString();

        return view('supplier.index', compact('supplier'));
    }

    public function show(Supplier $supplier)
    {
        $riwayatPasokan = DB::table('stock_in_items')
            ->join('stock_ins', 'stock_ins.id', '=', 'stock_in_items.stock_in_id')
            ->join('products', 'products.id', '=', 'stock_in_items.product_id')
            ->where('stock_ins.supplier_id', $supplier->id)
            ->where('stock_ins.status_konfirmasi', 'dikonfirmasi')
            ->orderByDesc('stock_ins.tanggal_masuk')
            ->get(['products.id as product_id', 'products.nama_produk', 'products.satuan', 'stock_in_items.harga_satuan', 'stock_ins.tanggal_masuk'])
            ->unique('product_id')
            ->values();

        return view('supplier.show', compact('supplier', 'riwayatPasokan'));
    }

    public function create()
    {
        return view('supplier.create');
    }

    public function store(StoreSupplierRequest $request)
    {
        $supplier = Supplier::create($request->validated());

        ActivityLog::catat('Supplier', 'Tambah', "Menambahkan supplier {$supplier->nama_supplier}", $supplier->id);

        return redirect()->route('supplier.index')->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        return view('supplier.edit', compact('supplier'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier)
    {
        $supplier->update($request->validated());

        ActivityLog::catat('Supplier', 'Ubah', "Memperbarui data supplier {$supplier->nama_supplier}", $supplier->id);

        return redirect()->route('supplier.index')->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        $punyaRiwayat = DB::table('stock_ins')->where('supplier_id', $supplier->id)->exists();

        if ($punyaRiwayat) {
            return back()->with('error', 'Supplier tidak dapat dihapus karena memiliki riwayat penerimaan barang.');
        }

        $nama = $supplier->nama_supplier;
        $id = $supplier->id;
        $supplier->delete();

        ActivityLog::catat('Supplier', 'Hapus', "Menghapus supplier {$nama}", $id);

        return back()->with('success', 'Supplier berhasil dihapus.');
    }
}