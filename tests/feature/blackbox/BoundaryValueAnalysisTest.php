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

class BoundaryValueAnalysisTest extends TestCase
{
	use RefreshDatabase;

	#[DataProvider('boundaryValueAnalysisCases')]
	public function test_boundary_value_analysis_cases(string $feature, int $value, bool $valid): void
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

	public static function boundaryValueAnalysisCases(): array
	{
		return [
			'BVA-01' => ['product_price', 0, false],
			'BVA-02' => ['product_price', 1, true],
			'BVA-03' => ['product_price', 2, true],
			'BVA-04' => ['product_price', 9999998, true],
			'BVA-05' => ['product_price', 9999999, true],
			'BVA-06' => ['product_price', 10000000, false],
			'BVA-07' => ['stock_in', 0, false],
			'BVA-08' => ['stock_in', 1, true],
			'BVA-09' => ['stock_in', 2, true],
			'BVA-10' => ['stock_in', 998, true],
			'BVA-11' => ['stock_in', 999, true],
			'BVA-12' => ['stock_in', 1000, false],
			'BVA-13' => ['stock_adjustment', 0, false],
			'BVA-14' => ['stock_adjustment', 1, true],
			'BVA-15' => ['stock_adjustment', 2, true],
			'BVA-16' => ['stock_adjustment', 49, true],
			'BVA-17' => ['stock_adjustment', 50, true],
			'BVA-18' => ['stock_adjustment', 51, false],
			'BVA-19' => ['customer_price', 0, false],
			'BVA-20' => ['customer_price', 1, true],
			'BVA-21' => ['customer_price', 2, true],
			'BVA-22' => ['customer_price', 99998, true],
			'BVA-23' => ['customer_price', 99999, true],
			'BVA-24' => ['customer_price', 100000, false],
			'BVA-25' => ['sales_order', 0, false],
			'BVA-26' => ['sales_order', 1, true],
			'BVA-27' => ['sales_order', 2, true],
			'BVA-28' => ['sales_order', 19, true],
			'BVA-29' => ['sales_order', 20, true],
			'BVA-30' => ['sales_order', 21, false],
			'BVA-31' => ['payment', 0, false],
			'BVA-32' => ['payment', 1, true],
			'BVA-33' => ['payment', 2, true],
			'BVA-34' => ['payment', 499999, true],
			'BVA-35' => ['payment', 500000, true],
			'BVA-36' => ['payment', 500001, false],
		];
	}

	private function testProductPrice(int $value, bool $valid): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$name = 'Produk BVA ' . uniqid();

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

		$response->assertSessionHasErrors('harga_default');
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

		$response->assertSessionHasErrors('items.0.jumlah');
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

		$response->assertSessionHasErrors('jumlah');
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

		$response->assertSessionHasErrors('harga_khusus');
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

		$response->assertSessionHasErrors('produk.0.jumlah');
		$this->assertDatabaseMissing('sales_orders', ['customer_id' => $customer->id]);
		$this->assertSame(20, $product->fresh()->stok);
	}

	private function testPaymentAmount(int $value, bool $valid): void
	{
		$sales = User::factory()->create(['role' => 'sales']);
		$salesOrder = SalesOrder::create([
			'nomor_so' => 'SO-BVA-' . uniqid(),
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

		$response->assertSessionHasErrors('jumlah_bayar');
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