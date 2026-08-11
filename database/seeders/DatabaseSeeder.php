<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['username' => 'owner'], [
            'name' => 'Mas Erik',
            'password' => bcrypt('Owner123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        User::firstOrCreate(['username' => 'gudang1'], [
            'name' => 'Ardana',
            'password' => bcrypt('Gudang123'),
            'role' => 'staf_gudang',
            'is_active' => true,
        ]);

        User::firstOrCreate(['username' => 'sales1'], [
            'name' => 'Radit',
            'password' => bcrypt('Sales123'),
            'role' => 'sales',
            'is_active' => true,
        ]);

        $this->call([
            ProductSeeder::class,
            CustomerSeeder::class,
            SupplierSeeder::class,
            CustomerPriceSeeder::class,
            StockInSeeder::class,
            StockAdjustmentSeeder::class,
            SalesOrderSeeder::class,
        ]);
    }
}