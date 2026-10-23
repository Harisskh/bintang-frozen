<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerPriceRequest;
use App\Http\Requests\UpdateCustomerPriceRequest;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use Illuminate\Http\Request;

class HargaKhususController extends Controller
{
    /** Form tambah harga khusus; customer bisa dipilih lewat ?customer_id=. */
    public function create(Request $request)
    {
        $customer = Customer::orderBy('nama_toko')->get();
        $produk = Product::orderBy('nama_produk')->get();
        $customerIdTerpilih = $request->query('customer_id');
        return view('harga-khusus.create', compact('customer', 'produk', 'customerIdTerpilih'));
    }

    /** Simpan harga khusus baru. */
    public function store(StoreCustomerPriceRequest $request)
    {
        CustomerPrice::create($request->validated());
        return redirect()->route('customer.show', $request->customer_id)->with('success', 'Harga khusus berhasil ditambahkan.');
    }

    /** Form ubah harga khusus. */
    public function edit(CustomerPrice $customerPrice)
    {
        $customer = Customer::orderBy('nama_toko')->get();
        $produk = Product::orderBy('nama_produk')->get();
        return view('harga-khusus.edit', compact('customerPrice', 'customer', 'produk'));
    }

    /** Simpan perubahan harga khusus. */
    public function update(UpdateCustomerPriceRequest $request, CustomerPrice $customerPrice)
    {
        $customerPrice->update($request->validated());
        return redirect()->route('customer.show', $customerPrice->customer_id)->with('success', 'Harga khusus berhasil diperbarui.');
    }

    /** Hapus harga khusus. */
    public function destroy(CustomerPrice $customerPrice)
    {
        $customerPrice->delete();
        return redirect()->route('customer.show', $customerPrice->customer_id)->with('success', 'Harga khusus berhasil dihapus.');
    }
}