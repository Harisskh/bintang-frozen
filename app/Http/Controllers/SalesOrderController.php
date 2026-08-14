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
use Barryvdh\DomPDF\Facade\Pdf;

class SalesOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = SalesOrder::with(['customer', 'staf'])->withCount('items');

        if (auth()->user()->role !== 'owner') {
            $query->where('assigned_to', auth()->id());
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_pengiriman', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_pengiriman', '<=', $request->sampai);
        }

        $salesOrders = $query->orderByDesc('tanggal_so')->orderByDesc('id')->paginate(10)->withQueryString();

        $daftarPelanggan = Customer::orderBy('nama_toko')->get();

        return view('sales-order.index', compact('salesOrders', 'daftarPelanggan'));
    }

    public function create()
    {
        if (!auth()->user()->punyaIzin('buat_so')) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin membuat sales order.');
        }

        $customer = Customer::orderBy('nama_toko')->get();
        $produk = Product::orderBy('nama_produk')->get();
        $staf = User::whereIn('role', ['sales', 'staf_gudang'])->where('is_active', true)->orderBy('name')->get();
        $hargaKhusus = DB::table('customer_prices')->get(['customer_id', 'product_id', 'harga_khusus']);

        return view('sales-order.create', compact('customer', 'produk', 'staf', 'hargaKhusus'));
    }

    public function batalkan(SalesOrder $salesOrder)
    {
        $isOwner = auth()->user()->role === 'owner';
        $isStafDitugaskan = $salesOrder->assigned_to === auth()->id();

        if (!$isOwner && !$isStafDitugaskan) {
            abort(403, 'Akses ditolak.');
        }

        if ($salesOrder->status_so !== 'menunggu') {
            abort(403, 'SO ini sudah diproses, tidak bisa dibatalkan lagi.');
        }

        if ($salesOrder->payments()->exists()) {
            abort(403, 'SO ini sudah memiliki riwayat pembayaran, tidak bisa dibatalkan.');
        }

        DB::transaction(function () use ($salesOrder) {
            foreach ($salesOrder->items as $item) {
                Product::where('id', $item->product_id)->increment('stok', $item->jumlah);
            }

            $salesOrder->update(['status_so' => 'dibatalkan']);
        });

        ActivityLog::catat('Sales Order', 'Batalkan', "Membatalkan SO {$salesOrder->nomor_so}, stok dikembalikan", $salesOrder->id);

        return redirect()->route('sales-order.index')->with('success', "SO {$salesOrder->nomor_so} berhasil dibatalkan, stok telah dikembalikan.");
    }

    public function store(StoreSalesOrderRequest $request)
    {
        $salesOrder = DB::transaction(function () use ($request) {
            $nomorSo = SalesOrder::generateNomorSo();

            $totalHarga = collect($request->produk)
                ->sum(fn ($item) => $item['jumlah'] * $item['harga_satuan']);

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

                // User mengonfirmasi lewat modal di form create bahwa harga yang dinegosiasikan
                // ini mau dijadikan harga khusus baru untuk customer ini juga (bukan cuma one-time).
                if (!empty($item['update_harga_khusus'])) {
                    $this->simpanHargaKhususDariSo($request->customer_id, $item['product_id'], $item['harga_satuan'], $nomorSo);
                }
            }

            return $salesOrder;
        });

        $salesOrder->load('customer');
        ActivityLog::catat('Sales Order', 'Buat SO', "Membuat SO {$salesOrder->nomor_so} untuk {$salesOrder->customer->nama_toko}", $salesOrder->id);

        return redirect()->route('sales-order.index')->with('success', 'Sales order berhasil dibuat, stok produk telah diperbarui.');
    }

    /**
     * Simpan/update harga khusus customer berdasarkan harga yang dinegosiasikan saat membuat SO.
     * Dipanggil dari dalam DB::transaction() di store(), jadi ikut ter-rollback kalau ada error lain.
     */
    private function simpanHargaKhususDariSo(int $customerId, int $productId, int $hargaBaru, string $nomorSo): void
    {
        $produk = Product::find($productId);
        $customer = Customer::find($customerId);

        $customerPriceLama = CustomerPrice::where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->first();
        $hargaLama = $customerPriceLama->harga_khusus ?? $produk->harga_default;

        $customerPrice = CustomerPrice::updateOrCreate(
            ['customer_id' => $customerId, 'product_id' => $productId],
            ['harga_khusus' => $hargaBaru]
        );

        ActivityLog::catat(
            'Harga Khusus',
            'Update via SO',
            "Memperbarui harga khusus {$produk->nama_produk} untuk {$customer->nama_toko} dari Rp"
                . number_format($hargaLama, 0, ',', '.') . " menjadi Rp"
                . number_format($hargaBaru, 0, ',', '.') . " (diterapkan saat membuat SO {$nomorSo})",
            $customerPrice->id
        );
    }

    public function show(SalesOrder $salesOrder)
    {
        if (auth()->user()->role !== 'owner' && $salesOrder->assigned_to !== auth()->id()) {
            abort(403, 'Akses ditolak.');
        }

        $salesOrder->load(['customer', 'pembuat', 'staf', 'items.product', 'payments.pengaju']);

        return view('sales-order.show', compact('salesOrder'));
    }

    public function ambilSo(SalesOrder $salesOrder)
    {
        if ($salesOrder->assigned_to !== auth()->id()) {
            abort(403, 'Akses ditolak. Anda bukan petugas yang ditugaskan untuk SO ini.');
        }

        if ($salesOrder->status_so === 'menunggu') {
            $salesOrder->update(['status_so' => 'diproses']);
            ActivityLog::catat('Sales Order', 'Ambil SO', "Mengambil SO {$salesOrder->nomor_so}", $salesOrder->id);
        }

        return redirect()->route('sales-order.cetak-faktur', $salesOrder);
    }

    public function cetakFaktur(SalesOrder $salesOrder)
    {
        $isOwner = auth()->user()->role === 'owner';
        $isStafDitugaskan = $salesOrder->assigned_to === auth()->id();

        if (!$isOwner && !$isStafDitugaskan) {
            abort(403, 'Akses ditolak.');
        }

        if (!$isOwner && $salesOrder->status_so === 'menunggu') {
            abort(403, 'Ambil SO terlebih dahulu sebelum mencetak faktur.');
        }

        $salesOrder->load(['customer', 'staf', 'pembuat', 'items.product']);

        ActivityLog::catat('Sales Order', 'Cetak Faktur', "Mencetak faktur SO {$salesOrder->nomor_so}", $salesOrder->id);

        $pdf = Pdf::loadView('sales-order.faktur', compact('salesOrder'));

        return $pdf->stream("Faktur-{$salesOrder->nomor_so}.pdf");
    }

    public function ajukanPembayaran(StorePaymentRequest $request, SalesOrder $salesOrder)
    {
        if (auth()->id() !== $salesOrder->assigned_to) {
            abort(403, 'Akses ditolak. Hanya petugas yang ditugaskan untuk SO ini yang dapat mengajukan pembayaran.');
        }

        $path = null;
        if ($request->hasFile('bukti_transfer')) {
            $path = $request->file('bukti_transfer')->store('bukti-transfer', 'public');
        }

        Payment::create([
            'so_id' => $salesOrder->id,
            'user_id' => auth()->id(),
            'jumlah_bayar' => $request->jumlah_bayar,
            'metode_pembayaran' => $request->metode_pembayaran,
            'bukti_transfer' => $path,
            'status_konfirmasi' => 'menunggu',
        ]);

        ActivityLog::catat(
            'Sales Order',
            'Ajukan Pembayaran',
            "Mengajukan pembayaran Rp" . number_format($request->jumlah_bayar, 0, ',', '.') . " ({$request->metode_pembayaran}) untuk SO {$salesOrder->nomor_so}",
            $salesOrder->id
        );

        return back()->with('success', 'Pembayaran berhasil diajukan, menunggu konfirmasi Owner.');
    }
}