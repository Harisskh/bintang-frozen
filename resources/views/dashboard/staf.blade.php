<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-speedometer2"
            title="Dashboard"
            description="Ringkasan sales order dan pembayaran yang Anda tangani." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .so-tag{display:inline-block;font-family:'SFMono-Regular',Consolas,monospace;font-size:12.5px;color:#1f638b;background:#EAF3F8;padding:3px 8px;border-radius:6px;font-weight:600}

    .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .status-chip .dot{width:6px;height:6px;border-radius:50%}
    .status-amber{background:#FEF3E2;color:#B45309} .status-amber .dot{background:#D97706}
    .status-blue{background:#E8F0FE;color:#1D4ED8} .status-blue .dot{background:#2563EB}
    .status-green{background:#E7F6EC;color:#15803D} .status-green .dot{background:#16A34A}
    .status-red{background:#FDECEC;color:#B91C1C} .status-red .dot{background:#DC2626}

    .pending-item{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;margin-bottom:8px;border-radius:10px;background:#FEF3E2}
    .pending-item:last-child{margin-bottom:0}

    .btn-detail{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:13px;font-weight:600;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:8px;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
    .btn-detail:hover{background:#1f638b;color:#fff;border-color:#1f638b}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    .row-ditolak td:first-child{border-left:3px solid #DC2626}
    </style>

    @php
        $warnaKonfirmasi = ['menunggu'=>'status-amber','dikonfirmasi'=>'status-green','ditolak'=>'status-red'];
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#FEF3E2;color:#B45309;"><i class="bi bi-inbox"></i></div>
                <div>
                    <div class="stat-value" style="color:#B45309;">{{ $soPerluDiambil->count() }}</div>
                    <div class="stat-label">SO Perlu Diambil</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#E8F0FE;color:#1D4ED8;"><i class="bi bi-arrow-repeat"></i></div>
                <div>
                    <div class="stat-value" style="color:#1D4ED8;">{{ $soDiproses->count() }}</div>
                    <div class="stat-label">SO Diproses</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#E7F6EC;color:#15803D;"><i class="bi bi-check2-circle"></i></div>
                <div>
                    <div class="stat-value" style="color:#15803D;">{{ $soSelesaiBulanIni }}</div>
                    <div class="stat-label">Selesai Bulan Ini</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            @if(auth()->user()->role === 'staf_gudang')
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-box-arrow-in-down"></i></div>
                <div>
                    <div class="stat-value">{{ $jumlahBarangMasuk }}</div>
                    <div class="stat-label">Barang Masuk Bulan Ini</div>
                </div>
            </div>
            @else
            <div class="stat-card">
                <div class="stat-icon" style="background:#FEF3E2;color:#B45309;"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <div class="stat-value" style="color:#B45309;">{{ $menungguKonfirmasi }}</div>
                    <div class="stat-label">Menunggu Konfirmasi</div>
                </div>
            </div>
            @endif
        </div>
    </div>

    @if($soPerluDiambil->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Perlu Ditindaklanjuti</h6>
        </div>
        <div class="card-body">
            @foreach($soPerluDiambil as $so)
            <div class="pending-item">
                <div>
                    <div class="fw-semibold small"><span class="so-tag">{{ $so->nomor_so }}</span> &middot; {{ $so->customer->nama_toko }}</div>
                    <div class="text-muted mt-1" style="font-size:11px;">Kirim {{ $so->tanggal_pengiriman->format('d M Y') }} &middot; belum diambil</div>
                </div>
                <form method="POST" action="{{ route('sales-order.ambil-so', $so) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm text-white" style="background:#1f638b;">Ambil SO</button>
                </form>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0" style="color:#0D3D5E;">SO Sedang Berjalan</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th>Tgl Pengiriman</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($soDiproses as $so)
                        <tr>
                            <td><span class="so-tag">{{ $so->nomor_so }}</span></td>
                            <td>{{ $so->customer->nama_toko }}</td>
                            <td>{{ $so->tanggal_pengiriman->format('d M Y') }}</td>
                            <td><span class="status-chip status-blue"><span class="dot"></span>{{ ucfirst($so->status_so) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('sales-order.show', $so) }}" class="btn-detail"><i class="bi bi-eye"></i> Detail</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Tidak ada SO yang sedang berjalan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @isset($barangMasukTerakhir)
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Barang Masuk Terakhir</h6>
        </div>
        <div class="card-body">
            <table class="table table-modern align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($barangMasukTerakhir as $bm)
                    @php
                        $warnaBm = match($bm->status_konfirmasi) {
                            'dikonfirmasi' => 'status-green',
                            'ditolak' => 'status-red',
                            default => 'status-amber',
                        };
                    @endphp
                    <tr class="{{ $bm->status_konfirmasi === 'ditolak' ? 'row-ditolak' : '' }}" style="cursor:pointer;"
                        onclick="window.location='{{ route('barang-masuk.show', $bm) }}'">
                        <td>{{ $bm->tanggal_masuk->format('d M Y') }}</td>
                        <td>{{ $bm->supplier->nama_supplier }}</td>
                        <td><span class="status-chip {{ $warnaBm }}"><span class="dot"></span>{{ ucfirst($bm->status_konfirmasi) }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada catatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endisset

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Status Pembayaran yang Saya Ajukan</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nomor SO</th>
                            <th>Tanggal</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pembayaranSaya as $p)
                        <tr>
                            <td><span class="so-tag">{{ $p->salesOrder->nomor_so }}</span></td>
                            <td>{{ $p->created_at->format('d M Y H:i') }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($p->metode_pembayaran) }}</td>
                            <td>
                                <span class="status-chip {{ $warnaKonfirmasi[$p->status_konfirmasi] }}"><span class="dot"></span>{{ ucfirst($p->status_konfirmasi) }}</span>
                                @if($p->status_konfirmasi === 'ditolak' && $p->catatan)
                                    <div class="text-danger small mt-1">{{ $p->catatan }}</div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Belum ada pengajuan pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>