<?php

use App\Http\Controllers\{
    BarangMasukController, CustomerController, DashboardController, HargaKhususController,
    LaporanPenjualanController, LogAktivitasController, MonitoringStokController, PenggunaController,
    PenyesuaianStokController, PiutangController, ProdukController, ProfileController,
    SalesOrderController, SupplierController
};
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// Semua user yang sudah login
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Khusus Owner: konfirmasi/pembatalan pembayaran, laporan, log, penyesuaian stok, harga khusus, kelola pengguna
Route::middleware(['auth', 'role:owner'])->group(function () {
    Route::patch('/barang-masuk/{barangMasuk}/konfirmasi', [BarangMasukController::class, 'konfirmasi'])->name('barang-masuk.konfirmasi');
    Route::patch('/payments/{payment}/konfirmasi', [PiutangController::class, 'konfirmasiPembayaran'])->name('payments.konfirmasi');
    Route::patch('/payments/{payment}/batalkan', [PiutangController::class, 'batalkanPembayaran'])->name('payments.batalkan');

    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');
    Route::get('/laporan-penjualan', [LaporanPenjualanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan-penjualan/cetak', [LaporanPenjualanController::class, 'cetak'])->name('laporan.cetak');

    Route::get('/penyesuaian-stok', [PenyesuaianStokController::class, 'index'])->name('penyesuaian-stok.index');
    Route::get('/penyesuaian-stok/create', [PenyesuaianStokController::class, 'create'])->name('penyesuaian-stok.create');
    Route::post('/penyesuaian-stok', [PenyesuaianStokController::class, 'store'])->name('penyesuaian-stok.store');

    Route::get('/harga-khusus/create', [HargaKhususController::class, 'create'])->name('harga-khusus.create');
    Route::post('/harga-khusus', [HargaKhususController::class, 'store'])->name('harga-khusus.store');
    Route::get('/harga-khusus/{customerPrice}/edit', [HargaKhususController::class, 'edit'])->name('harga-khusus.edit');
    Route::put('/harga-khusus/{customerPrice}', [HargaKhususController::class, 'update'])->name('harga-khusus.update');
    Route::delete('/harga-khusus/{customerPrice}', [HargaKhususController::class, 'destroy'])->name('harga-khusus.destroy');

    Route::resource('pengguna', PenggunaController::class)->except(['show']);
    Route::patch('/pengguna/{pengguna}/toggle-status', [PenggunaController::class, 'toggleStatus'])->name('pengguna.toggle-status');
});

// Kelola master data (butuh izin kelola_data); harus di atas rute lihat di bawah supaya /create tidak tertangkap /{id}
Route::middleware(['auth', 'izin:kelola_data'])->group(function () {
    Route::get('/supplier/create', [SupplierController::class, 'create'])->name('supplier.create');
    Route::post('/supplier', [SupplierController::class, 'store'])->name('supplier.store');
    Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])->name('supplier.edit');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('supplier.update');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('supplier.destroy');
    Route::patch('/supplier/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('supplier.toggle-status');

    Route::get('/customer/create', [CustomerController::class, 'create'])->name('customer.create');
    Route::post('/customer', [CustomerController::class, 'store'])->name('customer.store');
    Route::get('/customer/{customer}/edit', [CustomerController::class, 'edit'])->name('customer.edit');
    Route::put('/customer/{customer}', [CustomerController::class, 'update'])->name('customer.update');
    Route::delete('/customer/{customer}', [CustomerController::class, 'destroy'])->name('customer.destroy');
    Route::patch('/customer/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customer.toggle-status');

    Route::get('/produk/create', [ProdukController::class, 'create'])->name('produk.create');
    Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
    Route::get('/produk/{produk}/edit', [ProdukController::class, 'edit'])->name('produk.edit');
    Route::put('/produk/{produk}', [ProdukController::class, 'update'])->name('produk.update');
    Route::delete('/produk/{produk}', [ProdukController::class, 'destroy'])->name('produk.destroy');
});

// Catat dan ajukan ulang barang masuk hanya oleh staf gudang; harus di atas /barang-masuk/{id} di bawah
Route::middleware(['auth', 'role:staf_gudang'])->group(function () {
    Route::get('/barang-masuk/create', [BarangMasukController::class, 'create'])->name('barang-masuk.create');
    Route::post('/barang-masuk', [BarangMasukController::class, 'store'])->name('barang-masuk.store');
    Route::get('/barang-masuk/{barangMasuk}/edit', [BarangMasukController::class, 'edit'])->name('barang-masuk.edit');
    Route::put('/barang-masuk/{barangMasuk}', [BarangMasukController::class, 'update'])->name('barang-masuk.update');
});

// Ketiga role boleh masuk, tapi BUKAN berarti semuanya boleh membuat SO: itu dicek lebih spesifik
// lewat punyaIzin('buat_so') di Controller & Form Request. Middleware ini hanya menahan yang belum login.
Route::middleware(['auth', 'role:owner,staf_gudang,sales'])->group(function () {
    Route::get('/sales-order', [SalesOrderController::class, 'index'])->name('sales-order.index');
    Route::get('/sales-order/create', [SalesOrderController::class, 'create'])->name('sales-order.create');
    Route::post('/sales-order', [SalesOrderController::class, 'store'])->name('sales-order.store');
    Route::get('/sales-order/{salesOrder}', [SalesOrderController::class, 'show'])->name('sales-order.show');
    Route::patch('/sales-order/{salesOrder}/batalkan', [SalesOrderController::class, 'batalkan'])->name('sales-order.batalkan');
    Route::patch('/sales-order/{salesOrder}/ambil-so', [SalesOrderController::class, 'ambilSo'])->name('sales-order.ambil-so');
    Route::get('/sales-order/{salesOrder}/cetak-faktur', [SalesOrderController::class, 'cetakFaktur'])->name('sales-order.cetak-faktur');
    Route::post('/sales-order/{salesOrder}/ajukan-pembayaran', [SalesOrderController::class, 'ajukanPembayaran'])->name('sales-order.ajukan-pembayaran');

    Route::get('/piutang', [PiutangController::class, 'index'])->name('piutang.index');
    Route::get('/payments/{payment}/cetak-kwitansi', [PiutangController::class, 'cetakKwitansi'])->name('payments.cetak-kwitansi');

    Route::get('/monitoring-stok', [MonitoringStokController::class, 'index'])->name('monitoring-stok.index');
    Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk.index');
    Route::get('/barang-masuk/{barangMasuk}', [BarangMasukController::class, 'show'])->name('barang-masuk.show');

    Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');
    Route::get('/supplier/{supplier}', [SupplierController::class, 'show'])->name('supplier.show');
    Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
    Route::get('/customer/{customer}', [CustomerController::class, 'show'])->name('customer.show');
    Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
});

require __DIR__.'/auth.php';
