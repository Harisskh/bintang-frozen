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
    public function create(Request $request)
    {
        $customer = Customer::orderBy('nama_toko')->get();
        $produk = Product::orderBy('nama_produk')->get();
        $customerIdTerpilih = $request->query('customer_id');

        return view('harga-khusus.create', compact('customer', 'produk', 'customerIdTerpilih'));
    }

    public function store(StoreCustomerPriceRequest $request)
    {
        CustomerPrice::create($request->validated());

        return redirect()->route('customer.show', $request->customer_id)->with('success', 'Harga khusus berhasil ditambahkan.');
    }

    public function edit(CustomerPrice $customerPrice)
    {
        $customer = Customer::orderBy('nama_toko')->get();
        $produk = Product::orderBy('nama_produk')->get();

        return view('harga-khusus.edit', compact('customerPrice', 'customer', 'produk'));
    }

    public function update(UpdateCustomerPriceRequest $request, CustomerPrice $customerPrice)
    {
        $customerPrice->update($request->validated());

        return redirect()->route('customer.show', $customerPrice->customer_id)->with('success', 'Harga khusus berhasil diperbarui.');
    }

    public function destroy(CustomerPrice $customerPrice)
    {
        $customerId = $customerPrice->customer_id;
        $customerPrice->delete();

        return redirect()->route('customer.show', $customerId)->with('success', 'Harga khusus berhasil dihapus.');
    }
}