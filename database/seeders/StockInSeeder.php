<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class StockInSeeder extends Seeder
{
    public function run(): void
    {
        $staf = User::where('username', 'gudang1')->first();
        $owner = User::where('username', 'owner')->first();
        if (!$staf || !$owner) return;

        $daftarPengiriman = [
            [
                'supplier' => 'CV Beku Jaya',
                'tanggal' => now()->subDays(6)->toDateString(),
                'status' => 'dikonfirmasi',
                'items' => [
                    ['produk' => 'Sosis Ayam ABCD', 'jumlah' => 30, 'harga' => 65000],
                    ['produk' => 'Nugget XYZ', 'jumlah' => 25, 'harga' => 95000],
                ],
            ],
            [
                'supplier' => 'UD Sumber Makmur',
                'tanggal' => now()->subDays(5)->toDateString(),
                'status' => 'dikonfirmasi',
                'items' => [
                    ['produk' => 'Bakso Ikan Premium', 'jumlah' => 40, 'harga' => 75000],
                    ['produk' => 'Dimsum Udang', 'jumlah' => 20, 'harga' => 85000],
                ],
            ],
            [
                'supplier' => 'PT Cold Chain Nusantara',
                'tanggal' => now()->subDays(4)->toDateString(),
                'status' => 'dikonfirmasi',
                'items' => [
                    ['produk' => 'Crab Stick', 'jumlah' => 35, 'harga' => 32000],
                    ['produk' => 'Kentang Goreng Beku', 'jumlah' => 50, 'harga' => 25000],
                ],
            ],
            [
                'supplier' => 'CV Beku Jaya',
                'tanggal' => now()->toDateString(),
                'status' => 'menunggu',
                'items' => [
                    ['produk' => 'Sosis Ayam ABCD', 'jumlah' => 20, 'harga' => 72000],
                ],
            ],

            // --- Pengiriman tambahan: nyakup 15 produk baru dari ProductSeeder ---
            [
                'supplier' => 'UD Sumber Makmur',
                'tanggal' => now()->subDays(3)->toDateString(),
                'status' => 'dikonfirmasi',
                'items' => [
                    ['produk' => 'Nugget Ayam 500gr', 'jumlah' => 15, 'harga' => 68000],
                    ['produk' => 'Sosis Ayam Premium 500gr', 'jumlah' => 18, 'harga' => 62000],
                    ['produk' => 'Mini Bakar Ayam Isi 12', 'jumlah' => 10, 'harga' => 97000],
                    ['produk' => 'Fish Roll 500gr', 'jumlah' => 20, 'harga' => 84000],
                    ['produk' => 'Bakso Sapi Spesial', 'jumlah' => 5, 'harga' => 96000],
                ],
            ],
            [
                'supplier' => 'PT Cold Chain Nusantara',
                'tanggal' => now()->subDays(2)->toDateString(),
                'status' => 'dikonfirmasi',
                'items' => [
                    ['produk' => 'Ekor Udang Crispy', 'jumlah' => 12, 'harga' => 108000],
                    ['produk' => 'Stik Kepiting', 'jumlah' => 18, 'harga' => 84000],
                    ['produk' => 'Ekor Salmon', 'jumlah' => 14, 'harga' => 84000],
                    ['produk' => 'Lobster Roll', 'jumlah' => 10, 'harga' => 86000],
                    ['produk' => 'Hati Ikan', 'jumlah' => 22, 'harga' => 65000],
                ],
            ],
            [
                'supplier' => 'CV Beku Jaya',
                'tanggal' => now()->subDays(1)->toDateString(),
                'status' => 'dikonfirmasi',
                'items' => [
                    ['produk' => 'Cocktail Sosis 500gr', 'jumlah' => 16, 'harga' => 128000],
                    ['produk' => 'Paru Goreng', 'jumlah' => 20, 'harga' => 96000],
                    ['produk' => 'Chikuwa 500gr', 'jumlah' => 15, 'harga' => 92000],
                    ['produk' => 'Cumi Bunga', 'jumlah' => 20, 'harga' => 98000],
                    ['produk' => 'Dumpling Mix', 'jumlah' => 20, 'harga' => 108000],
                ],
            ],
        ];

        foreach ($daftarPengiriman as $pengiriman) {
            $supplier = Supplier::where('nama_supplier', $pengiriman['supplier'])->first();
            if (!$supplier) continue;

            $sudahAda = StockIn::where('supplier_id', $supplier->id)
                ->whereDate('tanggal_masuk', $pengiriman['tanggal'])
                ->exists();
            if ($sudahAda) continue;

            $stockIn = StockIn::create([
                'nomor_bm' => StockIn::nomorBmBerikutnya($pengiriman['tanggal']),
                'supplier_id' => $supplier->id,
                'user_id' => $staf->id,
                'tanggal_masuk' => $pengiriman['tanggal'],
                'keterangan' => 'Pengiriman rutin mingguan',
                'status_konfirmasi' => $pengiriman['status'],
                'confirmed_by' => $pengiriman['status'] === 'dikonfirmasi' ? $owner->id : null,
                'tanggal_konfirmasi' => $pengiriman['status'] === 'dikonfirmasi' ? now() : null,
            ]);

            foreach ($pengiriman['items'] as $item) {
                $produk = Product::where('nama_produk', $item['produk'])->first();
                if (!$produk) continue;

                StockInItem::create([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $produk->id,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga'],
                ]);

                if ($pengiriman['status'] === 'dikonfirmasi') {
                    $produk->increment('stok', $item['jumlah']);
                }
            }
        }
    }
}