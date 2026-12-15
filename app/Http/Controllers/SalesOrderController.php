<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSalesOrderRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;

class SalesOrderController extends Controller
{
    /** Daftar SO dengan filter; selain Owner hanya melihat SO yang ditugaskan kepadanya (tanpa yang dibatalkan). */
    public function index(Request $request)
    {
        $query = SalesOrder::with(['customer', 'staf'])->withCount('items');

        if (auth()->user()->role !== 'owner') {
            $query->where('assigned_to', auth()->id())->where('status_so', '!=', 'dibatalkan');
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('status_so')) {
            $query->where('status_so', $request->status_so);
        }
        if ($request->filled('dari')) {
            $query->whereDate('tanggal_pengiriman', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_pengiriman', '<=', $request->sampai);
        }

        $salesOrders = $query->orderByDesc('tanggal_so')->orderByDesc('id')->paginate(10)->withQueryString();

        // tanpa filter is_active: dropdown ini untuk mencari riwayat SO lama, jadi pelanggan nonaktif tetap harus bisa dipilih
        $daftarPelanggan = Customer::orderBy('nama_toko')->get();

        return view('sales-order.index', compact('salesOrders', 'daftarPelanggan'));
    }

    /** Form buat SO baru (butuh izin buat_so). */
    public function create()
    {
        if (! auth()->user()->punyaIzin('buat_so')) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin membuat sales order.');
        }

        // difilter is_active: ini untuk SO BARU, jadi pelanggan nonaktif tidak boleh dipilih
        $customer = Customer::where('is_active', true)->orderBy('nama_toko')->get();
        $produk = Product::orderBy('nama_produk')->get();
        $staf = User::whereIn('role', ['sales', 'staf_gudang'])->where('is_active', true)->orderBy('name')->get();
        $hargaKhusus = DB::table('customer_prices')->get(['customer_id', 'product_id', 'harga_khusus']);

        return view('sales-order.create', compact('customer', 'produk', 'staf', 'hargaKhusus'));
    }

