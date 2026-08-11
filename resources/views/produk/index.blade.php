<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-box-seam"
            title="Kelola Produk"
            description="Kelola data produk Bintang Frozen, termasuk kategori, satuan, dan harga jual." />
    </x-slot>

    @include('layouts.partials.alert')

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
    .kategori-tag{display:inline-block;font-size:12px;font-weight:600;color:#1f638b;background:#EAF3F8;padding:3px 10px;border-radius:999px;white-space:nowrap}

    .margin-tag{display:inline-block;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;margin-left:6px;white-space:nowrap}
    .margin-positif{background:#E7F6EC;color:#15803D}
    .margin-negatif{background:#FDECEC;color:#B91C1C}

    .stok-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;background:#FDECEC;color:#B91C1C}
    .stok-chip .dot{width:6px;height:6px;border-radius:50%;background:#DC2626}

    .btn-icon{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:1px solid #E2EBF3;background:#fff;transition:all .15s ease}
    .btn-icon-edit{color:#1f638b}
    .btn-icon-edit:hover{background:#1f638b;color:#fff;border-color:#1f638b}
    .btn-icon-delete{color:#DC2626}
    .btn-icon-delete:hover{background:#DC2626;color:#fff;border-color:#DC2626}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    </style>

    <div class="filter-card">
        <form method="GET" action="{{ route('produk.index') }}" id="filter-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="filter-label">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="cari" value="{{ request('cari') }}"
                               placeholder="Cari nama atau kode produk..." class="form-control border-start-0 border-end-0">
                        <button type="submit" class="btn text-white" style="background:#1f638b;">Cari</button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="filter-label">Kategori</label>
                    <select name="kategori" id="kategori-filter" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach($daftarKategori as $kat)
                            <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Produk</h5>
            <a href="{{ route('produk.create') }}" class="btn text-white" style="background:#1f638b;">
                <i class="bi bi-plus-lg"></i> Tambah Produk
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Satuan</th>
                            <th>Harga Beli Terakhir</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($produk as $p)
                        @php
                            $hargaBeli = $hargaBeliTerakhir[$p->id] ?? null;
                            $marginPersen = $hargaBeli ? round(($p->harga_default - $hargaBeli) / $p->harga_default * 100) : null;
                        @endphp
                        <tr>
                            <td class="table-row-number">{{ $produk->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $p->nama_tampil }}</td>
                            <td><span class="kategori-tag">{{ $p->kategori }}</span></td>
                            <td>{{ ucfirst($p->satuan) }}</td>
                            <td>
                                @if($hargaBeli)
                                    Rp {{ number_format($hargaBeli, 0, ',', '.') }}
                                @else
                                    <span class="text-muted small">Belum pernah dibeli</span>
                                @endif
                            </td>
                            <td>
                                Rp {{ number_format($p->harga_default, 0, ',', '.') }}
                                @if($marginPersen !== null)
                                    <span class="margin-tag {{ $marginPersen >= 0 ? 'margin-positif' : 'margin-negatif' }}">
                                        {{ $marginPersen >= 0 ? '+' : '' }}{{ $marginPersen }}%
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($p->stok == 0)
                                    <span class="stok-chip"><span class="dot"></span>Habis</span>
                                @else
                                    {{ $p->stok }} {{ $p->satuan }}
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="{{ route('produk.edit', $p) }}" class="btn-icon btn-icon-edit" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <button type="button" class="btn-icon btn-icon-delete" data-bs-toggle="modal" data-bs-target="#hapusModal{{ $p->id }}" title="Hapus"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Produk tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $produk->firstItem() ?? 0 }}-{{ $produk->lastItem() ?? 0 }} dari {{ $produk->total() }} produk
                </span>
                {{ $produk->links() }}
            </div>
        </div>
    </div>

    @foreach($produk as $p)
    <div class="modal fade" id="hapusModal{{ $p->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('produk.destroy', $p) }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Produk</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        Yakin ingin menghapus <strong>{{ $p->nama_produk }}</strong>? Kalau produk ini punya riwayat transaksi, penghapusan akan ditolak sistem.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('kategori-filter'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        document.getElementById('kategori-filter').addEventListener('change', () => {
            document.getElementById('filter-form').submit();
        });
    </script>
</x-app-layout>