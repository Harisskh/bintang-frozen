<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CustomerPriceSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['customer' => 'Toko Bu Sari', 'produk' => 'Bakso Ikan Premium', 'harga_khusus' => 90000],
            ['customer' => 'Azka Frozen', 'produk' => 'Nugget XYZ', 'harga_khusus' => 115000],
            ['customer' => 'Sinar Jaya Frozen', 'produk' => 'Sosis Ayam ABCD', 'harga_khusus' => 85000],
        ];

        foreach ($daftar as $d) {
            $customer = Customer::where('nama_toko', $d['customer'])->first();
            $produk = Product::where('nama_produk', $d['produk'])->first();

            if ($customer && $produk) {
                CustomerPrice::firstOrCreate([
                    'customer_id' => $customer->id,
                    'product_id' => $produk->id,
                ], [
                    'harga_khusus' => $d['harga_khusus'],
                ]);
            }
        }
    }
}