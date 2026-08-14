<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Database\Seeder;

class StockAdjustmentSeeder extends Seeder
{
    public function run(): void
    {
        $staf = User::where('username', 'gudang1')->first();
        if (!$staf) return;

        $daftar = [
            ['produk' => 'Sosis Ayam ABCD', 'jenis' => 'pengurangan', 'jumlah' => 2, 'kategori' => 'rusak', 'alasan' => null, 'tanggal' => now()->subDays(3)],
            ['produk' => 'Nugget XYZ', 'jenis' => 'penambahan', 'jumlah' => 3, 'kategori' => 'koreksi_selisih', 'alasan' => null, 'tanggal' => now()->subDays(2)],
            ['produk' => 'Dimsum Udang', 'jenis' => 'pengurangan', 'jumlah' => 1, 'kategori' => 'lainnya', 'alasan' => 'Sample dicoba oleh calon pelanggan', 'tanggal' => now()->subDay()],
        ];

        foreach ($daftar as $d) {
            $produk = Product::where('nama_produk', $d['produk'])->first();
            if (!$produk) continue;

            $sudahAda = StockAdjustment::where('product_id', $produk->id)
                ->where('kategori_alasan', $d['kategori'])
                ->whereDate('tanggal_penyesuaian', $d['tanggal'])
                ->exists();
            if ($sudahAda) continue;

            StockAdjustment::create([
                'product_id' => $produk->id,
                'user_id' => $staf->id,
                'jenis_penyesuaian' => $d['jenis'],
                'jumlah' => $d['jumlah'],
                'kategori_alasan' => $d['kategori'],
                'alasan_penyesuaian' => $d['alasan'],
                'tanggal_penyesuaian' => $d['tanggal'],
            ]);

            if ($d['jenis'] === 'pengurangan') {
                $produk->decrement('stok', $d['jumlah']);
            } else {
                $produk->increment('stok', $d['jumlah']);
            }
        }
    }
}