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
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('cari')) {
            $query->where('nama_toko', 'like', '%' . $request->cari . '%');
        }

        $customer = $query->orderBy('nama_toko')->paginate(10)->withQueryString();

        return view('customer.index', compact('customer'));
    }

    public function show(Customer $customer)
    {
        $hargaKhusus = CustomerPrice::with('product')
            ->where('customer_id', $customer->id)
            ->get();

        return view('customer.show', compact('customer', 'hargaKhusus'));
    }

    public function create()
    {
        return view('customer.create');
    }

    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        ActivityLog::catat('Customer', 'Tambah', "Menambahkan pelanggan {$customer->nama_toko}", $customer->id);

        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return view('customer.edit', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        ActivityLog::catat('Customer', 'Ubah', "Memperbarui data pelanggan {$customer->nama_toko}", $customer->id);

        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $punyaRiwayat = DB::table('sales_orders')->where('customer_id', $customer->id)->exists();

        if ($punyaRiwayat) {
            return back()->with('error', 'Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi.');
        }

        $nama = $customer->nama_toko;
        $id = $customer->id;
        $customer->delete();

        ActivityLog::catat('Customer', 'Hapus', "Menghapus pelanggan {$nama}", $id);

        return back()->with('success', 'Pelanggan berhasil dihapus.');
    }
}