    /** Batalkan SO (khusus Owner, hanya yang masih menunggu dan belum ada pembayaran); stok dikembalikan. */
    public function batalkan(SalesOrder $salesOrder)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak. Hanya Owner yang berwenang membatalkan sales order.');
        }

        DB::transaction(function () use ($salesOrder) {
            // kunci baris SO lalu cek ulang: klik ganda tidak boleh mengembalikan stok dua kali
            $so = SalesOrder::lockForUpdate()->findOrFail($salesOrder->id);

            abort_if($so->status_so !== 'menunggu', 403, 'SO ini sudah diproses, tidak bisa dibatalkan lagi.');
            abort_if($so->payments()->exists(), 403, 'SO ini sudah memiliki riwayat pembayaran, tidak bisa dibatalkan.');

            foreach ($so->items as $item) {
                Product::where('id', $item->product_id)->increment('stok', $item->jumlah);
            }

            $so->update(['status_so' => 'dibatalkan']);
        });

        ActivityLog::catat('Sales Order', 'Batalkan', "Membatalkan SO {$salesOrder->nomor_so}, stok dikembalikan", $salesOrder->id);

        return redirect()->route('sales-order.index')->with('success', "SO {$salesOrder->nomor_so} berhasil dibatalkan, stok telah dikembalikan.");
    }

    /** Simpan SO baru beserta item-nya, lalu kurangi stok produk. */
    public function store(StoreSalesOrderRequest $request)
    {
        $salesOrder = DB::transaction(function () use ($request) {
            $nomorSo = SalesOrder::generateNomorSo();

            // kunci stok produk lalu cek ulang: dua SO serentak tidak boleh sama-sama memakai stok yang sama
            $stokTerkunci = Product::whereIn('id', collect($request->produk)->pluck('product_id'))->orderBy('id')->lockForUpdate()->pluck('stok', 'id');
            foreach ($request->produk as $i => $item) {
                if ($item['jumlah'] > $stokTerkunci[$item['product_id']]) {
                    throw ValidationException::withMessages(["produk.{$i}.jumlah" => "Stok hanya tersisa {$stokTerkunci[$item['product_id']]}."]);
                }
            }

            $totalHarga = collect($request->produk)->sum(fn ($item) => $item['jumlah'] * $item['harga_satuan']);

            $salesOrder = SalesOrder::create([
                'nomor_so' => $nomorSo,
                'customer_id' => $request->customer_id,
                'user_id' => auth()->id(),
                'assigned_to' => $request->assigned_to,
                'tanggal_so' => now(),
                'tanggal_pengiriman' => $request->tanggal_pengiriman,
                'total_harga' => $totalHarga,
                'catatan' => $request->catatan,
            ]);

            foreach ($request->produk as $item) {
                SoItem::create([
                    'so_id' => $salesOrder->id,
                    'product_id' => $item['product_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $item['jumlah'] * $item['harga_satuan'],
                ]);

                Product::where('id', $item['product_id'])->decrement('stok', $item['jumlah']);

                // user mengonfirmasi lewat modal di form bahwa harga hasil negosiasi ini dijadikan harga khusus baru (bukan sekali pakai)
                if (! empty($item['update_harga_khusus'])) {
                    $this->simpanHargaKhususDariSo($request->customer_id, $item['product_id'], $item['harga_satuan'], $nomorSo);
                }
            }

            return $salesOrder;
        });

        $salesOrder->load('customer');
        ActivityLog::catat('Sales Order', 'Buat SO', "Membuat SO {$salesOrder->nomor_so} untuk {$salesOrder->customer->nama_toko}", $salesOrder->id);

        return redirect()->route('sales-order.index')->with('success', 'Sales order berhasil dibuat, stok produk telah diperbarui.');
    }

    /** Detail SO (Owner atau staf yang ditugaskan). */
    public function show(SalesOrder $salesOrder)
    {
        if (auth()->user()->role !== 'owner' && $salesOrder->assigned_to !== auth()->id()) {
            abort(403, 'Akses ditolak.');
        }

        $salesOrder->load(['customer', 'pembuat', 'staf', 'items.product', 'payments.pengaju', 'payments.pembatalOleh']);

        return view('sales-order.show', compact('salesOrder'));
    }

    /** Staf yang ditugaskan mengambil SO (menunggu -> diproses), lalu diarahkan ke cetak faktur. */
    public function ambilSo(SalesOrder $salesOrder)
    {
        if ($salesOrder->assigned_to !== auth()->id()) {
            abort(403, 'Akses ditolak. Anda bukan petugas yang ditugaskan untuk SO ini.');
        }

        // update bersyarat: hanya request pertama yang berhasil, dan SO yang sempat dibatalkan tidak bisa "hidup" lagi
        $berhasil = SalesOrder::where('id', $salesOrder->id)->where('status_so', 'menunggu')->update(['status_so' => 'diproses']);

        if ($berhasil) {
            ActivityLog::catat('Sales Order', 'Ambil SO', "Mengambil SO {$salesOrder->nomor_so}", $salesOrder->id);
        }

        return redirect()->route('sales-order.cetak-faktur', $salesOrder);
    }

    /** Cetak faktur SO ke PDF (staf harus mengambil SO dulu). */
    public function cetakFaktur(SalesOrder $salesOrder)
    {
        $isOwner = auth()->user()->role === 'owner';

        if (! $isOwner && $salesOrder->assigned_to !== auth()->id()) {
            abort(403, 'Akses ditolak.');
        }
        if (! $isOwner && $salesOrder->status_so === 'menunggu') {
            abort(403, 'Ambil SO terlebih dahulu sebelum mencetak faktur.');
        }

        $salesOrder->load(['customer', 'staf', 'pembuat', 'items.product']);

        ActivityLog::catat('Sales Order', 'Cetak Faktur', "Mencetak faktur SO {$salesOrder->nomor_so}", $salesOrder->id);

        return Pdf::loadView('sales-order.faktur', compact('salesOrder'))->stream("Faktur-{$salesOrder->nomor_so}.pdf");
    }

    /** Ajukan pembayaran atas SO (menunggu konfirmasi Owner); bukti transfer disimpan bila ada. */
    public function ajukanPembayaran(StorePaymentRequest $request, SalesOrder $salesOrder)
    {
        if (auth()->user()->role !== 'owner' && auth()->id() !== $salesOrder->assigned_to) {
            abort(403, 'Akses ditolak. Hanya Owner atau petugas yang ditugaskan untuk SO ini yang dapat mengajukan pembayaran.');
        } // Node 4 pengajuan pembayaran piutang

        $tersimpan = DB::transaction(function () use ($request, $salesOrder) {
            // kunci baris SO lalu cek ulang: klik ganda tidak boleh membuat dua pembayaran "menunggu", dan SO batal tidak boleh dibayar
            $so = SalesOrder::lockForUpdate()->findOrFail($salesOrder->id);

            if ($so->status_so === 'dibatalkan' || $so->payments()->where('status_konfirmasi', 'menunggu')->exists()) {
                return false;
            }

            Payment::create([
                'so_id' => $so->id,
                'user_id' => auth()->id(),
                'jumlah_bayar' => $request->jumlah_bayar,
                'metode_pembayaran' => $request->metode_pembayaran,
                'bukti_transfer' => $request->hasFile('bukti_transfer') ? $request->file('bukti_transfer')->store('bukti-transfer', 'public') : null,
                'status_konfirmasi' => 'menunggu',
            ]);

            return true;
        });

        if (! $tersimpan) {
            return back()->with('error', 'Pembayaran tidak dapat diajukan: SO sudah dibatalkan atau masih ada pembayaran yang menunggu konfirmasi Owner.');
        }

        ActivityLog::catat('Sales Order', 'Ajukan Pembayaran', "Mengajukan pembayaran Rp" . number_format($request->jumlah_bayar, 0, ',', '.') . " ({$request->metode_pembayaran}) untuk SO {$salesOrder->nomor_so}", $salesOrder->id);

        return back()->with('success', 'Pembayaran berhasil diajukan, menunggu konfirmasi Owner.');
    }

    /** Simpan/perbarui harga khusus customer dari harga negosiasi saat membuat SO (ikut rollback bila store() gagal). */
    private function simpanHargaKhususDariSo(int $customerId, int $productId, int $hargaBaru, string $nomorSo): void
    {
        $produk = Product::find($productId);
        $customer = Customer::find($customerId);

        $hargaLama = CustomerPrice::where('customer_id', $customerId)->where('product_id', $productId)->first()->harga_khusus
            ?? $produk->harga_default;

        $customerPrice = CustomerPrice::updateOrCreate(
            ['customer_id' => $customerId, 'product_id' => $productId],
            ['harga_khusus' => $hargaBaru]
        );

        ActivityLog::catat('Harga Khusus', 'Update via SO',
            "Memperbarui harga khusus {$produk->nama_produk} untuk {$customer->nama_toko} dari Rp" . number_format($hargaLama, 0, ',', '.')
            . ' menjadi Rp' . number_format($hargaBaru, 0, ',', '.') . " (diterapkan saat membuat SO {$nomorSo})", $customerPrice->id);
    }
}