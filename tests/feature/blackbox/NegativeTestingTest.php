<?php

namespace tests\feature\blackbox;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NegativeTestingTest extends TestCase
{
	use RefreshDatabase;

	#[DataProvider('negativeTestingCases')]
	public function test_negative_testing_cases(string $testCase): void
	{
		match ($testCase) {
			'NT-01' => $this->testUsernameWithSpaces(),
			'NT-02' => $this->testUsernameTooShort(),
			'NT-03' => $this->testEmptyPassword(),
			'NT-04' => $this->testShortPassword(),
			'NT-05' => $this->testMissingUserRole(),
			'NT-06' => $this->testDeleteUserWithActivityHistory(),
			'NT-07' => $this->testProductWithoutName(),
			'NT-08' => $this->testDuplicateProductName(),
			'NT-09' => $this->testProductPriceAsText(),
			'NT-10' => $this->testMissingProductPrice(),
			'NT-11' => $this->testProductWithoutUnit(),
			'NT-12' => $this->testDeleteProductWithSalesHistory(),
			'NT-13' => $this->testCustomerWithoutName(),
			'NT-14' => $this->testCustomerWithoutPhone(),
			'NT-15' => $this->testCustomerPhoneWithLetters(),
			'NT-16' => $this->testDeleteCustomerWithSalesHistory(),
			'NT-17' => $this->testSupplierWithoutName(),
			'NT-18' => $this->testSupplierWithoutPhone(),
			'NT-19' => $this->testSupplierPhoneWithLetters(),
			'NT-20' => $this->testDeleteSupplierWithStockInHistory(),
			'NT-21' => $this->testStockInQuantityAsText(),
			'NT-22' => $this->testStockInQuantityAsDecimal(),
			'NT-23' => $this->testStockAdjustmentQuantityAsDecimal(),
			'NT-24' => $this->testStockAdjustmentQuantityAsText(),
			'NT-25' => $this->testStockAdjustmentWithoutReason(),
			'NT-26' => $this->testCustomerPriceWithoutCustomer(),
			'NT-27' => $this->testCustomerPriceAsText(),
			'NT-28' => $this->testNegativeCustomerPrice(),
			'NT-29' => $this->testSalesOrderWithUnknownCustomer(),
			'NT-30' => $this->testSalesOrderWithoutProducts(),
			'NT-31' => $this->testSalesOrderQuantityAsText(),
		};
	}

	public static function negativeTestingCases(): array
	{
		return array_combine(
			array_map(fn (int $number) => sprintf('NT-%02d', $number), range(1, 31)),
			array_map(fn (int $number) => [sprintf('NT-%02d', $number)], range(1, 31)),
		);
	}

	private function testUsernameWithSpaces(): void
	{
		$response = $this->postUser(['username' => 'ardana gudang']);

		$response->assertSessionHasErrors('username');
		$response->assertSessionHasErrors(['username' => 'Username tidak boleh mengandung spasi.']);
		$this->assertDatabaseMissing('users', ['username' => 'ardana gudang']);
	}

	private function testUsernameTooShort(): void
	{
		$response = $this->postUser(['username' => 'ad']);

		$response->assertSessionHasErrors(['username' => 'Username minimal 3 karakter.']);
		$this->assertDatabaseMissing('users', ['username' => 'ad']);
	}

	private function testEmptyPassword(): void
	{
		$response = $this->postUser(['password' => '']);

		$response->assertSessionHasErrors(['password' => 'Password wajib diisi.']);
	}

	private function testShortPassword(): void
	{
		$response = $this->postUser(['password' => 'sales']);

		$response->assertSessionHasErrors(['password' => 'Password minimal 8 karakter.']);
	}

	private function testMissingUserRole(): void
	{
		$response = $this->postUser(['role' => null]);

		$response->assertSessionHasErrors(['role' => 'Role wajib dipilih.']);
	}

	private function testDeleteUserWithActivityHistory(): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$user = User::factory()->create(['role' => 'sales']);
		ActivityLog::create([
			'user_id' => $user->id,
			'modul' => 'Pengujian',
			'aksi' => 'Riwayat',
			'detail' => 'Riwayat aktivitas untuk negative testing.',
		]);

