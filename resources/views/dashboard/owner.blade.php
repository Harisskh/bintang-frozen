<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-speedometer2"
            title="Dashboard"
            description="Ringkasan kondisi operasional Bintang Frozen hari ini." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .so-tag{display:inline-block;font-family:'SFMono-Regular',Consolas,monospace;font-size:12.5px;color:#1f638b;background:#EAF3F8;padding:3px 8px;border-radius:6px;font-weight:600;text-decoration:none}
    a.so-tag:hover{background:#1f638b;color:#fff}

    .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .status-chip .dot{width:6px;height:6px;border-radius:50%}
    .status-amber{background:#FEF3E2;color:#B45309} .status-amber .dot{background:#D97706}
    .status-blue{background:#E8F0FE;color:#1D4ED8} .status-blue .dot{background:#2563EB}
    .status-green{background:#E7F6EC;color:#15803D} .status-green .dot{background:#16A34A}

    .btn-detail{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:13px;font-weight:600;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:8px;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
    .btn-detail:hover{background:#1f638b;color:#fff;border-color:#1f638b}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:10px 12px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:8px}
    .table-modern thead th:last-child{border-top-right-radius:8px}
    .table-modern tbody td{padding:10px 12px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:13.5px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}

    .rank-badge{width:22px;height:22px;border-radius:50%;background:#EAF3F8;color:#1f638b;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
    .produk-terlaris-row{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid #F0F2F5}
    .produk-terlaris-row:last-child{border-bottom:none}

    .empty-state{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:32px 16px;color:#9CA3AF;text-align:center}
    .empty-state i{font-size:22px;margin-bottom:6px;color:#CBD5E1}
    .empty-state span{font-size:13px}
    </style>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#E8F0FE;color:#1D4ED8;"><i class="bi bi-cart3"></i></div>
                <div class="stat-text">
                    <div class="stat-value" style="color:#1D4ED8;">{{ $jumlahSoHariIni }}</div>
                    <div class="stat-label">SO Hari Ini</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div class="stat-text">
                    <div class="stat-value">Rp{{ number_format($penjualanBulanIni, 0, ',', '.') }}</div>
                    <div class="stat-label">Penjualan Bulan Ini</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#FDECEC;color:#B91C1C;"><i class="bi bi-wallet2"></i></div>
                <div class="stat-text">
                    <div class="stat-value" style="color:#B91C1C;">Rp{{ number_format($totalPiutangAktif, 0, ',', '.') }}</div>
                    <div class="stat-label">Piutang Aktif</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#FEF3E2;color:#B45309;"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-text">
                    <div class="stat-value" style="color:#B45309;">{{ $pembayaranMenunggu->count() }}</div>
                    <div class="stat-label">Menunggu Konfirmasi</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Grafik Penjualan 7 Hari Terakhir</h6>
                </div>
                <div class="card-body">
                    @if($grafik7Hari->isEmpty())
                        <div class="empty-state">
                            <i class="bi bi-graph-up"></i>
                            <span>Belum ada penjualan selesai dalam 7 hari terakhir.</span>
                        </div>
                    @else
                        <canvas id="chartDashboard" height="110"></canvas>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Produk Terlaris Bulan Ini</h6>
                </div>
                <div class="card-body">
                    @forelse($produkTerlaris as $i => $p)
                    <div class="produk-terlaris-row">
                        <span class="rank-badge">{{ $i + 1 }}</span>
                        <span class="flex-grow-1">{{ $p->nama_produk }}</span>
                        <span class="fw-semibold" style="color:#1f638b;">{{ $p->total_terjual }} {{ $p->satuan }}</span>
                    </div>
                    @empty
                    <div class="empty-state">
                        <i class="bi bi-box-seam"></i>
                        <span>Belum ada penjualan bulan ini.</span>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Pembayaran Perlu Diperiksa</h6>
                </div>
                <div class="card-body">
                    @if($pembayaranMenunggu->isEmpty())
                        <div class="empty-state">
                            <i class="bi bi-check2-circle"></i>
                            <span>Tidak ada pembayaran menunggu.</span>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-modern align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Nomor SO</th>
                                        <th>Diajukan Oleh</th>
                                        <th class="text-end">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pembayaranMenunggu as $p)
                                    <tr>
                                        <td><a href="{{ route('piutang.index') }}" class="so-tag">{{ $p->salesOrder->nomor_so }}</a></td>
                                        <td>{{ $p->pengaju->name }}</td>
                                        <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Barang Masuk Perlu Diperiksa</h6>
                </div>
                <div class="card-body">
                    @if($barangMasukMenunggu->isEmpty())
                        <div class="empty-state">
                            <i class="bi bi-check2-circle"></i>
                            <span>Tidak ada barang masuk menunggu.</span>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-modern align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Supplier</th>
                                        <th>Diajukan Oleh</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($barangMasukMenunggu as $bm)
                                    <tr>
                                        <td>{{ $bm->supplier->nama_supplier }}</td>
                                        <td>{{ $bm->user->name }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('barang-masuk.show', $bm) }}" class="btn-detail"><i class="bi bi-eye"></i> Detail</a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Sales Order Berjalan</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th>Petugas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $warnaSo = ['menunggu' => 'status-amber', 'diproses' => 'status-blue', 'selesai' => 'status-green']; @endphp
                        @forelse($soBerjalan as $so)
                        <tr>
                            <td><a href="{{ route('sales-order.show', $so) }}" class="so-tag">{{ $so->nomor_so }}</a></td>
                            <td>{{ $so->customer->nama_toko }}</td>
                            <td>{{ $so->staf->name }}</td>
                            <td><span class="status-chip {{ $warnaSo[$so->status_so] }}"><span class="dot"></span>{{ ucfirst($so->status_so) }}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-5">Tidak ada SO berjalan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($grafik7Hari->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('chartDashboard'), {
            type: 'line',
            data: {
                labels: {!! json_encode($grafik7Hari->pluck('tanggal')->map(fn($t) => \Carbon\Carbon::parse($t)->format('d M'))) !!},
                datasets: [{
                    label: 'Penjualan',
                    data: {!! json_encode($grafik7Hari->pluck('total')) !!},
                    borderColor: '#1f638b',
                    backgroundColor: 'rgba(31, 99, 139, 0.1)',
                    tension: 0.3,
                    fill: true,
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: { y: { ticks: { callback: (v) => 'Rp' + v.toLocaleString('id-ID') } } }
            }
        });
    </script>
    @endif
</x-app-layout>