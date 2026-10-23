<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /** Daftar customer dengan pencarian nama toko. */
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('cari')) {
            $query->where('nama_toko', 'like', '%' . $request->cari . '%');
        }

        $customer = $query->orderBy('nama_toko')->paginate(10)->withQueryString();

        return view('customer.index', compact('customer'));
    }

    /** Detail customer beserta harga khususnya. */
    public function show(Customer $customer)
    {
        $hargaKhusus = CustomerPrice::with('product')->where('customer_id', $customer->id)->get();

        return view('customer.show', compact('customer', 'hargaKhusus'));
    }

    /** Form tambah customer. */
    public function create() { return view('customer.create'); }

    /** Simpan customer baru. */
    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        ActivityLog::catat('Customer', 'Tambah', "Menambahkan pelanggan {$customer->nama_toko}", $customer->id);

        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    /** Form ubah customer. */
    public function edit(Customer $customer) { return view('customer.edit', compact('customer')); }

    /** Simpan perubahan customer. */
    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        ActivityLog::catat('Customer', 'Ubah', "Memperbarui data pelanggan {$customer->nama_toko}", $customer->id);

        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    /** Hapus customer; bila sudah punya riwayat SO, hanya dinonaktifkan. */
    public function destroy(Customer $customer)
    {
        if (DB::table('sales_orders')->where('customer_id', $customer->id)->exists()) {
            $customer->update(['is_active' => false]);
            ActivityLog::catat('Customer', 'Nonaktifkan', "Menonaktifkan pelanggan {$customer->nama_toko} (gagal dihapus, ada riwayat transaksi)", $customer->id);

            return back()->with('warning', 'Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi. Data pelanggan telah dinonaktifkan.');
        }

        $customer->delete();
        ActivityLog::catat('Customer', 'Hapus', "Menghapus pelanggan {$customer->nama_toko}", $customer->id);

        return back()->with('success', 'Pelanggan berhasil dihapus.');
    }

    /** Aktifkan atau nonaktifkan customer. */
    public function toggleStatus(Customer $customer)
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        $aktif = $customer->is_active;
        ActivityLog::catat('Customer', $aktif ? 'Aktifkan' : 'Nonaktifkan', ($aktif ? 'Mengaktifkan' : 'Menonaktifkan') . " pelanggan {$customer->nama_toko}", $customer->id);

        return back()->with('success', $aktif ? 'Pelanggan berhasil diaktifkan.' : 'Pelanggan berhasil dinonaktifkan.');
    }
}