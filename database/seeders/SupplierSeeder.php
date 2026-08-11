<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $supplier = [
            ['nama_supplier' => 'CV Beku Jaya', 'no_hp' => '081211112222', 'alamat' => 'Jl. Industri No. 5'],
            ['nama_supplier' => 'UD Sumber Makmur', 'no_hp' => '081222223333', 'alamat' => 'Jl. Raya Natar'],
            ['nama_supplier' => 'PT Cold Chain Nusantara', 'no_hp' => '081233334444', 'alamat' => 'Jl. Soekarno Hatta No. 10'],
        ];

        foreach ($supplier as $s) {
            Supplier::firstOrCreate(['nama_supplier' => $s['nama_supplier']], $s);
        }
    }
}