<?php

namespace Tests\Feature\BlackBox;

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EquivalencePartitioningTest extends TestCase
{
	use RefreshDatabase;

	#[DataProvider('equivalencePartitioningCases')]
	public function test_equivalence_partitioning_cases(string $feature, int $value, bool $valid): void
	{
		match ($feature) {
			'product_price' => $this->testProductPrice($value, $valid),
			'stock_in' => $this->testStockInQuantity($value, $valid),
			'stock_adjustment' => $this->testStockAdjustmentQuantity($value, $valid),
			'customer_price' => $this->testCustomerPrice($value, $valid),
			'sales_order' => $this->testSalesOrderQuantity($value, $valid),
			'payment' => $this->testPaymentAmount($value, $valid),
		};
	}

	public static function equivalencePartitioningCases(): array
	{
		return [
			'EP-01' => ['product_price', 0, false],
			'EP-02' => ['product_price', 500000, true],
			'EP-03' => ['product_price', 1800000, true],
			'EP-04' => ['product_price', 4000000, true],
			'EP-05' => ['product_price', 9000000, true],
			'EP-06' => ['product_price', 10000000, false],
			'EP-07' => ['stock_in', 0, false],
			'EP-08' => ['stock_in', 100, true],
			'EP-09' => ['stock_in', 300, true],
			'EP-10' => ['stock_in', 600, true],
			'EP-11' => ['stock_in', 900, true],
			'EP-12' => ['stock_in', 1000, false],
			'EP-13' => ['stock_adjustment', 0, false],
			'EP-14' => ['stock_adjustment', 10, true],
			'EP-15' => ['stock_adjustment', 20, true],
			'EP-16' => ['stock_adjustment', 30, true],
			'EP-17' => ['stock_adjustment', 45, true],
			'EP-18' => ['stock_adjustment', 51, false],
			'EP-19' => ['customer_price', 0, false],
			'EP-20' => ['customer_price', 10000, true],
			'EP-21' => ['customer_price', 30000, true],
			'EP-22' => ['customer_price', 60000, true],
			'EP-23' => ['customer_price', 90000, true],
			'EP-24' => ['customer_price', 100000, false],
			'EP-25' => ['sales_order', 0, false],
			'EP-26' => ['sales_order', 3, true],
			'EP-27' => ['sales_order', 8, true],
			'EP-28' => ['sales_order', 12, true],
			'EP-29' => ['sales_order', 18, true],
			'EP-30' => ['sales_order', 21, false],
			'EP-31' => ['payment', 0, false],
			'EP-32' => ['payment', 100000, true],
			'EP-33' => ['payment', 200000, true],
			'EP-34' => ['payment', 300000, true],
			'EP-35' => ['payment', 500000, true],
			'EP-36' => ['payment', 500001, false],
		];
	}

	private function testProductPrice(int $value, bool $valid): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$name = 'Produk EP ' . uniqid();

		$response = $this->actingAs($owner)->post('/produk', [
			'nama_produk' => $name,
			'kategori' => 'Frozen Food',
			'satuan' => 'dus',
			'isi_per_satuan' => 1,
			'harga_default' => $value,
		]);

		if ($valid) {
			$response->assertSessionDoesntHaveErrors();
			$this->assertDatabaseHas('products', ['nama_produk' => $name, 'harga_default' => $value]);
			return;
		}

		// Pesan kustom ada di StoreProductRequest::messages().
		$pesan = $value < 1 ? 'Harga minimal Rp1.' : 'Harga maksimal Rp9.999.999.';
		$response->assertInvalid(['harga_default' => $pesan]);
		$this->assertDatabaseMissing('products', ['nama_produk' => $name]);
	}

	private function testStockInQuantity(int $value, bool $valid): void
	{
		$staff = User::factory()->create(['role' => 'staf_gudang']);
		$supplier = $this->buatSupplier();
		$product = $this->buatProduk();

		$response = $this->actingAs($staff)->post('/barang-masuk', [
			'supplier_id' => $supplier->id,
			'tanggal_masuk' => now()->toDateString(),
			'items' => [[
				'product_id' => $product->id,
				'jumlah' => $value,
				'harga_satuan' => 40000,
			]],
		]);

		if ($valid) {
			$response->assertSessionDoesntHaveErrors();
			$this->assertDatabaseHas('stock_ins', [
				'supplier_id' => $supplier->id,
				'status_konfirmasi' => 'menunggu',
			]);
			$this->assertDatabaseHas('stock_in_items', [
				'product_id' => $product->id,
				'jumlah' => $value,
			]);
			$this->assertSame(0, $product->fresh()->stok);
			return;
		}

		// Pesan kustom dibuat lewat closure di StoreStockInRequest.
		$pesan = $value < 1 ? 'Qty minimal 1.' : 'Qty maksimal 999.';
		$response->assertInvalid(['items.0.jumlah' => $pesan]);
		$this->assertDatabaseMissing('stock_in_items', ['product_id' => $product->id]);
	}

	private function testStockAdjustmentQuantity(int $value, bool $valid): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$product = $this->buatProduk(stok: 50);

		$response = $this->actingAs($owner)->post('/penyesuaian-stok', [
			'product_id' => $product->id,
			'jenis_penyesuaian' => 'pengurangan',
			'tanggal_penyesuaian' => now()->toDateString(),
			'kategori_alasan' => 'rusak',
			'jumlah' => $value,
		]);

		if ($valid) {
			$response->assertSessionDoesntHaveErrors();
			$this->assertDatabaseHas('stock_adjustments', [
				'product_id' => $product->id,
				'jumlah' => $value,
			]);
			$this->assertSame(50 - $value, $product->fresh()->stok);
			return;
		}

		// Pesan kustom dibuat lewat closure di StoreStockAdjustmentRequest.
		$pesan = $value < 1 ? 'Jumlah harus lebih dari 0.' : 'Jumlah penyesuaian melebihi stok tersedia (50).';
		$response->assertInvalid(['jumlah' => $pesan]);
		$this->assertDatabaseMissing('stock_adjustments', ['product_id' => $product->id]);
		$this->assertSame(50, $product->fresh()->stok);
	}

	private function testCustomerPrice(int $value, bool $valid): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$customer = $this->buatCustomer();
		$product = $this->buatProduk(harga: 99999);

		$response = $this->actingAs($owner)->post('/harga-khusus', [
			'customer_id' => $customer->id,
			'product_id' => $product->id,
			'harga_khusus' => $value,
		]);

		if ($valid) {
			$response->assertSessionDoesntHaveErrors();
			$this->assertDatabaseHas('customer_prices', [
				'customer_id' => $customer->id,
				'product_id' => $product->id,
				'harga_khusus' => $value,
			]);
			return;
		}

		// Pesan "minimal" ada di StoreCustomerPriceRequest::messages(); pesan "melebihi harga
		// jual" ada di withValidator() pada file yang sama. .
		$pesan = $value < 1 ? 'Harga khusus minimal Rp1.' : 'Harga khusus tidak boleh melebihi harga jual produk (Rp99.999).';
		$response->assertInvalid(['harga_khusus' => $pesan]);
		$this->assertDatabaseMissing('customer_prices', [
			'customer_id' => $customer->id,
			'product_id' => $product->id,
		]);
	}

	private function testSalesOrderQuantity(int $value, bool $valid): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$sales = User::factory()->create(['role' => 'sales']);
		$customer = $this->buatCustomer();
		$product = $this->buatProduk(stok: 20);

		$response = $this->actingAs($owner)->post('/sales-order', [
			'customer_id' => $customer->id,
			'assigned_to' => $sales->id,
			'tanggal_pengiriman' => now()->addDay()->toDateString(),
			'produk' => [[
				'product_id' => $product->id,
				'jumlah' => $value,
				'harga_satuan' => 50000,
			]],
		]);

		if ($valid) {
			$response->assertSessionDoesntHaveErrors();
			$this->assertDatabaseHas('so_items', [
				'product_id' => $product->id,
				'jumlah' => $value,
			]);
			$this->assertSame(20 - $value, $product->fresh()->stok);
			return;
		}

		// Pesan "minimal" dibuat lewat closure di StoreSalesOrderRequest; pesan "stok tersisa"
		// ada di withValidator() pada file yang sama. .
		$pesan = $value < 1 ? 'Jumlah minimal 1.' : 'Stok hanya tersisa 20.';
		$response->assertInvalid(['produk.0.jumlah' => $pesan]);
		$this->assertDatabaseMissing('sales_orders', ['customer_id' => $customer->id]);
		$this->assertSame(20, $product->fresh()->stok);
	}

	private function testPaymentAmount(int $value, bool $valid): void
	{
		$sales = User::factory()->create(['role' => 'sales']);
		$salesOrder = SalesOrder::create([
			'nomor_so' => 'SO-EP-' . uniqid(),
			'customer_id' => $this->buatCustomer()->id,
			'user_id' => $sales->id,
			'assigned_to' => $sales->id,
			'tanggal_so' => now()->toDateString(),
			'tanggal_pengiriman' => now()->addDays(3)->toDateString(),
			'status_so' => 'diproses',
			'status_bayar' => 'belum_lunas',
			'total_harga' => 500000,
		]);

		$response = $this->actingAs($sales)->post(
			route('sales-order.ajukan-pembayaran', $salesOrder),
			['jumlah_bayar' => $value, 'metode_pembayaran' => 'tunai']
		);

		if ($valid) {
			$response->assertSessionDoesntHaveErrors();
			$this->assertDatabaseHas('payments', [
				'so_id' => $salesOrder->id,
				'jumlah_bayar' => $value,
				'status_konfirmasi' => 'menunggu',
			]);
			return;
		}

		if ($value > 500000) {
			// Pesan kustom ada di StorePaymentRequest::messages().
			$response->assertInvalid(['jumlah_bayar' => 'Nominal tidak boleh melebihi sisa piutang (Rp500.000).']);
		} else {
			// StorePaymentRequest belum punya pesan kustom untuk aturan "min", jadi di sini
			// cuma dipastikan field-nya gagal validasi, bukan teks pesannya (lihat catatan
			// pada Tabel 4.1 soal EP-31).
			$response->assertSessionHasErrors('jumlah_bayar');
		}

		$this->assertDatabaseMissing('payments', ['so_id' => $salesOrder->id]);
	}

	private function buatProduk(int $stok = 0, int $harga = 50000): Product
	{
		return Product::create([
			'nama_produk' => 'Produk Uji ' . uniqid(),
			'kategori' => 'Frozen Food',
			'satuan' => 'dus',
			'isi_per_satuan' => 1,
			'harga_default' => $harga,
			'stok' => $stok,
		]);
	}

	private function buatSupplier(): Supplier
	{
		return Supplier::create([
			'nama_supplier' => 'Supplier Uji ' . uniqid(),
			'no_hp' => '081200000000',
			'alamat' => 'Alamat uji coba',
		]);
	}

	private function buatCustomer(): Customer
	{
		return Customer::create([
			'nama_toko' => 'Toko Uji ' . uniqid(),
			'no_hp' => '081200000000',
			'alamat' => 'Alamat uji coba',
		]);
	}
}