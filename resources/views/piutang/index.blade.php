<x-app-layout>
    <x-slot name="header">
        <x-page-header icon="bi-cash-stack" title="Piutang" description="Daftar piutang aktif dan riwayat pembayaran pelanggan." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .so-tag{display:inline-block;font-family:'SFMono-Regular',Consolas,monospace;font-size:12.5px;color:#1f638b;background:#EAF3F8;padding:3px 8px;border-radius:6px;font-weight:600;text-decoration:none}

    .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .status-chip .dot{width:6px;height:6px;border-radius:50%}
    .status-amber{background:#FEF3E2;color:#B45309} .status-amber .dot{background:#D97706}
    .status-green{background:#E7F6EC;color:#15803D} .status-green .dot{background:#16A34A}
    .status-red{background:#FDECEC;color:#B91C1C} .status-red .dot{background:#DC2626}
    .status-gray{background:#F1F5F9;color:#475569} .status-gray .dot{background:#94A3B8}

    .btn-detail{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:13px;font-weight:600;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:8px;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
    .btn-detail:hover{background:#1f638b;color:#fff;border-color:#1f638b}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}

    /* kartu untuk tampilan HP (< 768px), menggantikan tabel */
    .pcard{border:1px solid #E2EBF3;border-radius:12px;padding:12px 14px;background:#fff;margin-bottom:10px}
    .pcard:last-child{margin-bottom:0}
    .pcard-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}
    .pcard-amount{font-weight:700;color:#1f638b;font-size:15px}
    .pcard-customer{font-weight:700;color:#0D3D5E;font-size:15px;line-height:1.3;margin-bottom:6px}
    .pcard-meta{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:12.5px;color:#6B7280;margin-top:4px}
    .pcard-meta i{color:#1f638b;margin-right:4px}
    .pcard-meta a{color:#1f638b;font-weight:600;text-decoration:none}
    .pcard-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 12px;margin-top:6px}
    .pcard-label{font-size:11px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:.03em;margin-bottom:2px}
    .pcard-value{font-size:14px;color:#1f2937}
    .pcard-value.sisa{font-weight:700;color:#1f638b}
    .pcard-note{margin-top:8px;padding:8px 10px;background:#FDECEC;border:1px solid #F5C6C6;border-radius:8px;font-size:12.5px;color:#7F1D1D}
    .pcard-note b{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.03em;color:#B91C1C;margin-bottom:1px}
    .pcard-actions{display:flex;gap:6px;margin-top:10px;padding-top:10px;border-top:1px dashed #E2EBF3}
    .pcard-actions > .btn-detail,.pcard-actions > .btn,.pcard-actions > form{flex:1}
    .pcard-actions .btn-detail,.pcard-actions .btn{justify-content:center;text-align:center;width:100%;font-size:13px}
    .pcard-actions .btn-detail{padding:6px 8px}
    .pcard .status-chip{font-size:12px;padding:3px 9px}

    @media (max-width:575.98px){
        .pc-body{padding:12px}
        .card-header h5{font-size:16px}
        .piutang-stats .stat-card{padding:12px 14px}
        .piutang-stats .stat-value{word-break:normal}
    }
    </style>

    {{-- $isOwner: pembeda tampilan Owner (konfirmasi/tolak pembayaran, riwayat ditolak); $warnaStatus: warna chip per status --}}
    @php
        $isOwner = auth()->user()->role === 'owner';
        $warnaStatus = ['belum_lunas'=>'status-red','sebagian'=>'status-amber','lunas'=>'status-green','menunggu'=>'status-amber','dikonfirmasi'=>'status-green','ditolak'=>'status-red','dibatalkan'=>'status-gray'];
    @endphp

    {{-- kartu ringkasan piutang aktif --}}
    <div class="row g-3 mb-4 piutang-stats">
        <div class="col-12 col-sm-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                <div><div class="stat-value">Rp{{ number_format($totalPiutangAktif, 0, ',', '.') }}</div> <div class="stat-label">Total Piutang Aktif</div></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-receipt-cutoff"></i></div>
                <div><div class="stat-value">{{ $jumlahPiutangAktif }}</div> <div class="stat-label">Jumlah Piutang Aktif</div></div>
            </div>
        </div>
    </div>

    {{-- Owner: pembayaran yang menunggu konfirmasi (konfirmasi langsung atau tolak lewat modal) --}}
    @if($isOwner && $pendingPayments->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3"><h5 class="fw-bold mb-0" style="color:#0D3D5E;">Menunggu Konfirmasi</h5></div>
        <div class="card-body pc-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @foreach($pendingPayments as $p)
                <div class="pcard">
                    <div class="pcard-head">
                        <a href="{{ route('sales-order.show', $p->salesOrder) }}" class="so-tag" target="_blank">{{ $p->salesOrder->nomor_so }}</a>
                        <span class="pcard-amount">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="pcard-customer">{{ $p->salesOrder->customer->nama_toko }}</div>
                    <div class="pcard-meta">
                        <span><i class="bi bi-person"></i>{{ $p->pengaju->name }}</span>
                        <span><i class="bi bi-credit-card"></i>{{ ucfirst($p->metode_pembayaran) }}</span>
                        <span><i class="bi bi-paperclip"></i>@if($p->bukti_transfer)<a href="{{ Storage::url($p->bukti_transfer) }}" target="_blank">Lihat bukti</a>@else Tanpa bukti @endif</span>
                    </div>
                    <div class="pcard-actions">
                        <a href="{{ route('payments.cetak-kwitansi', $p) }}" class="btn-detail" target="_blank"><i class="bi bi-receipt"></i> Kwitansi</a>
                        <form method="POST" action="{{ route('payments.konfirmasi', $p) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="aksi" value="konfirmasi">
                            <button type="submit" class="btn btn-sm btn-success">Konfirmasi</button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#tolak{{ $p->id }}">Tolak</button>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th class="table-row-number">No.</th><th>Nomor SO</th><th>Pelanggan</th><th>Diajukan Oleh</th><th class="text-end">Nominal</th><th>Metode</th><th>Bukti</th><th class="text-end">Aksi</th></tr>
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
                                    <a href="{{ route('payments.cetak-kwitansi', $p) }}" class="btn-detail" target="_blank"><i class="bi bi-receipt"></i> Kwitansi</a>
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
                        <p class="text-muted small">{{ $p->salesOrder->nomor_so }} — Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }} ({{ ucfirst($p->metode_pembayaran) }})</p>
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

    {{-- pencarian nama pelanggan --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('piutang.index') }}" id="filter-form">
            <label class="filter-label">Pencarian</label>
            <div class="input-group" style="max-width:400px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama pelanggan..." class="form-control border-start-0 border-end-0">
                <button type="submit" class="btn text-white" style="background:#1f638b;">Cari</button>
            </div>
        </form>
    </div>

    {{-- daftar piutang aktif; tombol "Lihat SO" hanya untuk Owner atau petugas yang memegang SO --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3"><h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Piutang Aktif</h5></div>
        <div class="card-body pc-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @forelse($receivables as $r)
                @php $bisaLihatSO = $isOwner || $r->salesOrder->assigned_to === auth()->id(); @endphp
                <div class="pcard">
                    <div class="pcard-head">
                        <span class="so-tag">{{ $r->salesOrder->nomor_so }}</span>
                        <span class="status-chip {{ $warnaStatus[$r->status_piutang] }}"><span class="dot"></span>{{ ucfirst(str_replace('_',' ',$r->status_piutang)) }}</span>
                    </div>
                    <div class="pcard-customer">{{ $r->customer->nama_toko }}</div>
                    <div class="pcard-grid">
                        <div>
                            <div class="pcard-label">Saldo Awal</div>
                            <div class="pcard-value">Rp{{ number_format($r->saldo_awal, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div class="pcard-label">Sisa</div>
                            <div class="pcard-value sisa">Rp{{ number_format($r->saldo_sisa, 0, ',', '.') }}</div>
                        </div>
                    </div>
                    @if($bisaLihatSO)
                    <div class="pcard-actions">
                        <a href="{{ route('sales-order.show', $r->salesOrder) }}" class="btn-detail"><i class="bi bi-cash-coin"></i> Lihat SO</a>
                    </div>
                    @endif
                </div>
                @empty
                <div class="text-center text-muted small py-4">Tidak ada piutang aktif.</div>
                @endforelse
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th class="table-row-number">No.</th><th>Nomor SO</th><th>Pelanggan</th><th class="text-end">Saldo Awal</th><th class="text-end">Sisa</th><th>Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($receivables as $r)
                        @php $bisaLihatSO = $isOwner || $r->salesOrder->assigned_to === auth()->id(); @endphp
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
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">Menampilkan {{ $receivables->firstItem() ?? 0 }}-{{ $receivables->lastItem() ?? 0 }} dari {{ $receivables->total() }} piutang</span>
                {{ $receivables->links() }}
            </div>
        </div>
    </div>

    {{-- riwayat pembayaran yang sudah dikonfirmasi (bisa cetak kwitansi) --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3"><h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Pembayaran Terkonfirmasi</h5></div>
        <div class="card-body pc-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @forelse($riwayatKonfirmasi as $p)
                <div class="pcard">
                    <div class="pcard-head">
                        <span class="so-tag">{{ $p->salesOrder->nomor_so }}</span>
                        <span class="pcard-amount">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="pcard-customer">{{ $p->salesOrder->customer->nama_toko }}</div>
                    <div class="pcard-meta">
                        <span><i class="bi bi-person"></i>{{ $p->pengaju->name }}</span>
                        <span><i class="bi bi-credit-card"></i>{{ ucfirst($p->metode_pembayaran) }}</span>
                        <span><i class="bi bi-paperclip"></i>@if($p->bukti_transfer)<a href="{{ Storage::url($p->bukti_transfer) }}" target="_blank">Lihat bukti</a>@else Tanpa bukti @endif</span>
                    </div>
                    <div class="pcard-meta">
                        <span><i class="bi bi-check-circle"></i>{{ $p->pengonfirmasi->name }} &middot; {{ $p->tanggal_konfirmasi->format('d M Y H:i') }}</span>
                    </div>
                    <div class="pcard-actions">
                        <a href="{{ route('payments.cetak-kwitansi', $p) }}" class="btn-detail" target="_blank"><i class="bi bi-receipt"></i> Kwitansi</a>
                    </div>
                </div>
                @empty
                <div class="text-center text-muted small py-4">Belum ada pembayaran yang dikonfirmasi.</div>
                @endforelse
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th class="table-row-number">No.</th><th>Nomor SO</th><th>Pelanggan</th><th>Diajukan Oleh</th><th class="text-end">Nominal</th><th>Metode</th><th>Bukti</th><th>Dikonfirmasi Oleh</th><th>Tanggal Konfirmasi</th><th class="text-end">Aksi</th></tr>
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
                            <td class="text-end"><a href="{{ route('payments.cetak-kwitansi', $p) }}" class="btn-detail" target="_blank"><i class="bi bi-receipt"></i> Kwitansi</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="10" class="text-center text-muted py-5">Belum ada pembayaran yang dikonfirmasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">Menampilkan {{ $riwayatKonfirmasi->firstItem() ?? 0 }}-{{ $riwayatKonfirmasi->lastItem() ?? 0 }} dari {{ $riwayatKonfirmasi->total() }} pembayaran</span>
                {{ $riwayatKonfirmasi->links() }}
            </div>
        </div>
    </div>

    {{-- Owner: riwayat pembayaran yang ditolak beserta alasannya --}}
    @if($isOwner)
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3"><h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Pembayaran Ditolak</h5></div>
        <div class="card-body pc-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @forelse($riwayatDitolak as $p)
                <div class="pcard">
                    <div class="pcard-head">
                        <span class="so-tag">{{ $p->salesOrder->nomor_so }}</span>
                        <span class="pcard-amount">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="pcard-customer">{{ $p->salesOrder->customer->nama_toko }}</div>
                    <div class="pcard-meta">
                        <span><i class="bi bi-person"></i>{{ $p->pengaju->name }}</span>
                        <span><i class="bi bi-credit-card"></i>{{ ucfirst($p->metode_pembayaran) }}</span>
                    </div>
                    <div class="pcard-note"><b>Alasan Ditolak</b>{{ $p->catatan ?? '-' }}</div>
                    <div class="pcard-meta">
                        <span><i class="bi bi-x-circle"></i>{{ $p->pengonfirmasi->name ?? '-' }} &middot; {{ $p->tanggal_konfirmasi?->format('d M Y H:i') ?? '-' }}</span>
                    </div>
                </div>
                @empty
                <div class="text-center text-muted small py-4">Belum ada pembayaran yang ditolak.</div>
                @endforelse
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th class="table-row-number">No.</th><th>Nomor SO</th><th>Pelanggan</th><th>Diajukan Oleh</th><th class="text-end">Nominal</th><th>Metode</th><th>Alasan Ditolak</th><th>Ditolak Oleh</th><th>Tanggal</th></tr>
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

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">Menampilkan {{ $riwayatDitolak->firstItem() ?? 0 }}-{{ $riwayatDitolak->lastItem() ?? 0 }} dari {{ $riwayatDitolak->total() }} pembayaran</span>
                {{ $riwayatDitolak->links() }}
            </div>
        </div>
    </div>
    @endif

    {{-- Owner: riwayat pembatalan pembayaran untuk audit kesalahan konfirmasi --}}
    @if($isOwner)
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3"><h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Pembatalan Pembayaran</h5></div>
        <div class="card-body pc-body">
            <div class="d-md-none">
                @forelse($riwayatDibatalkan as $p)
                <div class="pcard">
                    <div class="pcard-head">
                        <a href="{{ route('sales-order.show', $p->salesOrder) }}" class="so-tag" target="_blank">{{ $p->salesOrder->nomor_so }}</a>
                        <span class="pcard-amount">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="pcard-customer">{{ $p->salesOrder->customer->nama_toko }}</div>
                    <div class="pcard-meta">
                        <span><i class="bi bi-person"></i>{{ $p->pengaju->name }}</span>
                        <span><i class="bi bi-x-circle"></i>{{ $p->pembatalOleh->name ?? '-' }} &middot; {{ $p->tanggal_dibatalkan?->format('d M Y H:i') ?? '-' }}</span>
                    </div>
                    <div class="pcard-note"><b>Alasan Pembatalan</b>{{ $p->alasan_pembatalan }}</div>
                </div>
                @empty
                <div class="text-center text-muted small py-4">Belum ada pembayaran yang dibatalkan.</div>
                @endforelse
            </div>

            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th class="table-row-number">No.</th><th>Nomor SO</th><th>Pelanggan</th><th>Diajukan Oleh</th><th class="text-end">Nominal</th><th>Alasan Pembatalan</th><th>Dibatalkan Oleh</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatDibatalkan as $p)
                        <tr>
                            <td class="table-row-number">{{ $riwayatDibatalkan->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('sales-order.show', $p->salesOrder) }}" class="so-tag" target="_blank">{{ $p->salesOrder->nomor_so }}</a></td>
                            <td>{{ $p->salesOrder->customer->nama_toko }}</td>
                            <td>{{ $p->pengaju->name }}</td>
                            <td class="text-end fw-semibold">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}</td>
                            <td class="text-danger small">{{ $p->alasan_pembatalan }}</td>
                            <td>{{ $p->pembatalOleh->name ?? '-' }}</td>
                            <td>{{ $p->tanggal_dibatalkan?->format('d M Y H:i') ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Belum ada pembayaran yang dibatalkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">Menampilkan {{ $riwayatDibatalkan->firstItem() ?? 0 }}-{{ $riwayatDibatalkan->lastItem() ?? 0 }} dari {{ $riwayatDibatalkan->total() }} pembayaran</span>
                {{ $riwayatDibatalkan->links() }}
            </div>
        </div>
    </div>
    @endif
</x-app-layout>