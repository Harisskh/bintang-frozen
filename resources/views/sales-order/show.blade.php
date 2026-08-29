<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Detail Sales Order: {{ $salesOrder->nomor_so }}</h2>
    </x-slot>

    <x-back-button route="sales-order.index" />

    @include('layouts.partials.alert')

    <style>
    .info-item .label{font-size:11.5px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:.04em;margin-bottom:3px}
    .info-item .value{font-size:14.5px;font-weight:600;color:#0D3D5E}
    .order-info-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px 20px;margin-bottom:10px}
    .order-info-grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:10px 20px;margin-bottom:14px}

    .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .status-chip .dot{width:6px;height:6px;border-radius:50%}
    .status-amber{background:#FEF3E2;color:#B45309} .status-amber .dot{background:#D97706}
    .status-blue{background:#E8F0FE;color:#1D4ED8} .status-blue .dot{background:#2563EB}
    .status-green{background:#E7F6EC;color:#15803D} .status-green .dot{background:#16A34A}
    .status-red{background:#FDECEC;color:#B91C1C} .status-red .dot{background:#DC2626}
    .status-gray{background:#F1F5F9;color:#475569} .status-gray .dot{background:#94A3B8}

    .total-highlight{background:#F0F8FF;border-radius:10px;padding:10px 14px;display:flex;justify-content:space-between;align-items:flex-end}
    .total-highlight .label{font-size:11.5px;color:#6B7280;font-weight:600;margin-bottom:2px;text-transform:uppercase;letter-spacing:.04em}
    .total-highlight .value{font-size:18px;font-weight:700;color:#1f638b}
    .total-highlight .sisa-value{font-size:15px;font-weight:700}
    .sisa-belum-lunas{color:#B91C1C}
    .sisa-lunas{color:#15803D}

    .alert-box{display:flex;align-items:flex-start;gap:10px;border-radius:10px;padding:12px 16px;font-size:14px}
    .alert-box.warning{background:#FEF3E2;color:#92400E} .alert-box.warning i{color:#D97706}
    .alert-box.info{background:#E8F0FE;color:#1E3A8A} .alert-box.info i{color:#2563EB}
    .alert-box i{font-size:16px;margin-top:1px}

    .btn-cetak-faktur{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;font-weight:600;font-size:14px;color:#fff;background:#1f638b;border-radius:10px;text-decoration:none;border:none}
    .btn-cetak-faktur:hover{background:#184f70;color:#fff}
    .btn-ajukan-bayar{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;font-weight:600;font-size:14px;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:10px}
    .btn-ajukan-bayar:hover{background:#1f638b;color:#fff}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    .table-modern tfoot td{padding:14px;border-top:2px solid #E2EBF3}
    </style>

    @php
        $isOwner = auth()->user()->role === 'owner';
        $isStafDitugaskan = $salesOrder->assigned_to === auth()->id();
        $sudahDibatalkan = $salesOrder->status_so === 'dibatalkan';
        $sudahDiambil = in_array($salesOrder->status_so, ['diproses', 'selesai']);
        $tampilkanAmbilSO = !$isOwner && $isStafDitugaskan && $salesOrder->status_so === 'menunggu';
        $tampilkanCetakFaktur = !$sudahDibatalkan && ($isOwner || ($isStafDitugaskan && $sudahDiambil));
        $sisaBayar = $salesOrder->total_harga - $salesOrder->payments()->where('status_konfirmasi', 'dikonfirmasi')->sum('jumlah_bayar');
        $bisaAjukanPembayaran = !$sudahDibatalkan && $sudahDiambil && $sisaBayar > 0 && $isStafDitugaskan && !$salesOrder->payments()->where('status_konfirmasi', 'menunggu')->exists();
        $bisaBatalkan = $isOwner && $salesOrder->status_so === 'menunggu' && !$salesOrder->payments()->exists();
        $adaPembayaranMenunggu = $salesOrder->payments()->where('status_konfirmasi', 'menunggu')->exists();
        $warnaStatus = ['menunggu'=>'status-amber','sebagian'=>'status-amber','diproses'=>'status-blue','selesai'=>'status-green','dibatalkan'=>'status-gray','lunas'=>'status-green','dikonfirmasi'=>'status-green','belum_lunas'=>'status-red','ditolak'=>'status-red'];
    @endphp

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Informasi Customer</h6>
                </div>
                <div class="card-body">
                    <div class="info-item mb-3">
                        <div class="label">Customer</div>
                        <div class="value">{{ $salesOrder->customer->nama_toko }}</div>
                    </div>
                    <div class="info-item mb-3">
                        <div class="label">No. HP</div>
                        <div class="value">{{ $salesOrder->customer->no_hp }}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">Alamat</div>
                        <div class="value">{{ $salesOrder->customer->alamat ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Informasi Order</h6>
                </div>
                <div class="card-body">
                    <div class="order-info-grid">
                        <div class="info-item">
                            <div class="label">Tanggal SO</div>
                            <div class="value">{{ $salesOrder->tanggal_so->format('d M Y') }}</div>
                        </div>
                        <div class="info-item">
                            <div class="label">Tanggal Pengiriman</div>
                            <div class="value">{{ $salesOrder->tanggal_pengiriman->format('d M Y') }}</div>
                        </div>
                        <div class="info-item">
                            <div class="label">Dibuat Oleh</div>
                            <div class="value">{{ $salesOrder->pembuat->name }}</div>
                        </div>
                        <div class="info-item">
                            <div class="label">Petugas Ditugaskan</div>
                            <div class="value">{{ $salesOrder->staf->name }}</div>
                        </div>
                    </div>

                    <div class="order-info-grid-3">
                        <div class="info-item">
                            <div class="label">Status SO</div>
                            <span class="status-chip {{ $warnaStatus[$salesOrder->status_so] }}"><span class="dot"></span>{{ ucfirst($salesOrder->status_so) }}</span>
                        </div>
                        <div class="info-item">
                            <div class="label">Status Bayar</div>
                            <span class="status-chip {{ $warnaStatus[$salesOrder->status_bayar] }}"><span class="dot"></span>{{ ucfirst(str_replace('_',' ',$salesOrder->status_bayar)) }}</span>
                        </div>
                        <div class="info-item">
                            <div class="label">Metode</div>
                            <div class="value">{{ $salesOrder->metode_pembayaran ? ucfirst($salesOrder->metode_pembayaran) : '- Belum ada -' }}</div>
                        </div>
                    </div>

                    <div class="total-highlight">
                        <div>
                            <div class="label">Total Tagihan</div>
                            <div class="value">Rp{{ number_format($salesOrder->total_harga, 0, ',', '.') }}</div>
                        </div>
                        <div class="text-end">
                            @if($sisaBayar > 0)
                                <div class="label">Sisa Dibayar</div>
                                <div class="sisa-value sisa-belum-lunas">Rp{{ number_format($sisaBayar, 0, ',', '.') }}</div>
                            @else
                                <div class="sisa-value sisa-lunas"><i class="bi bi-check-circle-fill"></i> Lunas</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($sudahDibatalkan)
    <div class="alert-box mb-3" style="background:#F1F5F9;color:#475569;">
        <i class="bi bi-slash-circle"></i>
        <div>SO ini sudah <strong>dibatalkan</strong> dan tidak diproses lebih lanjut. Stok produk yang dipesan sudah dikembalikan otomatis.</div>
    </div>
    @endif

    @if($tampilkanAmbilSO)
    <div class="alert-box warning mb-3">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div>SO ini masih berstatus <strong>Menunggu</strong>. Ambil SO terlebih dahulu untuk dapat mencetak faktur.</div>
    </div>
    @endif

    @if($adaPembayaranMenunggu)
    <div class="alert-box info mb-3">
        <i class="bi bi-hourglass-split"></i>
        <div>Ada pengajuan pembayaran yang sedang menunggu konfirmasi Owner.</div>
    </div>
    @endif

    <div class="d-flex gap-2 mb-3">
        @if($tampilkanAmbilSO)
            <form method="POST" action="{{ route('sales-order.ambil-so', $salesOrder) }}" target="_blank" id="formAmbilSO">
                @csrf @method('PATCH')
                <button type="submit" class="btn-cetak-faktur"><i class="bi bi-box-arrow-in-down"></i> Ambil SO & Cetak Faktur</button>
            </form>
        @elseif($tampilkanCetakFaktur)
            <a href="{{ route('sales-order.cetak-faktur', $salesOrder) }}" target="_blank" class="btn-cetak-faktur"><i class="bi bi-file-earmark-pdf"></i> Cetak Faktur</a>
        @endif

        @if($bisaBatalkan)
        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalBatalkanSO">
            <i class="bi bi-x-circle"></i> Batalkan SO
        </button>
        @endif

        @if($bisaAjukanPembayaran)
            <button type="button" class="btn-ajukan-bayar" data-bs-toggle="modal" data-bs-target="#modalAjukanPembayaran"><i class="bi bi-cash-coin"></i> Ajukan Pembayaran</button>
        @endif
    </div>

    {{-- FIX: modal ini sekarang punya @endif sendiri, gak lagi "menelan" modal Batalkan SO di bawahnya --}}
    @if($bisaAjukanPembayaran)
    <div class="modal fade" id="modalAjukanPembayaran" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('sales-order.ajukan-pembayaran', $salesOrder) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Ajukan Pembayaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">Sisa yang harus dibayar: <strong>Rp{{ number_format($sisaBayar, 0, ',', '.') }}</strong> (dari total Rp{{ number_format($salesOrder->total_harga, 0, ',', '.') }})</p>
                        <div class="mb-3">
                            <label class="form-label">Nominal Dibayar</label>
                            <input type="number" name="jumlah_bayar" class="form-control @error('jumlah_bayar') is-invalid @enderror" min="0" max="{{ $sisaBayar }}" value="{{ old('jumlah_bayar') }}" required>
                            @error('jumlah_bayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Kalau kurang dari total, sisanya otomatis masuk piutang.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Metode</label>
                            <select name="metode_pembayaran" id="metodeBayarSelect" class="form-select @error('metode_pembayaran') is-invalid @enderror" required>
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer</option>
                            </select>
                            @error('metode_pembayaran') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3" id="wrapperBukti" style="display:none;">
                            <label class="form-label">Bukti Transfer</label>
                            <input type="file" name="bukti_transfer" class="form-control @error('bukti_transfer') is-invalid @enderror" accept="image/*">
                            @error('bukti_transfer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn text-white" style="background:#1f638b;">Ajukan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- FIX: sekarang jadi blok independen, gak ke-nest di dalam $bisaAjukanPembayaran lagi --}}
    @if($bisaBatalkan)
    <div class="modal fade" id="modalBatalkanSO" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('sales-order.batalkan', $salesOrder) }}">
                    @csrf @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title">Batalkan Sales Order</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        Yakin ingin membatalkan SO <strong>{{ $salesOrder->nomor_so }}</strong>? Stok produk yang sudah dipesan akan dikembalikan otomatis. Tindakan ini tidak bisa dibatalkan.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Ya, Batalkan SO</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if($tampilkanAmbilSO)
    <script>
        // Form "Ambil SO & Cetak Faktur" buka PDF di tab baru (target="_blank"), jadi tab
        // halaman ini sendiri tidak ikut reload padahal status_so sudah berubah jadi 'diproses'.
        // Solusinya: begitu tab ini terlihat aktif lagi (user balik dari tab PDF), baru reload
        // sekali, biar tombol & alert di halaman ini ikut update sesuai status terbaru.
        document.getElementById('formAmbilSO')?.addEventListener('submit', function () {
            const reloadSaatKembali = () => {
                if (document.visibilityState === 'visible') {
                    document.removeEventListener('visibilitychange', reloadSaatKembali);
                    location.reload();
                }
            };
            document.addEventListener('visibilitychange', reloadSaatKembali);
        });
    </script>
    @endif

    {{-- FIX: dipisah jadi @if sendiri karena script ini butuh #modalAjukanPembayaran ada di DOM --}}
    @if($bisaAjukanPembayaran)
    <script>
        document.querySelector('#modalAjukanPembayaran select[name="metode_pembayaran"]').addEventListener('change', function () {
            document.getElementById('wrapperBukti').style.display = this.value === 'transfer' ? 'block' : 'none';
        });
    </script>
    @endif

    @if($salesOrder->payments->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Pengajuan Pembayaran</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th>Tanggal</th><th>Diajukan Oleh</th><th class="text-end">Nominal</th><th>Metode</th><th>Bukti</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($salesOrder->payments->sortByDesc('created_at') as $p)
                        <tr>
                            <td>{{ $p->created_at->format('d M Y H:i') }}</td>
                            <td>{{ $p->pengaju->name }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($p->metode_pembayaran) }}</td>
                            <td>
                                @if($p->bukti_transfer)
                                    <a href="{{ Storage::url($p->bukti_transfer) }}" target="_blank" style="color:#1f638b; font-weight:600;">Lihat</a>
                                @else - @endif
                            </td>
                            <td>
                                <span class="status-chip {{ $warnaStatus[$p->status_konfirmasi] }}"><span class="dot"></span>{{ ucfirst($p->status_konfirmasi) }}</span>
                                @if($p->status_konfirmasi === 'ditolak' && $p->catatan)
                                    <div class="text-danger small mt-1">{{ $p->catatan }}</div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Produk Dipesan</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th>Produk</th><th>Jumlah</th><th class="text-end">Harga Satuan</th><th class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach($salesOrder->items as $item)
                        <tr>
                            <td>{{ $item->product->nama_produk }}</td>
                            <td>{{ $item->jumlah }} {{ $item->product->satuan }}</td>
                            <td class="text-end">Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end fw-semibold">Total</td>
                            <td class="text-end fw-bold" style="color:#1f638b; font-size:16px;">Rp{{ number_format($salesOrder->total_harga, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>