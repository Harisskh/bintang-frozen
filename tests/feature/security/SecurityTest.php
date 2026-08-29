<?php

namespace Tests\Feature\Security;

use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    // SEC-02: Password tersimpan sebagai hash bcrypt
    public function test_password_pengguna_tersimpan_sebagai_hash_bcrypt(): void
    {
        $user = User::factory()->create(['password' => bcrypt('rahasia123')]);

        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertNotEquals('rahasia123', $user->password);
    }

    // SEC-03: Owner mengakses seluruh fitur
    public function test_owner_dapat_mengakses_kelola_pengguna(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $response = $this->actingAs($owner)->get('/pengguna');
        $response->assertOk();
    }

    // SEC-04: Staf gudang mengakses fitur sesuai role
    public function test_staf_gudang_dapat_mengakses_barang_masuk(): void
    {
        $staf = User::factory()->create(['role' => 'staf_gudang']);
        $response = $this->actingAs($staf)->get('/barang-masuk');
        $response->assertOk();
    }

    // SEC-05: Sales dapat mengambil (ambil-so) SO yang ditugaskan ke dirinya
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

    // SEC-06: Staf gudang mengakses fitur khusus owner -> ditolak
    public function test_staf_gudang_ditolak_akses_kelola_pengguna(): void
    {
        $staf = User::factory()->create(['role' => 'staf_gudang']);
        $response = $this->actingAs($staf)->get('/pengguna');
        $response->assertForbidden(); // HTTP 403
    }

    // SEC-07: Sales mengakses fitur khusus owner/staf gudang -> ditolak
    public function test_sales_ditolak_akses_catat_barang_masuk(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);
        $response = $this->actingAs($sales)->get('/barang-masuk/create');
        $response->assertForbidden();
    }

    // SEC-08: Akses setelah logout -> request baru ditolak
    public function test_akses_dashboard_setelah_logout_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'owner']);
        $this->actingAs($user)->post('/logout');

        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    // SEC-09: Staf gudang dengan izin tambahan kelola_data dapat mengakses
    // fitur kelola master data (contoh: form tambah produk)
    public function test_staf_gudang_dengan_izin_kelola_data_dapat_mengakses_form_produk(): void
    {
        $staf = User::factory()->create([
            'role' => 'staf_gudang',
            'hak_akses_tambahan' => ['kelola_data'],
        ]);

        $response = $this->actingAs($staf)->get('/produk/create');
        $response->assertOk();
    }

    // SEC-10: Sales dengan izin tambahan buat_so dapat mengakses form
    // pembuatan sales order
    public function test_sales_dengan_izin_buat_so_dapat_mengakses_form_sales_order(): void
    {
        $sales = User::factory()->create([
            'role' => 'sales',
            'hak_akses_tambahan' => ['buat_so'],
        ]);

        $response = $this->actingAs($sales)->get('/sales-order/create');
        $response->assertOk();
    }
}