		$response = $this->actingAs($owner)->delete(route('pengguna.destroy', $user));

		$response->assertSessionHas('warning', 'Akun tidak dapat dihapus karena memiliki riwayat aktivitas. Akun telah dinonaktifkan.');
		$this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
	}

	private function testProductWithoutName(): void
	{
		$response = $this->postProduct(['nama_produk' => '']);

		$response->assertSessionHasErrors(['nama_produk' => 'Nama produk wajib diisi.']);
		$this->assertDatabaseMissing('products', ['nama_produk' => '']);
	}

	private function testDuplicateProductName(): void
	{
		$product = $this->buatProduk();
		$response = $this->postProduct(['nama_produk' => $product->nama_produk]);

		$response->assertSessionHasErrors(['nama_produk' => 'Nama produk sudah terdaftar.']);
		$this->assertSame(1, Product::where('nama_produk', $product->nama_produk)->count());
	}

	private function testProductPriceAsText(): void
	{
		$response = $this->postProduct(['harga_default' => 'seratus ribu']);

		$response->assertSessionHasErrors(['harga_default' => 'Harga harus berupa angka.']);
	}

	private function testMissingProductPrice(): void
	{
		$response = $this->postProduct(['harga_default' => '']);

		$response->assertSessionHasErrors(['harga_default' => 'Harga wajib diisi.']);
	}

	private function testProductWithoutUnit(): void
	{
		$response = $this->postProduct(['satuan' => '']);

		$response->assertSessionHasErrors(['satuan' => 'Satuan wajib dipilih.']);
	}

	private function testDeleteProductWithSalesHistory(): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$product = $this->buatProduk();
		$customer = $this->buatCustomer();
		$salesOrder = $this->buatSalesOrder($owner, $customer);
		SoItem::create([
			'so_id' => $salesOrder->id,
			'product_id' => $product->id,
			'jumlah' => 1,
			'harga_satuan' => $product->harga_default,
			'subtotal' => $product->harga_default,
		]);

		$response = $this->actingAs($owner)->delete(route('produk.destroy', $product));

		$response->assertSessionHas('error', 'Produk tidak dapat dihapus karena memiliki riwayat transaksi.');
		$this->assertDatabaseHas('products', ['id' => $product->id]);
	}

	private function testCustomerWithoutName(): void
	{
		$response = $this->postCustomer(['nama_toko' => '']);

		$response->assertSessionHasErrors(['nama_toko' => 'Nama pelanggan wajib diisi.']);
	}

	private function testCustomerWithoutPhone(): void
	{
		$response = $this->postCustomer(['no_hp' => '']);

		$response->assertSessionHasErrors(['no_hp' => 'Nomor HP wajib diisi.']);
	}

	private function testCustomerPhoneWithLetters(): void
	{
		$response = $this->postCustomer(['no_hp' => '0812qwer']);

		$response->assertSessionHasErrors(['no_hp' => 'Nomor HP hanya boleh berisi angka.']);
	}

	private function testDeleteCustomerWithSalesHistory(): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$customer = $this->buatCustomer();
		$this->buatSalesOrder($owner, $customer);

		$response = $this->actingAs($owner)->delete(route('customer.destroy', $customer));

		$response->assertSessionHas('warning', 'Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi. Data pelanggan telah dinonaktifkan.');
		$this->assertDatabaseHas('customers', ['id' => $customer->id, 'is_active' => false]);
	}

	private function testSupplierWithoutName(): void
	{
		$response = $this->postSupplier(['nama_supplier' => '']);

		$response->assertSessionHasErrors(['nama_supplier' => 'Nama supplier wajib diisi.']);
	}

	private function testSupplierWithoutPhone(): void
	{
		$response = $this->postSupplier(['no_hp' => '']);

		$response->assertSessionHasErrors(['no_hp' => 'Nomor HP wajib diisi.']);
	}

	private function testSupplierPhoneWithLetters(): void
	{
		$response = $this->postSupplier(['no_hp' => '0812qwer']);

		$response->assertSessionHasErrors(['no_hp' => 'Nomor HP hanya boleh berisi angka.']);
	}

	private function testDeleteSupplierWithStockInHistory(): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$supplier = $this->buatSupplier();
		StockIn::create([
			'nomor_bm' => 'BM-NT-' . uniqid(),
			'supplier_id' => $supplier->id,
			'user_id' => $owner->id,
			'tanggal_masuk' => now()->toDateString(),
			'status_konfirmasi' => 'menunggu',
		]);

		$response = $this->actingAs($owner)->delete(route('supplier.destroy', $supplier));

		$response->assertSessionHas('warning', 'Supplier tidak dapat dihapus karena memiliki riwayat penerimaan barang. Data supplier telah dinonaktifkan.');
		$this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'is_active' => false]);
	}

	private function testStockInQuantityAsText(): void
	{
		$response = $this->postStockIn('lima puluh');

		$response->assertSessionHasErrors(['items.0.jumlah' => 'Qty harus berupa angka.']);
	}

	private function testStockInQuantityAsDecimal(): void
	{
		$response = $this->postStockIn('10.5');

		$response->assertSessionHasErrors(['items.0.jumlah' => 'Qty harus berupa bilangan bulat.']);
	}

	private function testStockAdjustmentQuantityAsDecimal(): void
	{
		$response = $this->postStockAdjustment('2.5', 'rusak');

		$response->assertSessionHasErrors(['jumlah' => 'Jumlah harus berupa bilangan bulat.']);
	}

	private function testStockAdjustmentQuantityAsText(): void
	{
		$response = $this->postStockAdjustment('lima puluh', 'rusak');

		$response->assertSessionHasErrors(['jumlah' => 'Jumlah harus berupa angka.']);
	}

	private function testStockAdjustmentWithoutReason(): void
	{
		$response = $this->postStockAdjustment(5, 'lainnya');

		$response->assertSessionHasErrors('alasan_penyesuaian');
	}

	private function testCustomerPriceWithoutCustomer(): void
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$product = $this->buatProduk();

		$response = $this->actingAs($owner)->post('/harga-khusus', [
			'customer_id' => '',
			'product_id' => $product->id,
			'harga_khusus' => 10000,
		]);

		$response->assertSessionHasErrors(['customer_id' => 'Pelanggan wajib dipilih.']);
	}

	private function testCustomerPriceAsText(): void
	{
		$response = $this->postCustomerPrice('seratus ribu');

		$response->assertSessionHasErrors(['harga_khusus' => 'Harga khusus harus berupa angka.']);
	}

	private function testNegativeCustomerPrice(): void
	{
		$response = $this->postCustomerPrice(-10000);

		$response->assertSessionHasErrors(['harga_khusus' => 'Harga khusus minimal Rp1.']);
	}

	private function testSalesOrderWithUnknownCustomer(): void
	{
		[$owner, $sales, $product] = $this->salesOrderActorsAndProduct();
		$response = $this->postSalesOrder($owner, $sales, $product, ['customer_id' => 999999]);

		$response->assertSessionHasErrors(['customer_id' => 'Pelanggan tidak ditemukan.']);
		$this->assertDatabaseMissing('sales_orders', ['customer_id' => 999999]);
	}

	private function testSalesOrderWithoutProducts(): void
	{
		[$owner, $sales, $product] = $this->salesOrderActorsAndProduct();
		$customer = $this->buatCustomer();
		$response = $this->postSalesOrder($owner, $sales, $product, [
			'customer_id' => $customer->id,
			'produk' => [],
		]);

		$response->assertSessionHasErrors(['produk' => 'Tambahkan minimal satu produk.']);
		$this->assertDatabaseMissing('sales_orders', ['customer_id' => $customer->id]);
	}

	private function testSalesOrderQuantityAsText(): void
	{
		[$owner, $sales, $product] = $this->salesOrderActorsAndProduct();
		$customer = $this->buatCustomer();
		$response = $this->postSalesOrder($owner, $sales, $product, [
			'customer_id' => $customer->id,
			'produk' => [[
				'product_id' => $product->id,
				'jumlah' => 'lima ratus',
				'harga_satuan' => 50000,
			]],
		]);

		$response->assertSessionHasErrors('produk.0.jumlah');
		$this->assertDatabaseMissing('sales_orders', ['customer_id' => $customer->id]);
	}

	private function postUser(array $overrides)
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$username = 'ntuser' . uniqid();

		return $this->actingAs($owner)->post('/pengguna', array_merge([
			'name' => 'Pengguna Uji',
			'username' => $username,
			'password' => 'password123',
			'role' => 'sales',
		], $overrides));
	}

	private function postProduct(array $overrides)
	{
		$owner = User::factory()->create(['role' => 'owner']);

		return $this->actingAs($owner)->post('/produk', array_merge([
			'nama_produk' => 'Produk NT ' . uniqid(),
			'kategori' => 'Frozen Food',
			'satuan' => 'dus',
			'isi_per_satuan' => 1,
			'harga_default' => 50000,
		], $overrides));
	}

	private function postCustomer(array $overrides)
	{
		$owner = User::factory()->create(['role' => 'owner']);

		return $this->actingAs($owner)->post('/customer', array_merge([
			'nama_toko' => 'Toko NT ' . uniqid(),
			'no_hp' => '081200000000',
			'alamat' => 'Alamat uji coba',
		], $overrides));
	}

	private function postSupplier(array $overrides)
	{
		$owner = User::factory()->create(['role' => 'owner']);

		return $this->actingAs($owner)->post('/supplier', array_merge([
			'nama_supplier' => 'Supplier NT ' . uniqid(),
			'no_hp' => '081200000000',
			'alamat' => 'Alamat uji coba',
		], $overrides));
	}

	private function postStockIn(string|int|float $quantity)
	{
		$staff = User::factory()->create(['role' => 'staf_gudang']);
		$supplier = $this->buatSupplier();
		$product = $this->buatProduk();

		return $this->actingAs($staff)->post('/barang-masuk', [
			'supplier_id' => $supplier->id,
			'tanggal_masuk' => now()->toDateString(),
			'items' => [[
				'product_id' => $product->id,
				'jumlah' => $quantity,
				'harga_satuan' => 40000,
			]],
		]);
	}

	private function postStockAdjustment(string|int|float $quantity, string $category)
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$product = $this->buatProduk(stok: 50);
		$payload = [
			'product_id' => $product->id,
			'jenis_penyesuaian' => 'pengurangan',
			'tanggal_penyesuaian' => now()->toDateString(),
			'kategori_alasan' => $category,
			'jumlah' => $quantity,
		];

		return $this->actingAs($owner)->post('/penyesuaian-stok', $payload);
	}

	private function postCustomerPrice(string|int $price)
	{
		$owner = User::factory()->create(['role' => 'owner']);
		$customer = $this->buatCustomer();
		$product = $this->buatProduk(harga: 99999);

		return $this->actingAs($owner)->post('/harga-khusus', [
			'customer_id' => $customer->id,
			'product_id' => $product->id,
			'harga_khusus' => $price,
		]);
	}

	private function postSalesOrder(User $owner, User $sales, Product $product, array $overrides)
	{
		$customer = $this->buatCustomer();
		$payload = array_merge([
			'customer_id' => $customer->id,
			'assigned_to' => $sales->id,
			'tanggal_pengiriman' => now()->addDay()->toDateString(),
			'produk' => [[
				'product_id' => $product->id,
				'jumlah' => 1,
				'harga_satuan' => 50000,
			]],
		], $overrides);

		return $this->actingAs($owner)->post('/sales-order', $payload);
	}

	private function salesOrderActorsAndProduct(): array
	{
		return [
			User::factory()->create(['role' => 'owner']),
			User::factory()->create(['role' => 'sales']),
			$this->buatProduk(stok: 20),
		];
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

	private function buatCustomer(): Customer
	{
		return Customer::create([
			'nama_toko' => 'Toko Uji ' . uniqid(),
			'no_hp' => '081200000000',
			'alamat' => 'Alamat uji coba',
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

	private function buatSalesOrder(User $owner, Customer $customer): SalesOrder
	{
		return SalesOrder::create([
			'nomor_so' => 'SO-NT-' . uniqid(),
			'customer_id' => $customer->id,
			'user_id' => $owner->id,
			'assigned_to' => $owner->id,
			'tanggal_so' => now()->toDateString(),
			'tanggal_pengiriman' => now()->addDay()->toDateString(),
			'status_so' => 'diproses',
			'status_bayar' => 'belum_lunas',
			'total_harga' => 50000,
		]);
	}
}
