<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-cash-stack"
            title="Piutang"
            description="Daftar piutang aktif dan riwayat pembayaran pelanggan." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .so-tag{display:inline-block;font-family:'SFMono-Regular',Consolas,monospace;font-size:12.5px;color:#1f638b;background:#EAF3F8;padding:3px 8px;border-radius:6px;font-weight:600;text-decoration:none}

    .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .status-chip .dot{width:6px;height:6px;border-radius:50%}
    .status-amber{background:#FEF3E2;color:#B45309} .status-amber .dot{background:#D97706}
    .status-green{background:#E7F6EC;color:#15803D} .status-green .dot{background:#16A34A}
    .status-red{background:#FDECEC;color:#B91C1C} .status-red .dot{background:#DC2626}

    .btn-detail{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:13px;font-weight:600;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:8px;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
    .btn-detail:hover{background:#1f638b;color:#fff;border-color:#1f638b}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    </style>

    @php
        $warnaStatus = ['belum_lunas'=>'status-red','sebagian'=>'status-amber','lunas'=>'status-green','menunggu'=>'status-amber','dikonfirmasi'=>'status-green','ditolak'=>'status-red'];
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="stat-value">Rp{{ number_format($totalPiutangAktif, 0, ',', '.') }}</div>
                    <div class="stat-label">Total Piutang Aktif</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-receipt-cutoff"></i></div>
                <div>
                    <div class="stat-value">{{ $jumlahPiutangAktif }}</div>
                    <div class="stat-label">Jumlah Piutang Aktif</div>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->role === 'owner' && $pendingPayments->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Menunggu Konfirmasi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th>Diajukan Oleh</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Bukti</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingPayments as $i => $p)
                        <tr>
                            <td class="table-row-number">{{ $i + 1 }}</td>
                            <td><a href="{{ route('sales-order.show', $p->salesOrder) }}" class="so-tag" target="_blank">{{ $p->salesOrder->nomor_so }}</a></td>
                            <td>{{ $p->salesOrder->customer->nama_toko }}</td>
                            <td>{{ $p->pengaju->name }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($p->metode_pembayaran) }}</td>
                            <td>
                                @if($p->bukti_transfer)
                                    <a href="{{ Storage::url($p->bukti_transfer) }}" target="_blank" style="color:#1f638b; font-weight:600;">Lihat</a>
                                @else - @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <form method="POST" action="{{ route('payments.konfirmasi', $p) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="aksi" value="konfirmasi">
                                        <button type="submit" class="btn btn-sm btn-success">Konfirmasi</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#tolak{{ $p->id }}">Tolak</button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach($pendingPayments as $p)
    <div class="modal fade" id="tolak{{ $p->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('payments.konfirmasi', $p) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="aksi" value="tolak">
                    <div class="modal-header">
                        <h5 class="modal-title">Tolak Pembayaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">
                            {{ $p->salesOrder->nomor_so }} — Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }} ({{ ucfirst($p->metode_pembayaran) }})
                        </p>
                        <label class="form-label">Alasan Penolakan</label>
                        <textarea name="catatan" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
    @endif

    <div class="filter-card">
        <form method="GET" action="{{ route('piutang.index') }}" id="filter-form">
            <label class="filter-label">Pencarian</label>
            <div class="input-group" style="max-width:400px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="cari" value="{{ request('cari') }}"
                       placeholder="Cari nama pelanggan..." class="form-control border-start-0 border-end-0">
                <button type="submit" class="btn text-white" style="background:#1f638b;">Cari</button>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Piutang Aktif</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th class="text-end">Saldo Awal</th>
                            <th class="text-end">Sisa</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($receivables as $r)
                        @php $bisaLihatSO = auth()->user()->role === 'owner' || $r->salesOrder->assigned_to === auth()->id(); @endphp
                        <tr>
                            <td class="table-row-number">{{ $receivables->firstItem() + $loop->index }}</td>
                            <td><span class="so-tag">{{ $r->salesOrder->nomor_so }}</span></td>
                            <td>{{ $r->customer->nama_toko }}</td>
                            <td class="text-end">Rp{{ number_format($r->saldo_awal, 0, ',', '.') }}</td>
                            <td class="text-end fw-semibold" style="color:#1f638b;">Rp{{ number_format($r->saldo_sisa, 0, ',', '.') }}</td>
                            <td><span class="status-chip {{ $warnaStatus[$r->status_piutang] }}"><span class="dot"></span>{{ ucfirst(str_replace('_',' ',$r->status_piutang)) }}</span></td>
                            <td class="text-end">
                                @if($bisaLihatSO)
                                    <a href="{{ route('sales-order.show', $r->salesOrder) }}" class="btn-detail"><i class="bi bi-cash-coin"></i> Lihat SO</a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada piutang aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="text-muted small">
                        Menampilkan {{ $receivables->firstItem() ?? 0 }}-{{ $receivables->lastItem() ?? 0 }} dari {{ $receivables->total() }} piutang
                    </span>
                    {{ $receivables->links() }}
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Pembayaran Terkonfirmasi</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th>Diajukan Oleh</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Bukti</th>
                            <th>Dikonfirmasi Oleh</th>
                            <th>Tanggal Konfirmasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatKonfirmasi as $p)
                        <tr>
                            <td class="table-row-number">{{ $riwayatKonfirmasi->firstItem() + $loop->index }}</td>
                            <td><span class="so-tag">{{ $p->salesOrder->nomor_so }}</span></td>
                            <td>{{ $p->salesOrder->customer->nama_toko }}</td>
                            <td>{{ $p->pengaju->name }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($p->metode_pembayaran) }}</td>
                            <td>
                                @if($p->bukti_transfer)
                                    <a href="{{ Storage::url($p->bukti_transfer) }}" target="_blank" style="color:#1f638b; font-weight:600;">Lihat</a>
                                @else - @endif
                            </td>
                            <td>{{ $p->pengonfirmasi->name }}</td>
                            <td>{{ $p->tanggal_konfirmasi->format('d M Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">Belum ada pembayaran yang dikonfirmasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="text-muted small">
                        Menampilkan {{ $riwayatKonfirmasi->firstItem() ?? 0 }}-{{ $riwayatKonfirmasi->lastItem() ?? 0 }} dari {{ $riwayatKonfirmasi->total() }} pembayaran
                    </span>
                    {{ $riwayatKonfirmasi->links() }}
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->role === 'owner')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Pembayaran Ditolak</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th>Diajukan Oleh</th>
                            <th class="text-end">Nominal</th>
                            <th>Metode</th>
                            <th>Alasan Ditolak</th>
                            <th>Ditolak Oleh</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatDitolak as $p)
                        <tr>
                            <td class="table-row-number">{{ $riwayatDitolak->firstItem() + $loop->index }}</td>
                            <td><span class="so-tag">{{ $p->salesOrder->nomor_so }}</span></td>
                            <td>{{ $p->salesOrder->customer->nama_toko }}</td>
                            <td>{{ $p->pengaju->name }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($p->metode_pembayaran) }}</td>
                            <td class="text-danger small">{{ $p->catatan ?? '-' }}</td>
                            <td>{{ $p->pengonfirmasi->name ?? '-' }}</td>
                            <td>{{ $p->tanggal_konfirmasi?->format('d M Y H:i') ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">Belum ada pembayaran yang ditolak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $riwayatDitolak->firstItem() ?? 0 }}-{{ $riwayatDitolak->lastItem() ?? 0 }} dari {{ $riwayatDitolak->total() }} pembayaran
                </span>
                {{ $riwayatDitolak->links() }}
            </div>
        </div>
    </div>
    @endif
</x-app-layout>