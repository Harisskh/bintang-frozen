<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-graph-up"
            title="Laporan Penjualan"
            description="Ringkasan penjualan berdasarkan periode waktu tertentu." />
    </x-slot>

    <style>
    .so-tag{display:inline-block;font-family:'SFMono-Regular',Consolas,monospace;font-size:12.5px;color:#1f638b;background:#EAF3F8;padding:3px 8px;border-radius:6px;font-weight:600}
    .metode-tag{display:inline-block;font-size:12px;font-weight:600;color:#475569;background:#F1F5F9;padding:3px 10px;border-radius:999px;white-space:nowrap}

    .rank-badge{width:22px;height:22px;border-radius:50%;background:#EAF3F8;color:#1f638b;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
    .produk-terlaris-row{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid #F0F2F5}
    .produk-terlaris-row:last-child{border-bottom:none}

    .alert-box{display:flex;align-items:flex-start;gap:10px;border-radius:10px;padding:12px 16px;font-size:14px;background:#FEF3E2;color:#92400E}
    .alert-box i{font-size:16px;margin-top:1px;color:#D97706}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    </style>

    <div class="filter-card">
        <form method="GET" action="{{ route('laporan.index') }}" id="filter-form">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="filter-label">Dari Tanggal</label>
                    <input type="date" name="dari" value="{{ $dari }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="{{ $sampai }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="{{ route('laporan.cetak', ['dari' => $dari, 'sampai' => $sampai]) }}" target="_blank" class="btn text-white" style="background:#1f638b;">
                        <i class="bi bi-file-earmark-pdf"></i> Cetak / Unduh Laporan
                    </a>
                </div>
            </div>
        </form>
    </div>

    @if($jumlahSo === 0)
    <div class="alert-box">
        <i class="bi bi-info-circle-fill"></i>
        <div>Laporan tidak ditemukan — tidak ada sales order selesai pada periode {{ \Carbon\Carbon::parse($dari)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($sampai)->format('d M Y') }}.</div>
    </div>
    @else

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <div class="stat-value">Rp{{ number_format($totalPenjualan, 0, ',', '.') }}</div>
                    <div class="stat-label">Total Penjualan</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#E8F0FE;color:#1D4ED8;"><i class="bi bi-cart3"></i></div>
                <div>
                    <div class="stat-value" style="color:#1D4ED8;">{{ $jumlahSo }}</div>
                    <div class="stat-label">SO Selesai</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#E7F6EC;color:#15803D;"><i class="bi bi-people"></i></div>
                <div>
                    <div class="stat-value" style="color:#15803D;">{{ $jumlahCustomerAktif }}</div>
                    <div class="stat-label">Customer Aktif</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:#FDECEC;color:#B91C1C;"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="stat-value" style="color:#B91C1C;">Rp{{ number_format($totalPiutangAktif, 0, ',', '.') }}</div>
                    <div class="stat-label">Total Piutang Aktif (posisi saat ini)</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Grafik Penjualan Harian</h6>
                </div>
                <div class="card-body">
                    <canvas id="chartPenjualan" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-3">
                    <h6 class="fw-bold mb-0" style="color:#0D3D5E;">Produk Terlaris</h6>
                </div>
                <div class="card-body">
                    @foreach($produkTerlaris as $i => $p)
                    <div class="produk-terlaris-row">
                        <span class="rank-badge">{{ $i + 1 }}</span>
                        <span class="flex-grow-1">{{ $p->nama_produk }}</span>
                        <span class="fw-semibold" style="color:#1f638b;">{{ $p->total_terjual }} {{ $p->satuan }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Transaksi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nomor SO</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaksi as $t)
                        <tr>
                            <td class="table-row-number">{{ $transaksi->firstItem() + $loop->index }}</td>
                            <td><span class="so-tag">{{ $t->nomor_so }}</span></td>
                            <td>{{ $t->tanggal_so->format('d M Y') }}</td>
                            <td>{{ $t->customer->nama_toko }}</td>
                            <td><span class="metode-tag">{{ ucfirst($t->metode_pembayaran) }}</span></td>
                            <td class="text-end fw-semibold" style="color:#1f638b;">Rp{{ number_format($t->total_harga, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $transaksi->firstItem() }}-{{ $transaksi->lastItem() }} dari {{ $transaksi->total() }} transaksi
                </span>
                {{ $transaksi->links() }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('chartPenjualan');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! json_encode($grafikHarian->pluck('tanggal')->map(fn($t) => \Carbon\Carbon::parse($t)->format('d M'))) !!},
                datasets: [{
                    label: 'Penjualan Harian',
                    data: {!! json_encode($grafikHarian->pluck('total')) !!},
                    borderColor: '#1f638b',
                    backgroundColor: 'rgba(31, 99, 139, 0.1)',
                    tension: 0.3,
                    fill: true,
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        ticks: {
                            callback: (value) => 'Rp' + value.toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    </script>
    @endif
</x-app-layout>