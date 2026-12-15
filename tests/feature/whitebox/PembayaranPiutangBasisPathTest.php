<?php

namespace tests\feature\whitebox;

use App\Http\Controllers\PiutangController;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\SalesOrder;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PembayaranPiutangBasisPathTest extends TestCase
{
	use RefreshDatabase;

	private const PESAN_AJUKAN_DITOLAK = 'Akses ditolak. SO belum diambil, sudah lunas, atau Anda bukan petugas yang ditugaskan.';

	// SUBFUNGSI PENGAJUAN PEMBAYARAN (V(G)=6) : WB-01 s.d. WB-06
	// Lewat HTTP: StorePaymentRequest::authorize() + SalesOrderController::ajukanPembayaran()

	// WB-01 | 1-7-9 | SO masih "menunggu" -> ditolak
	public function test_wb01_so_masih_menunggu_ditolak(): void
	{
		$sales = $this->user('sales');
		$so = $this->buatSalesOrder($sales, 100000, 'menunggu');

		$e = $this->tangkapRequest(fn () => $this->ajukan($sales, $so, [
			'jumlah_bayar' => 30000,
			'metode_pembayaran' => 'tunai',
		]));

		$this->assertDitolak403($e, self::PESAN_AJUKAN_DITOLAK);
		$this->assertDatabaseCount('payments', 0);
	}

	// WB-02 | 1-2-7-9 | SO sudah diambil tapi sisa piutang habis -> ditolak
	public function test_wb02_sisa_piutang_habis_ditolak(): void
	{
		$sales = $this->user('sales');
		$so = $this->buatSalesOrder($sales, 100000);
		$this->buatPayment($so, $sales, 100000, 'dikonfirmasi');

		$e = $this->tangkapRequest(fn () => $this->ajukan($sales, $so, [
			'jumlah_bayar' => 1000,
			'metode_pembayaran' => 'tunai',
		]));

		$this->assertDitolak403($e, self::PESAN_AJUKAN_DITOLAK);
		$this->assertDatabaseCount('payments', 1); // hanya data awal, tidak bertambah
	}

	// WB-03 | 1-2-3-5-6-8-9 | Owner, transfer + bukti -> berkas & pengajuan tersimpan
	public function test_wb03_owner_transfer_dengan_bukti_tersimpan(): void
	{
		Storage::fake('public');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($this->user('sales'));

		$response = $this->ajukan($owner, $so, [
			'jumlah_bayar' => 50000,
			'metode_pembayaran' => 'transfer',
			'bukti_transfer' => $this->buktiTransfer(),
		]);

		$response->assertSessionHas('success', 'Pembayaran berhasil diajukan, menunggu konfirmasi Owner.');
		$payment = Payment::firstOrFail();
		$this->assertSame('menunggu', $payment->status_konfirmasi);
		$this->assertSame('transfer', $payment->metode_pembayaran);
		$this->assertNotNull($payment->bukti_transfer);
		Storage::disk('public')->assertExists($payment->bukti_transfer);
	}

	// WB-04 | 1-2-3-5-8-9 | Owner, tunai tanpa berkas -> bukti_transfer null
	public function test_wb04_owner_tunai_tanpa_berkas_tersimpan(): void
	{
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($this->user('sales'));

		$response = $this->ajukan($owner, $so, ['jumlah_bayar' => 50000, 'metode_pembayaran' => 'tunai']);

		$response->assertSessionHas('success', 'Pembayaran berhasil diajukan, menunggu konfirmasi Owner.');
		$payment = Payment::firstOrFail();
		$this->assertSame('menunggu', $payment->status_konfirmasi);
		$this->assertNull($payment->bukti_transfer);
	}

	// WB-05 | 1-2-3-4-5-8-9 | Bukan owner tapi petugas yang ditugaskan -> tersimpan
	public function test_wb05_petugas_yang_ditugaskan_tersimpan(): void
	{
		$sales = $this->user('sales');
		$so = $this->buatSalesOrder($sales);

		$response = $this->ajukan($sales, $so, ['jumlah_bayar' => 30000, 'metode_pembayaran' => 'tunai']);

		$response->assertSessionHas('success', 'Pembayaran berhasil diajukan, menunggu konfirmasi Owner.');
		$this->assertDatabaseHas('payments', [
			'so_id' => $so->id,
			'user_id' => $sales->id,
			'status_konfirmasi' => 'menunggu',
		]);
	}

	// WB-06 | 1-2-3-4-7-9 | Bukan owner dan bukan petugas yang ditugaskan -> ditolak
	public function test_wb06_bukan_owner_dan_bukan_petugas_ditolak(): void
	{
		$petugas = $this->user('sales');
		$lain = $this->user('sales');
		$so = $this->buatSalesOrder($petugas);

		$e = $this->tangkapRequest(fn () => $this->ajukan($lain, $so, [
			'jumlah_bayar' => 30000,
			'metode_pembayaran' => 'tunai',
		]));

		$this->assertDitolak403($e, self::PESAN_AJUKAN_DITOLAK);
		$this->assertDatabaseCount('payments', 0);
	}

	// SUBFUNGSI KONFIRMASI PEMBAYARAN (V(G)=7) : WB-07 s.d. WB-13
	// PiutangController::konfirmasiPembayaran() + PembayaranService::konfirmasi()

	// WB-07 | 1-7-14 | Bukan owner. Controller dipanggil LANGSUNG karena route sudah
	// dijaga middleware role:owner (Node 1 hanya pemeriksaan defensif).
	public function test_wb07_bukan_owner_ditolak_controller_dipanggil_langsung(): void
	{
		$sales = $this->user('sales');
		$payment = $this->buatPayment($this->buatSalesOrder($sales), $sales, 40000);
		$this->actingAs($sales);

		$e = $this->tangkap(fn () => app(PiutangController::class)
			->konfirmasiPembayaran(Request::create('/', 'PATCH', ['aksi' => 'konfirmasi']), $payment));

		$this->assertDitolak403($e, 'Akses ditolak. Hanya Owner yang dapat mengonfirmasi pembayaran.');
		$this->assertSame('menunggu', $payment->fresh()->status_konfirmasi);
	}

	// WB-08 | 1-2-8-14 | Owner, pembayaran sudah diproses -> ditolak
	public function test_wb08_pembayaran_sudah_diproses_ditolak(): void
	{
		$sales = $this->user('sales');
		$so = $this->buatSalesOrder($sales);
		$payment = $this->buatPayment($so, $sales, 40000, 'ditolak');
		$owner = $this->user('owner');

		$e = $this->tangkapRequest(fn () => $this->konfirmasiHttp($owner, $payment, 'konfirmasi'));

		$this->assertDitolak403($e, 'Pembayaran ini sudah pernah diproses sebelumnya.');
		$this->assertSame('ditolak', $payment->fresh()->status_konfirmasi);
		$this->assertSame(0, Receivable::count());
	}

	// WB-09 | 1-2-3-9-14 | Owner memilih "tolak"
	public function test_wb09_owner_menolak_pembayaran(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales);
		$payment = $this->buatPayment($so, $sales, 40000);

		$response = $this->konfirmasiHttp($owner, $payment, 'tolak', ['catatan' => 'Nominal tidak sesuai']);

		$response->assertSessionHas('success', 'Pembayaran ditolak.');
		$payment->refresh();
		$this->assertSame('ditolak', $payment->status_konfirmasi);
		$this->assertEquals($owner->id, $payment->confirmed_by);
		$this->assertSame('belum_lunas', $so->fresh()->status_bayar);
		$this->assertSame('diproses', $so->fresh()->status_so);
		$this->assertSame(0, Receivable::count());
	}

	// WB-10 | 1-2-3-4-10-14 | Service dipanggil langsung, nominal 0 -> exception, data tidak berubah
	public function test_wb10_service_menolak_nominal_nol(): void
	{
		$sales = $this->user('sales');
		$so = $this->buatSalesOrder($sales);
		$payment = $this->buatPayment($so, $sales, 0);

		$e = $this->tangkap(fn () => PembayaranService::konfirmasi($payment, $this->user('owner')->id));

		$this->assertInstanceOf(\Exception::class, $e);
		$this->assertSame('Jumlah bayar harus lebih dari 0.', $e->getMessage());
		$this->assertSame('menunggu', $payment->fresh()->status_konfirmasi);
		$this->assertSame('belum_lunas', $so->fresh()->status_bayar);
		$this->assertSame(0, Receivable::count());
	}

	// WB-11 | 1-2-3-4-5-11-14 | Service dipanggil langsung, nominal > saldo -> exception, data tidak berubah
	public function test_wb11_service_menolak_nominal_melebihi_saldo(): void
	{
		$sales = $this->user('sales');
		$so = $this->buatSalesOrder($sales, 100000);
		$payment = $this->buatPayment($so, $sales, 100001);

		$e = $this->tangkap(fn () => PembayaranService::konfirmasi($payment, $this->user('owner')->id));

		$this->assertInstanceOf(\Exception::class, $e);
		$this->assertSame('Jumlah bayar melebihi saldo piutang.', $e->getMessage());
		$this->assertSame('menunggu', $payment->fresh()->status_konfirmasi);
		$this->assertSame('belum_lunas', $so->fresh()->status_bayar);
		$this->assertSame(0, Receivable::count());
	}

	// WB-12 | 1-2-3-4-5-6-12-14 | Nominal = saldo -> lunas
	public function test_wb12_konfirmasi_nominal_sama_dengan_saldo_melunasi(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales, 100000);
		$payment = $this->buatPayment($so, $sales, 100000);

		$response = $this->konfirmasiHttp($owner, $payment, 'konfirmasi');

		$response->assertSessionHas('success', 'Pembayaran berhasil dikonfirmasi.');
		$payment->refresh();
		$this->assertSame('dikonfirmasi', $payment->status_konfirmasi);
		$this->assertEquals($owner->id, $payment->confirmed_by);
		$this->assertSame('lunas', $so->fresh()->status_bayar);
		$this->assertSame('selesai', $so->fresh()->status_so);
		$this->assertDatabaseHas('receivables', [
			'so_id' => $so->id,
			'saldo_awal' => 100000,
			'saldo_sisa' => 0,
			'status_piutang' => 'lunas',
		]);
	}

	// WB-13 | 1-2-3-4-5-6-13-14 | Nominal < saldo -> sebagian
	public function test_wb13_konfirmasi_nominal_kurang_dari_saldo_sebagian(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales, 100000);
		$payment = $this->buatPayment($so, $sales, 40000);

		$response = $this->konfirmasiHttp($owner, $payment, 'konfirmasi');

		$response->assertSessionHas('success', 'Pembayaran berhasil dikonfirmasi.');
		$this->assertSame('dikonfirmasi', $payment->fresh()->status_konfirmasi);
		$this->assertSame('sebagian', $so->fresh()->status_bayar);
		$this->assertSame('diterima', $so->fresh()->status_so);
		$this->assertDatabaseHas('receivables', [
			'so_id' => $so->id,
			'saldo_awal' => 100000,
			'saldo_sisa' => 60000,
			'status_piutang' => 'sebagian',
		]);
	}

	public function test_owner_membatalkan_pembayaran_lunas_dan_mengembalikan_piutang(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales, 100000);
		$payment = $this->buatPayment($so, $sales, 100000);
		$this->konfirmasiHttp($owner, $payment, 'konfirmasi');
		$confirmedBy = $payment->fresh()->confirmed_by;

		$response = $this->batalkanHttp($owner, $payment, 'Salah konfirmasi pembayaran');

		$response->assertSessionHas('success', 'Pembayaran berhasil dibatalkan dan saldo piutang telah diperbarui.');
		$payment->refresh();
		$this->assertSame('dibatalkan', $payment->status_konfirmasi);
		$this->assertEquals($owner->id, $payment->dibatalkan_oleh);
		$this->assertSame('Salah konfirmasi pembayaran', $payment->alasan_pembatalan);
		$this->assertNotNull($payment->tanggal_dibatalkan);
		$this->assertEquals($confirmedBy, $payment->confirmed_by);
		$this->assertSame('belum_lunas', $so->fresh()->status_bayar);
		$this->assertSame('diterima', $so->fresh()->status_so);
		$this->assertNull($so->fresh()->metode_pembayaran);
		$this->assertDatabaseHas('receivables', [
			'so_id' => $so->id,
			'saldo_sisa' => 100000,
			'status_piutang' => 'belum_lunas',
		]);
		$this->assertDatabaseHas('activity_logs', [
			'aksi' => 'Batalkan Pembayaran',
			'id_referensi' => $payment->id,
		]);
		$this->actingAs($owner)
			->get(route('sales-order.show', $so))
			->assertOk()
			->assertSee('Salah konfirmasi pembayaran');
		$this->get(route('piutang.index'))
			->assertOk()
			->assertSee('Riwayat Pembatalan Pembayaran')
			->assertSee('Salah konfirmasi pembayaran');
		$this->get(route('payments.cetak-kwitansi', $payment))->assertForbidden();
	}

	public function test_pembatalan_satu_pembayaran_mempertahankan_pembayaran_lain(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales, 100000);
		$paymentDibatalkan = $this->buatPayment($so, $sales, 30000);
		$paymentAktif = $this->buatPayment($so, $sales, 20000);
		$this->konfirmasiHttp($owner, $paymentDibatalkan, 'konfirmasi');
		$this->konfirmasiHttp($owner, $paymentAktif, 'konfirmasi');

		$this->batalkanHttp($owner, $paymentDibatalkan, 'Salah input');

		$this->assertSame('dibatalkan', $paymentDibatalkan->fresh()->status_konfirmasi);
		$this->assertSame('dikonfirmasi', $paymentAktif->fresh()->status_konfirmasi);
		$this->assertSame('sebagian', $so->fresh()->status_bayar);
		$this->assertSame('diterima', $so->fresh()->status_so);
		$this->assertDatabaseHas('receivables', [
			'so_id' => $so->id,
			'saldo_sisa' => 80000,
			'status_piutang' => 'sebagian',
		]);
	}

	public function test_pembatalan_ditolak_untuk_non_owner_dan_pembayaran_menunggu(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales);
		$payment = $this->buatPayment($so, $sales, 40000);

		$this->batalkanHttp($sales, $payment, 'Salah konfirmasi')->assertForbidden();
		$this->batalkanHttp($owner, $payment, 'Salah konfirmasi')
			->assertSessionHas('error', 'Hanya pembayaran yang sudah dikonfirmasi yang dapat dibatalkan.');

		$this->assertSame('menunggu', $payment->fresh()->status_konfirmasi);
		$this->assertDatabaseCount('receivables', 0);
	}

	public function test_alasan_pembatalan_wajib_diisi(): void
	{
		$sales = $this->user('sales');
		$owner = $this->user('owner');
		$so = $this->buatSalesOrder($sales);
		$payment = $this->buatPayment($so, $sales, 40000, 'dikonfirmasi');

		$this->actingAs($owner)
			->patch(route('payments.batalkan', $payment), ['payment_id' => $payment->id])
			->assertSessionHasErrors('alasan_pembatalan');

		$this->assertSame('dikonfirmasi', $payment->fresh()->status_konfirmasi);
	}

	// HELPER

	private function user(string $role): User
	{
		return User::factory()->create(['role' => $role]);
	}

	private function buatSalesOrder(User $petugas, int $total = 100000, string $statusSo = 'diproses'): SalesOrder
	{
		return SalesOrder::create([
			'nomor_so' => 'SO-WB-' . uniqid(),
			'customer_id' => Customer::create(['nama_toko' => 'Toko Uji ' . uniqid(), 'no_hp' => '081200000000'])->id,
			'user_id' => $petugas->id,
			'assigned_to' => $petugas->id,
			'tanggal_so' => now()->toDateString(),
			'tanggal_pengiriman' => now()->addDay()->toDateString(),
			'status_so' => $statusSo,
			'status_bayar' => 'belum_lunas',
			'total_harga' => $total,
		]);
	}

	private function buatPayment(SalesOrder $so, User $pengaju, int $jumlah, string $status = 'menunggu'): Payment
	{
		return Payment::create([
			'so_id' => $so->id,
			'user_id' => $pengaju->id,
			'jumlah_bayar' => $jumlah,
			'metode_pembayaran' => 'tunai',
			'status_konfirmasi' => $status,
		]);
	}

	private function ajukan(User $user, SalesOrder $so, array $data)
	{
		return $this->actingAs($user)->post(route('sales-order.ajukan-pembayaran', $so), $data);
	}

	private function konfirmasiHttp(User $user, Payment $payment, string $aksi, array $tambahan = [])
	{
		return $this->actingAs($user)->patch(route('payments.konfirmasi', $payment), ['aksi' => $aksi] + $tambahan);
	}

	private function batalkanHttp(User $user, Payment $payment, string $alasan)
	{
		return $this->actingAs($user)->patch(route('payments.batalkan', $payment), [
			'payment_id' => $payment->id,
			'alasan_pembatalan' => $alasan,
		]);
	}

	// Gambar PNG 1x1 asli, supaya aturan "image" lolos tanpa butuh ekstensi GD.
	private function buktiTransfer(): UploadedFile
	{
		$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

		return UploadedFile::fake()->createWithContent('bukti.png', $png);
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

	// Sama seperti tangkap(), tapi untuk request HTTP: penanganan exception Laravel dimatikan
	// supaya abort(403, '...') terlempar ke test dan status + pesannya bisa diperiksa.
	private function tangkapRequest(callable $request): ?\Throwable
	{
		$this->withoutExceptionHandling();

		return $this->tangkap($request);
	}

	private function assertDitolak403(?\Throwable $e, string $pesan): void
	{
		$this->assertInstanceOf(HttpException::class, $e);
		$this->assertSame(403, $e->getStatusCode());
		$this->assertSame($pesan, $e->getMessage());
	}
}