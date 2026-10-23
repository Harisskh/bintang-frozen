<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-box-arrow-in-down"
            title="Barang Masuk"
            description="Riwayat pengajuan penerimaan barang dari supplier, menunggu konfirmasi Owner sebelum stok diperbarui." />
    </x-slot>

    @include('layouts.partials.alert')

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
        .pending-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; margin-bottom: 8px; border-radius: 10px; background: #FEF3E2; }
        .pending-item:last-child { margin-bottom: 0; }

        .table-riwayat { border-collapse: separate; border-spacing: 0; }
        .table-riwayat thead th { background: #EAF3F8; color: #1f638b; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #CFE3EE; padding: 13px 14px; white-space: nowrap; }
        .table-riwayat thead th:first-child { border-top-left-radius: 10px; }
        .table-riwayat thead th:last-child { border-top-right-radius: 10px; }
        .table-riwayat tbody td { padding: 14px; border-bottom: 1px solid #F0F2F5; color: #1f2937; font-size: 14px; vertical-align: middle; }
        .table-riwayat tbody tr:last-child td { border-bottom: none; }
        .table-riwayat tbody tr:hover td { background: #F7FBFD; }

        .bm-tag { display: inline-block; font-family: 'SFMono-Regular', Consolas, monospace; font-size: 12.5px; color: #1f638b; background: #EAF3F8; padding: 3px 8px; border-radius: 6px; font-weight: 600; }

        .status-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; }
        .status-chip .dot { width: 6px; height: 6px; border-radius: 50%; }
        .status-chip-menunggu { background: #FEF3E2; color: #B45309; }
        .status-chip-menunggu .dot { background: #D97706; }
        .status-chip-dikonfirmasi { background: #E7F6EC; color: #15803D; }
        .status-chip-dikonfirmasi .dot { background: #16A34A; }
        .status-chip-ditolak { background: #FDECEC; color: #B91C1C; }
        .status-chip-ditolak .dot { background: #DC2626; }

        .btn-detail { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; font-size: 13px; font-weight: 600; color: #1f638b; background: #EAF3F8; border: 1px solid #CFE3EE; border-radius: 8px; text-decoration: none; transition: background .15s ease, color .15s ease, border-color .15s ease; }
        .btn-detail:hover { background: #1f638b; color: #fff; border-color: #1f638b; }

        /* kartu riwayat untuk tampilan HP (< 768px), menggantikan tabel */
        .bm-card { border: 1px solid #E2EBF3; border-radius: 12px; padding: 12px 14px; background: #fff; margin-bottom: 10px; }
        .bm-card:last-child { margin-bottom: 0; }
        .bm-card-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; }
        .bm-card-supplier { font-weight: 700; color: #0D3D5E; font-size: 15px; line-height: 1.3; margin-bottom: 6px; }
        .bm-card-meta { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 12.5px; color: #6B7280; }
        .bm-card-meta i { color: #1f638b; margin-right: 4px; }
        .bm-card-foot { margin-top: 10px; padding-top: 10px; border-top: 1px solid #F0F2F5; }
        .bm-card .status-chip { font-size: 12px; padding: 3px 9px; }
        .bm-card .btn-detail { width: 100%; justify-content: center; padding: 7px 12px; }

        @media (max-width: 575.98px) {
            .bm-head { padding-left: 14px; padding-right: 14px; }
            .bm-title { font-size: 16px; }
            .bm-add { font-size: 13px; padding: 6px 12px; white-space: nowrap; }
            .bm-body { padding: 12px; }
            .pending-item { flex-wrap: wrap; gap: 8px; }
        }
    </style>

    {{-- daftar pengajuan yang menunggu konfirmasi (khusus Owner) --}}
    @if(auth()->user()->role === 'owner' && $pendingStockIns->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Menunggu Konfirmasi</h5>
        </div>
        <div class="card-body">
            @foreach($pendingStockIns as $stockIn)
            <div class="pending-item">
                <div>
                    <div class="fw-semibold small">{{ $stockIn->nomor_bm }} &middot; {{ $stockIn->supplier->nama_supplier }} &middot; {{ $stockIn->tanggal_masuk->format('d M Y') }}</div>
                    <div class="text-muted" style="font-size:11px;">Diajukan oleh {{ $stockIn->user->name }} &middot; {{ $stockIn->items_count }} jenis produk</div>
                </div>
                <a href="{{ route('barang-masuk.show', $stockIn) }}" class="btn btn-sm text-white" style="background:#1f638b;">Lihat Detail</a>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- filter: supplier dan rentang tanggal --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('barang-masuk.index') }}" id="filter-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="filter-label">Cari / Pilih Supplier</label>
                    <select name="supplier_id" id="supplier-filter" class="form-select">
                        <option value="">Semua Supplier</option>
                        @foreach($daftarSupplier as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->nama_supplier }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="filter-label">Dari Tanggal</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-6 col-md-3">
                    <label class="filter-label">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
            </div>
        </form>
    </div>

    {{-- tabel riwayat barang masuk --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2 border-0 pt-3 bm-head">
            <h5 class="fw-bold mb-0 bm-title" style="color:#0D3D5E;">Riwayat Barang Masuk</h5>
            @if(auth()->user()->role === 'staf_gudang')
            <a href="{{ route('barang-masuk.create') }}" class="btn text-white bm-add" style="background:#1f638b;" aria-label="Catat Barang Masuk">
                <i class="bi bi-plus-lg"></i>
                <span class="d-none d-sm-inline">Catat Barang Masuk</span><span class="d-sm-none">Catat</span>
            </a>
            @endif
        </div>
        <div class="card-body bm-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @forelse($stockIns as $s)
                @php $status = in_array($s->status_konfirmasi, ['dikonfirmasi', 'ditolak']) ? $s->status_konfirmasi : 'menunggu'; @endphp
                <div class="bm-card">
                    <div class="bm-card-head">
                        <span class="bm-tag">{{ $s->nomor_bm }}</span>
                        <span class="status-chip status-chip-{{ $status }}"><span class="dot"></span>{{ ucfirst($status) }}</span>
                    </div>
                    <div class="bm-card-supplier">{{ $s->supplier->nama_supplier }}</div>
                    <div class="bm-card-meta">
                        <span><i class="bi bi-calendar3"></i>{{ $s->tanggal_masuk->format('d M Y') }}</span>
                        <span><i class="bi bi-person"></i>{{ $s->user->name }}</span>
                        <span><i class="bi bi-box-seam"></i>{{ $s->items_count }} jenis</span>
                    </div>
                    <div class="bm-card-foot">
                        <a href="{{ route('barang-masuk.show', $s) }}" class="btn-detail"><i class="bi bi-eye"></i> Detail</a>
                    </div>
                </div>
                @empty
                <div class="text-center text-muted small py-4">Belum ada riwayat barang masuk. Ketuk "Catat" untuk menambahkan yang pertama.</div>
                @endforelse
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-riwayat align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>No. Barang Masuk</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Dicatat Oleh</th>
                            <th>Jenis Produk</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stockIns as $s)
                        @php $status = in_array($s->status_konfirmasi, ['dikonfirmasi', 'ditolak']) ? $s->status_konfirmasi : 'menunggu'; @endphp
                        <tr>
                            <td class="table-row-number">{{ $stockIns->firstItem() + $loop->index }}</td>
                            <td><span class="bm-tag">{{ $s->nomor_bm }}</span></td>
                            <td>{{ $s->tanggal_masuk->format('d M Y') }}</td>
                            <td>{{ $s->supplier->nama_supplier }}</td>
                            <td>{{ $s->user->name }}</td>
                            <td class="text-muted">{{ $s->items_count }} jenis</td>
                            <td><span class="status-chip status-chip-{{ $status }}"><span class="dot"></span>{{ ucfirst($status) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('barang-masuk.show', $s) }}" class="btn-detail"><i class="bi bi-eye"></i> Detail</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Belum ada riwayat barang masuk. Klik "Catat Barang Masuk" untuk menambahkan yang pertama.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $stockIns->firstItem() ?? 0 }}-{{ $stockIns->lastItem() ?? 0 }} dari {{ $stockIns->total() }} transaksi
                </span>
                {{ $stockIns->links() }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('supplier-filter'), {
            searchEnabled: true,
            itemSelectText: '',
            shouldSort: false,
            placeholder: true,
            placeholderValue: 'Ketik atau pilih supplier...',
        });

        // filter langsung dikirim saat supplier dipilih
        document.getElementById('supplier-filter').addEventListener('change', () => {
            document.getElementById('filter-form').submit();
        });
    </script>
</x-app-layout>