<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customer = [
            ['nama_toko' => 'Toko Bu Sari', 'no_hp' => '081264927494', 'alamat' => 'Jl. Bernung'],
            ['nama_toko' => 'Azka Frozen', 'no_hp' => '081298765432', 'alamat' => 'Jl. Kemiling'],
            ['nama_toko' => 'Sinar Jaya Frozen', 'no_hp' => '081345678901', 'alamat' => 'Jl. Soekarno Hatta'],
            ['nama_toko' => 'Toko Makmur Jaya', 'no_hp' => '081356789012', 'alamat' => 'Jl. Ryacudu'],
            ['nama_toko' => 'Berkah Frozen Food', 'no_hp' => '081367890123', 'alamat' => 'Jl. Zainal Abidin'],
        ];

        foreach ($customer as $c) {
            Customer::firstOrCreate(['nama_toko' => $c['nama_toko']], $c);
        }
    }
}