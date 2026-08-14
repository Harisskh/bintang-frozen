<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-sliders"
            title="Penyesuaian Stok"
            description="Riwayat koreksi stok manual (barang rusak, keperluan toko, atau koreksi selisih)." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .jenis-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .jenis-chip .dot{width:6px;height:6px;border-radius:50%}
    .jenis-chip-kurang{background:#FDECEC;color:#B91C1C} .jenis-chip-kurang .dot{background:#DC2626}
    .jenis-chip-tambah{background:#E7F6EC;color:#15803D} .jenis-chip-tambah .dot{background:#16A34A}

    .kategori-tag{display:inline-block;font-size:12px;font-weight:600;color:#475569;background:#F1F5F9;padding:3px 10px;border-radius:999px;white-space:nowrap}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    </style>

    <div class="filter-card">
        <form method="GET" action="{{ route('penyesuaian-stok.index') }}" id="filter-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="filter-label">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="cari" value="{{ request('cari') }}"
                               placeholder="Cari nama produk..." class="form-control border-start-0 border-end-0">
                        <button type="submit" class="btn text-white" style="background:#1f638b;">Cari</button>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="filter-label">Dari Tanggal</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Penyesuaian Stok</h5>
            <a href="{{ route('penyesuaian-stok.create') }}" class="btn text-white" style="background:#1f638b;">
                <i class="bi bi-plus-lg"></i> Buat Penyesuaian
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Tanggal</th>
                            <th>Produk</th>
                            <th>Jenis</th>
                            <th>Perubahan</th>
                            <th>Kategori Alasan</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penyesuaian as $p)
                        <tr>
                            <td class="table-row-number">{{ $penyesuaian->firstItem() + $loop->index }}</td>
                            <td>{{ $p->tanggal_penyesuaian->format('d M Y') }}</td>
                            <td>{{ $p->product->nama_tampil }}</td>
                            <td>
                                @if($p->jenis_penyesuaian === 'pengurangan')
                                    <span class="jenis-chip jenis-chip-kurang"><span class="dot"></span>Pengurangan</span>
                                @else
                                    <span class="jenis-chip jenis-chip-tambah"><span class="dot"></span>Penambahan</span>
                                @endif
                            </td>
                            <td class="fw-semibold" style="color:{{ $p->jenis_penyesuaian === 'pengurangan' ? '#B91C1C' : '#15803D' }};">
                                {{ $p->jenis_penyesuaian === 'pengurangan' ? '-' : '+' }}{{ $p->jumlah }} {{ $p->product->satuan }}
                            </td>
                            <td><span class="kategori-tag">{{ \App\Models\StockAdjustment::labelKategori($p->kategori_alasan) }}</span></td>
                            <td class="text-muted small">{{ $p->alasan_penyesuaian }}</td>
                            <td>{{ $p->user->name }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Belum ada riwayat penyesuaian stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $penyesuaian->firstItem() ?? 0 }}-{{ $penyesuaian->lastItem() ?? 0 }} dari {{ $penyesuaian->total() }} transaksi
                </span>
                {{ $penyesuaian->links() }}
            </div>
        </div>
    </div>
</x-app-layout>