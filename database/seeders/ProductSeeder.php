<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $produk = [
            // 6 produk awal (dipakai juga di seeder lain, JANGAN diganti namanya)
            ['nama_produk' => 'Sosis Ayam ABCD', 'kategori' => 'Olahan Ayam', 'satuan' => 'dus', 'isi_per_satuan' => 10, 'harga_default' => 90000],
            ['nama_produk' => 'Nugget XYZ', 'kategori' => 'Olahan Daging', 'satuan' => 'dus', 'isi_per_satuan' => 12, 'harga_default' => 120000],
            ['nama_produk' => 'Bakso Ikan Premium', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 95000],
            ['nama_produk' => 'Dimsum Udang', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 110000],
            ['nama_produk' => 'Crab Stick', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 15, 'harga_default' => 45000],
            ['nama_produk' => 'Kentang Goreng Beku', 'kategori' => 'Olahan Kentang', 'satuan' => 'dus', 'isi_per_satuan' => 1, 'harga_default' => 35000],

            // 15 produk tambahan
            ['nama_produk' => 'Nugget Ayam 500gr', 'kategori' => 'Olahan Ayam', 'satuan' => 'dus', 'isi_per_satuan' => 10, 'harga_default' => 85000],
            ['nama_produk' => 'Sosis Ayam Premium 500gr', 'kategori' => 'Olahan Ayam', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 78000],
            ['nama_produk' => 'Mini Bakar Ayam Isi 12', 'kategori' => 'Olahan Ayam', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 122000],
            ['nama_produk' => 'Cocktail Sosis 500gr', 'kategori' => 'Olahan Daging', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 160000],
            ['nama_produk' => 'Fish Roll 500gr', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 105000],
            ['nama_produk' => 'Ekor Udang Crispy', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 22, 'harga_default' => 135000],
            ['nama_produk' => 'Stik Kepiting', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 105000],
            ['nama_produk' => 'Ekor Salmon', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 105000],
            ['nama_produk' => 'Bakso Sapi Spesial', 'kategori' => 'Olahan Daging', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 120000],
            ['nama_produk' => 'Lobster Roll', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 107500],
            ['nama_produk' => 'Hati Ikan', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 81000],
            ['nama_produk' => 'Paru Goreng', 'kategori' => 'Olahan Daging', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 120000],
            ['nama_produk' => 'Chikuwa 500gr', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 16, 'harga_default' => 115000],
            ['nama_produk' => 'Cumi Bunga', 'kategori' => 'Seafood', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 122500],
            ['nama_produk' => 'Dumpling Mix', 'kategori' => 'Olahan Daging', 'satuan' => 'dus', 'isi_per_satuan' => 20, 'harga_default' => 135000],
        ];

        foreach ($produk as $p) {
            Product::firstOrCreate(
                ['nama_produk' => $p['nama_produk']],
                array_merge($p, ['stok' => 0])
            );
        }
    }
}