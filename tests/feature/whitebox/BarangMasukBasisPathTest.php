<?php

namespace Tests\Feature\WhiteBox;

use App\Http\Controllers\BarangMasukController;
use App\Http\Requests\StoreStockInRequest;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BarangMasukBasisPathTest extends TestCase
{
	use RefreshDatabase;

	// =====================================================================
	// SUBFUNGSI PENCATATAN BARANG MASUK (V(G)=2) : WB-14 s.d. WB-15
	// BarangMasukController::store()
	// =====================================================================

	// WB-14 | 1-2-3-2-4-5 | Pengajuan dengan item (dua item agar loop berputar) -> status menunggu, stok belum berubah
	public function test_wb14_pencatatan_dengan_item_tersimpan_stok_belum_berubah(): void
	{
		$staf = $this->user('staf_gudang');
		$supplier = $this->buatSupplier();
		$produkA = $this->buatProduk(10);
		$produkB = $this->buatProduk(20);

		$response = $this->actingAs($staf)->post(route('barang-masuk.store'), [
			'supplier_id' => $supplier->id,
			'tanggal_masuk' => now()->toDateString(),
			'items' => [
				['product_id' => $produkA->id, 'jumlah' => 5, 'harga_satuan' => 40000],
				['product_id' => $produkB->id, 'jumlah' => 8, 'harga_satuan' => 30000],
			],
		]);

		$stockIn = StockIn::firstOrFail();
		$response->assertSessionHas('success', "Barang masuk {$stockIn->nomor_bm} berhasil diajukan, menunggu konfirmasi Owner.");
		$this->assertSame('menunggu', $stockIn->status_konfirmasi);
		$this->assertEquals($staf->id, $stockIn->user_id);
		$this->assertDatabaseCount('stock_in_items', 2);
		$this->assertDatabaseHas('stock_in_items', ['product_id' => $produkA->id, 'jumlah' => 5]);
		$this->assertDatabaseHas('stock_in_items', ['product_id' => $produkB->id, 'jumlah' => 8]);
		$this->assertSame(10, $produkA->fresh()->stok);
		$this->assertSame(20, $produkB->fresh()->stok);
		$this->assertDatabaseHas('activity_logs', ['modul' => 'Barang Masuk', 'aksi' => 'Ajukan']);
	}

	// WB-15 | 1-2-4-5 | Jalur struktural tanpa item. store() dipanggil LANGSUNG tanpa
	// melewati validasi Form Request (lewat HTTP, request seperti ini ditolak validasi).
	public function test_wb15_pencatatan_tanpa_item_dipanggil_langsung_header_tanpa_detail(): void
	{
		$staf = $this->user('staf_gudang');
		$supplier = $this->buatSupplier();
		$produk = $this->buatProduk(10);
		$this->actingAs($staf);

		$request = StoreStockInRequest::create('/barang-masuk', 'POST', [
			'supplier_id' => $supplier->id,
			'tanggal_masuk' => now()->toDateString(),
			'items' => [],
		]);

		$response = app(BarangMasukController::class)->store($request);

		$this->assertInstanceOf(RedirectResponse::class, $response);
		$this->assertDatabaseCount('stock_ins', 1);
		$this->assertDatabaseHas('stock_ins', ['status_konfirmasi' => 'menunggu']);
		$this->assertDatabaseCount('stock_in_items', 0);
		$this->assertSame(10, $produk->fresh()->stok);
		$this->assertDatabaseHas('activity_logs', ['modul' => 'Barang Masuk', 'aksi' => 'Ajukan']);
	}

	// Tambahan (pasangan WB-15): lewat route normal, item kosong ditolak validasi, store() tidak jalan.
	public function test_tambahan_pencatatan_tanpa_item_ditolak_validasi(): void
	{
		$staf = $this->user('staf_gudang');

		$this->actingAs($staf)->post(route('barang-masuk.store'), [
			'supplier_id' => $this->buatSupplier()->id,
			'tanggal_masuk' => now()->toDateString(),
			'items' => [],
		])->assertSessionHasErrors('items');

		$this->assertDatabaseCount('stock_ins', 0);
	}

	// =====================================================================
	// SUBFUNGSI KONFIRMASI BARANG MASUK (V(G)=5) : WB-16 s.d. WB-20
	// BarangMasukController::konfirmasi()
	// =====================================================================

	// WB-16 | 1-7-11 | Bukan owner. Controller dipanggil LANGSUNG karena route sudah
	// dijaga middleware role:owner (Node 1 hanya pemeriksaan defensif).
	public function test_wb16_bukan_owner_ditolak_controller_dipanggil_langsung(): void
	{
		$staf = $this->user('staf_gudang');
		$produk = $this->buatProduk(10);
		$bm = $this->buatBarangMasuk($staf, 'menunggu', [[$produk, 5]]);
		$this->actingAs($staf);

		$e = $this->tangkap(fn () => app(BarangMasukController::class)
			->konfirmasi(Request::create('/', 'PATCH', ['aksi' => 'konfirmasi']), $bm));

		$this->assertInstanceOf(HttpException::class, $e);
		$this->assertSame(403, $e->getStatusCode());
		$this->assertSame('Akses ditolak. Hanya Owner yang dapat mengonfirmasi barang masuk.', $e->getMessage());
		$this->assertSame('menunggu', $bm->fresh()->status_konfirmasi);
		$this->assertSame(10, $produk->fresh()->stok);
	}

	// Tambahan (bukan jalur basis): lewat route normal, non-owner dihentikan middleware.
	public function test_tambahan_route_konfirmasi_barang_masuk_dijaga_middleware_owner(): void
	{
		$staf = $this->user('staf_gudang');
		$bm = $this->buatBarangMasuk($staf, 'menunggu', [[$this->buatProduk(10), 5]]);

		$this->konfirmasiHttp($staf, $bm, 'konfirmasi')->assertForbidden();

		$this->assertSame('menunggu', $bm->fresh()->status_konfirmasi);
	}

	// WB-17 | 1-2-8-11 | Owner, barang masuk sudah diproses -> ditolak, stok tidak bertambah lagi
	public function test_wb17_barang_masuk_sudah_diproses_ditolak(): void
	{
		$staf = $this->user('staf_gudang');
		$produk = $this->buatProduk(10);
		$bm = $this->buatBarangMasuk($staf, 'dikonfirmasi', [[$produk, 5]]);

		$this->konfirmasiHttp($this->user('owner'), $bm, 'konfirmasi')->assertForbidden();

		$this->assertSame('dikonfirmasi', $bm->fresh()->status_konfirmasi);
		$this->assertSame(10, $produk->fresh()->stok);
	}

	// WB-18 | 1-2-3-9-11 | Owner memilih "tolak" -> status ditolak, stok tetap
	public function test_wb18_owner_menolak_barang_masuk(): void
	{
		$staf = $this->user('staf_gudang');
		$owner = $this->user('owner');
		$produk = $this->buatProduk(10);
		$bm = $this->buatBarangMasuk($staf, 'menunggu', [[$produk, 5]]);

		$response = $this->konfirmasiHttp($owner, $bm, 'tolak', ['catatan' => 'Barang tidak sesuai']);

		$response->assertSessionHas('success', "Barang masuk {$bm->nomor_bm} ditolak.");
		$bm->refresh();
		$this->assertSame('ditolak', $bm->status_konfirmasi);
		$this->assertEquals($owner->id, $bm->confirmed_by);
		$this->assertSame(10, $produk->fresh()->stok);
	}

	// WB-19 | 1-2-3-4-5-10-11 | Jalur struktural: konfirmasi tanpa item -> status dikonfirmasi, tanpa perubahan stok.
	// Data dibuat langsung (tanpa item) karena pencatatan normal mewajibkan minimal satu item.
	public function test_wb19_konfirmasi_tanpa_item_tidak_mengubah_stok(): void
	{
		$staf = $this->user('staf_gudang');
		$produk = $this->buatProduk(10);
		$bm = $this->buatBarangMasuk($staf, 'menunggu', []);

		$response = $this->konfirmasiHttp($this->user('owner'), $bm, 'konfirmasi');

		$response->assertSessionHas('success', "Barang masuk {$bm->nomor_bm} dikonfirmasi, stok telah diperbarui.");
		$this->assertSame('dikonfirmasi', $bm->fresh()->status_konfirmasi);
		$this->assertSame(10, $produk->fresh()->stok);
	}

	// WB-20 | 1-2-3-4-5-6-5-10-11 | Konfirmasi dengan dua item -> stok tiap produk bertambah sesuai jumlah
	public function test_wb20_konfirmasi_dengan_item_menambah_stok(): void
	{
		$staf = $this->user('staf_gudang');
		$owner = $this->user('owner');
		$produkA = $this->buatProduk(3);
		$produkB = $this->buatProduk(7);
		$bm = $this->buatBarangMasuk($staf, 'menunggu', [[$produkA, 10], [$produkB, 5]]);

		$response = $this->konfirmasiHttp($owner, $bm, 'konfirmasi');

		$response->assertSessionHas('success', "Barang masuk {$bm->nomor_bm} dikonfirmasi, stok telah diperbarui.");
		$bm->refresh();
		$this->assertSame('dikonfirmasi', $bm->status_konfirmasi);
		$this->assertEquals($owner->id, $bm->confirmed_by);
		$this->assertSame(13, $produkA->fresh()->stok); // 3 + 10
		$this->assertSame(12, $produkB->fresh()->stok); // 7 + 5
	}

	// =====================================================================
	// HELPER
	// =====================================================================

	private function user(string $role): User
	{
		return User::factory()->create(['role' => $role]);
	}

	private function buatSupplier(): Supplier
	{
		return Supplier::create([
			'nama_supplier' => 'Supplier Uji ' . uniqid(),
			'no_hp' => '081200000000',
			'alamat' => 'Alamat uji coba',
		]);
	}

	private function buatProduk(int $stok): Product
	{
		return Product::create([
			'nama_produk' => 'Produk Uji ' . uniqid(),
			'kategori' => 'Frozen Food',
			'satuan' => 'dus',
			'isi_per_satuan' => 1,
			'harga_default' => 50000,
			'stok' => $stok,
		]);
	}

	// $items: daftar pasangan [Product, jumlah]
	private function buatBarangMasuk(User $pencatat, string $status, array $items): StockIn
	{
		$bm = StockIn::create([
			'nomor_bm' => 'BM-WB-' . uniqid(),
			'supplier_id' => $this->buatSupplier()->id,
			'user_id' => $pencatat->id,
			'tanggal_masuk' => now()->toDateString(),
			'status_konfirmasi' => $status,
		]);

		foreach ($items as [$produk, $jumlah]) {
			StockInItem::create([
				'stock_in_id' => $bm->id,
				'product_id' => $produk->id,
				'jumlah' => $jumlah,
				'harga_satuan' => 40000,
			]);
		}

		return $bm;
	}

	private function konfirmasiHttp(User $user, StockIn $bm, string $aksi, array $tambahan = [])
	{
		return $this->actingAs($user)->patch(route('barang-masuk.konfirmasi', $bm), ['aksi' => $aksi] + $tambahan);
	}

	// Menangkap exception ke variabel, supaya pemeriksaan data sesudahnya tetap bisa dijalankan.
	private function tangkap(callable $aksi): ?\Throwable
	{
		try {
			$aksi();
		} catch (\Throwable $e) {
			return $e;
		}

		return null;
	}
}