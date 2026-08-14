<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-clipboard-data"
            title="Monitoring Stok"
            description="Pantau ketersediaan stok produk Bintang Frozen." />
    </x-slot>

    <style>
        .table-modern {
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-modern thead th {
            background: #EAF3F8;
            color: #1f638b;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 1px solid #CFE3EE;
            padding: 13px 14px;
            white-space: nowrap;
        }
        .table-modern thead th:first-child { border-top-left-radius: 10px; }
        .table-modern thead th:last-child { border-top-right-radius: 10px; }
        .table-modern tbody td {
            padding: 14px;
            border-bottom: 1px solid #F0F2F5;
            color: #1f2937;
            font-size: 14px;
            vertical-align: middle;
        }
        .table-modern tbody tr:last-child td { border-bottom: none; }
        .table-modern tbody tr:hover td { background: #F7FBFD; }

        .kategori-tag {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            color: #1f638b;
            background: #EAF3F8;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .stok-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            background: #FDECEC;
            color: #B91C1C;
        }
        .stok-chip .dot { width: 6px; height: 6px; border-radius: 50%; background: #DC2626; }
    </style>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="stat-value">{{ $totalProduk }}</div>
                    <div class="stat-label">Total Produk</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-boxes"></i></div>
                <div>
                    <div class="stat-value">{{ number_format($totalStok, 0, ',', '.') }}</div>
                    <div class="stat-label">Total Stok (gabungan satuan)</div>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-card">
        <form method="GET" action="{{ route('monitoring-stok.index') }}" id="filter-form">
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
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Stok Produk</h5>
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
                            <th>Stok Saat Ini</th>
                            <th>Harga Jual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($produk as $p)
                        <tr>
                            <td class="table-row-number">{{ $produk->firstItem() + $loop->index }}</td>
                            <td>{{ $p->nama_tampil }}</td>
                            <td><span class="kategori-tag">{{ $p->kategori }}</span></td>
                            <td>{{ ucfirst($p->satuan) }}</td>
                            <td>
                                @if($p->stok == 0)
                                    <span class="stok-chip"><span class="dot"></span>Habis</span>
                                @else
                                    <span class="fw-semibold">{{ $p->stok }} {{ $p->satuan }}</span>
                                @endif
                            </td>
                            <td>Rp {{ number_format($p->harga_default, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Produk tidak ditemukan.</td></tr>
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

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <script>
        new Choices(document.getElementById('kategori-filter'), {
            searchEnabled: true,
            itemSelectText: '',
            shouldSort: false,
            placeholder: true,
        });

        document.getElementById('kategori-filter').addEventListener('change', () => {
            document.getElementById('filter-form').submit();
        });
    </script>
</x-app-layout>