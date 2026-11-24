<?php

namespace tests\feature\security;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    // SEC-01: Akses halaman tanpa login
    public function test_akses_dashboard_tanpa_login_diarahkan_ke_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    // SEC-02: Password tersimpan sebagai hash bcrypt dengan salt
    public function test_password_pengguna_disimpan_dengan_hash_bcrypt_tersalt(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $password = 'rahasia123';

        foreach (['hashusera', 'hashuserb'] as $username) {
            $this->actingAs($owner)->post('/pengguna', [
                'name' => 'Pengguna Uji',
                'username' => $username,
                'password' => $password,
                'role' => 'sales',
            ])->assertRedirect(route('pengguna.index'));
        }

        $hashes = User::whereIn('username', ['hashusera', 'hashuserb'])
            ->orderBy('username')
            ->pluck('password');
        
        $this->assertCount(2, $hashes);
        $this->assertNotSame($password, $hashes[0]);
        $this->assertStringStartsWith('$2y$', $hashes[0]);
        $this->assertSame('bcrypt', password_get_info($hashes[0])['algoName']);
        $this->assertTrue(Hash::check($password, $hashes[0]));
        $this->assertTrue(Hash::check($password, $hashes[1]));
        $this->assertNotSame($hashes[0], $hashes[1]);
    }

    // SEC-03: Owner mengakses seluruh fitur
    public function test_owner_dapat_mengakses_fitur_khusus_owner(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner);

        $this->get('/pengguna')->assertOk();
        $this->get('/penyesuaian-stok/create')->assertOk();
        $this->get('/laporan-penjualan')->assertOk();
    }

    // SEC-04: Staf gudang mengakses fitur sesuai role
    public function test_staf_gudang_dapat_mengakses_barang_masuk(): void
    {
        $staf = User::factory()->create(['role' => 'staf_gudang']);
        $response = $this->actingAs($staf)->get('/barang-masuk/create');
        $response->assertOk();
    }

    // SEC-05: Sales dapat mengambil SO yang ditugaskan ke dirinya
    public function test_sales_dapat_mengambil_so_yang_ditugaskan_ke_dirinya(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);

        $customer = Customer::create([
            'nama_toko' => 'Toko Uji Coba',
            'no_hp' => '081234567890',
            'alamat' => 'Alamat uji coba',
        ]);

        $so = SalesOrder::create([
            'nomor_so' => 'SO-TEST-' . uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $sales->id,
            'assigned_to' => $sales->id,
            'tanggal_so' => now()->toDateString(),
            'tanggal_pengiriman' => now()->addDays(3)->toDateString(),
            'status_so' => 'menunggu',
            'status_bayar' => 'belum_lunas',
            'total_harga' => 100000,
        ]);

        $response = $this->actingAs($sales)->patch(route('sales-order.ambil-so', $so));

        $response->assertStatus(302); // redirect setelah aksi berhasil
        $this->assertDatabaseHas('sales_orders', [
            'id' => $so->id,
            'status_so' => 'diproses',
        ]);
    }
// SEC-06: Sales gabisa ambil SO yang ditugaskan ke sales lain
    public function test_sales_tidak_dapat_mengambil_so_yang_ditugaskan_ke_sales_lain(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);
        $salesLain = User::factory()->create(['role' => 'sales']);
        $customer = Customer::create([
            'nama_toko' => 'Toko Uji Penugasan',
            'no_hp' => '081234567891',
            'alamat' => 'Alamat uji coba',
        ]);
        $so = SalesOrder::create([
            'nomor_so' => 'SO-OTHER-' . uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $salesLain->id,
            'assigned_to' => $salesLain->id,
            'tanggal_so' => now()->toDateString(),
            'tanggal_pengiriman' => now()->addDays(3)->toDateString(),
            'status_so' => 'menunggu',
            'status_bayar' => 'belum_lunas',
            'total_harga' => 100000,
        ]);

        $this->actingAs($sales)
            ->patch(route('sales-order.ambil-so', $so))
            ->assertForbidden();

        $this->assertDatabaseHas('sales_orders', [
            'id' => $so->id,
            'status_so' => 'menunggu',
        ]);
    }

    // SEC-07: Staf gudang mengakses fitur khusus owner -> ditolak
    public function test_staf_gudang_ditolak_akses_kelola_pengguna(): void
    {
        $staf = User::factory()->create(['role' => 'staf_gudang']);
        $response = $this->actingAs($staf)->get('/pengguna');
        $response->assertForbidden(); // HTTP 403
    }

    // SEC-08: Sales mengakses fitur khusus owner/staf gudang -> ditolak
    public function test_sales_ditolak_mengakses_fitur_khusus_owner_dan_staf(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);
        $this->actingAs($sales);

        foreach (['/pengguna', '/barang-masuk/create', '/penyesuaian-stok/create'] as $uri) {
            $this->get($uri)->assertForbidden();
        }
    }

    // SEC-09: Akses setelah logout -> request baru ditolak
    public function test_akses_dashboard_setelah_logout_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $this->actingAs($user)->post('/logout');

        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    // SEC-10: Staf gudang dengan izin tambahan kelola_data dapat mengakses
    // fitur kelola master data (contoh: form tambah produk)
    public function test_staf_gudang_dengan_izin_kelola_data_dapat_mengakses_form_produk(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->post('/pengguna', [
            'name' => 'Staf Kelola Data',
            'username' => 'stafkeloladata',
            'password' => 'rahasia123',
            'role' => 'staf_gudang',
            'hak_akses_tambahan' => ['kelola_data'],
        ])->assertRedirect(route('pengguna.index'));

        $staf = User::where('username', 'stafkeloladata')->firstOrFail();
        $this->assertSame(['kelola_data'], $staf->hak_akses_tambahan);

        $response = $this->actingAs($staf)->get('/produk/create');
        $response->assertOk();
    }

    // SEC-11: Sales dengan izin tambahan buat_so dapat mengakses form
    // pembuatan sales order
    public function test_sales_dengan_izin_buat_so_dapat_mengakses_form_sales_order(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->post('/pengguna', [
            'name' => 'Sales Pembuat SO',
            'username' => 'salespembuatso',
            'password' => 'rahasia123',
            'role' => 'sales',
            'hak_akses_tambahan' => ['buat_so'],
        ])->assertRedirect(route('pengguna.index'));

        $sales = User::where('username', 'salespembuatso')->firstOrFail();
        $this->assertSame(['buat_so'], $sales->hak_akses_tambahan);

        $response = $this->actingAs($sales)->get('/sales-order/create');
        $response->assertOk();
    }

    // SEC-12: Fitur pencarian pelanggan aman dari SQL Injection
    public function test_pencarian_pelanggan_aman_dari_sql_injection(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        Customer::create([
            'nama_toko' => 'Toko Aman Terkendali',
            'no_hp' => '081200000000',
        ]);

        $payload = "' OR '1'='1";

        $response = $this->actingAs($owner)->get('/customer?cari=' . urlencode($payload));

        // Tidak boleh error 500 / bocor query database
        $response->assertOk();
        $response->assertViewHas('customer', fn ($customers) => $customers->isEmpty());
        $response->assertDontSee('Toko Aman Terkendali');
        $response->assertDontSee('SQLSTATE');
        $response->assertDontSee('syntax error');
    }
}