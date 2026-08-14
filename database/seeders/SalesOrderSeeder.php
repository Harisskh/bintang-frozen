<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class SalesOrderSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('username', 'owner')->first();
        $sales = User::where('username', 'sales1')->first();
        $gudang = User::where('username', 'gudang1')->first();

        if (!$owner || !$sales || !$gudang) return;

        // --- SO 1: status "menunggu" (baru dibuat, belum diambil staf) ---
        $this->buatSo(
            customer: 'Sinar Jaya Frozen',
            assignedTo: $sales,
            dibuatOleh: $owner,
            tanggalSo: now()->subDays(2),
            tanggalKirim: now()->addDay(),
            items: [['produk' => 'Sosis Ayam ABCD', 'jumlah' => 3, 'harga' => 90000]],
            statusSo: 'menunggu'
        );

        // --- SO 2: status "diproses" (sudah diambil staf, belum bayar) ---
        $this->buatSo(
            customer: 'Toko Makmur Jaya',
            assignedTo: $gudang,
            dibuatOleh: $owner,
            tanggalSo: now()->subDays(2),
            tanggalKirim: now(),
            items: [
                ['produk' => 'Bakso Ikan Premium', 'jumlah' => 2, 'harga' => 95000],
                ['produk' => 'Crab Stick', 'jumlah' => 2, 'harga' => 45000],
            ],
            statusSo: 'diproses'
        );

        // --- SO 3: status "selesai", lunas tunai ---
        $so3 = $this->buatSo(
            customer: 'Berkah Frozen Food',
            assignedTo: $sales,
            dibuatOleh: $owner,
            tanggalSo: now()->subDays(3),
            tanggalKirim: now()->subDays(2),
            items: [['produk' => 'Nugget XYZ', 'jumlah' => 2, 'harga' => 120000]],
            statusSo: 'selesai'
        );

        if ($so3 && !$so3->payments()->exists()) {
            Payment::create([
                'so_id' => $so3->id,
                'user_id' => $sales->id,
                'jumlah_bayar' => $so3->total_harga,
                'metode_pembayaran' => 'tunai',
                'status_konfirmasi' => 'dikonfirmasi',
                'confirmed_by' => $owner->id,
                'tanggal_konfirmasi' => now()->subDays(2),
            ]);
            $so3->update(['metode_pembayaran' => 'tunai', 'status_bayar' => 'lunas']);
        }

        // --- SO 4: status "selesai", bayar sebagian -> masuk piutang ---
        $so4 = $this->buatSo(
            customer: 'Toko Bu Sari',
            assignedTo: $gudang,
            dibuatOleh: $owner,
            tanggalSo: now()->subDays(4),
            tanggalKirim: now()->subDays(3),
            items: [
                ['produk' => 'Dimsum Udang', 'jumlah' => 1, 'harga' => 110000],
                ['produk' => 'Kentang Goreng Beku', 'jumlah' => 3, 'harga' => 35000],
            ],
            statusSo: 'selesai'
        );

        if ($so4 && !$so4->payments()->exists()) {
            $bayar = 150000;
            $sisa = $so4->total_harga - $bayar;

            Payment::create([
                'so_id' => $so4->id,
                'user_id' => $gudang->id,
                'jumlah_bayar' => $bayar,
                'metode_pembayaran' => 'transfer',
                'status_konfirmasi' => 'dikonfirmasi',
                'confirmed_by' => $owner->id,
                'tanggal_konfirmasi' => now()->subDays(3),
            ]);
            $so4->update(['metode_pembayaran' => 'transfer', 'status_bayar' => 'sebagian']);

            Receivable::firstOrCreate(['so_id' => $so4->id], [
                'customer_id' => $so4->customer_id,
                'saldo_awal' => $so4->total_harga,
                'saldo_sisa' => $sisa,
                'status_piutang' => 'sebagian',
            ]);
        }
    }

    private function buatSo(string $customer, User $assignedTo, User $dibuatOleh, $tanggalSo, $tanggalKirim, array $items, string $statusSo): ?SalesOrder
    {
        $customerModel = Customer::where('nama_toko', $customer)->first();
        if (!$customerModel) return null;

        // Cegah dobel kalau seeder dijalankan ulang
        $sudahAda = SalesOrder::where('customer_id', $customerModel->id)
            ->whereDate('tanggal_so', $tanggalSo)
            ->first();
        if ($sudahAda) return $sudahAda;

        $totalHarga = collect($items)->sum(fn ($i) => $i['jumlah'] * $i['harga']);

        $salesOrder = SalesOrder::create([
            'nomor_so' => SalesOrder::generateNomorSo(),
            'customer_id' => $customerModel->id,
            'user_id' => $dibuatOleh->id,
            'assigned_to' => $assignedTo->id,
            'tanggal_so' => $tanggalSo,
            'tanggal_pengiriman' => $tanggalKirim,
            'status_so' => $statusSo,
            'total_harga' => $totalHarga,
        ]);

        foreach ($items as $item) {
            $produk = Product::where('nama_produk', $item['produk'])->first();
            if (!$produk) continue;

            SoItem::create([
                'so_id' => $salesOrder->id,
                'product_id' => $produk->id,
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $item['harga'],
                'subtotal' => $item['jumlah'] * $item['harga'],
            ]);

            $produk->decrement('stok', $item['jumlah']);
        }

        return $salesOrder;
    }
}