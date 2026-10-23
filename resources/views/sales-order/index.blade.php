<x-app-layout>
    <x-slot name="header">
        <x-page-header icon="bi-cart-check" title="Sales Order" description="Daftar pesanan penjualan pelanggan." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
        .table-modern{border-collapse:separate;border-spacing:0}
        .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:13px 14px;white-space:nowrap}
        .table-modern thead th:first-child{border-top-left-radius:10px}
        .table-modern thead th:last-child{border-top-right-radius:10px}
        .table-modern tbody td{padding:14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
        .table-modern tbody tr:last-child td{border-bottom:none}
        .table-modern tbody tr:hover td{background:#F7FBFD}

        .so-tag{display:inline-block;font-family:'SFMono-Regular',Consolas,monospace;font-size:12.5px;color:#1f638b;background:#EAF3F8;padding:3px 8px;border-radius:6px;font-weight:600}

        .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
        .status-chip .dot{width:6px;height:6px;border-radius:50%}

        .status-chip-menunggu{background:#FEF3E2;color:#B45309} .status-chip-menunggu .dot{background:#D97706}
        .status-chip-diproses{background:#E8F0FE;color:#1D4ED8} .status-chip-diproses .dot{background:#2563EB}
        .status-chip-diterima{background:#F3E8FF;color:#7C3AED} .status-chip-diterima .dot{background:#9333EA}
        .status-chip-selesai{background:#E7F6EC;color:#15803D} .status-chip-selesai .dot{background:#16A34A}
        .status-chip-dibatalkan{background:#F1F5F9;color:#475569} .status-chip-dibatalkan .dot{background:#94A3B8}

        .status-chip-belum_lunas{background:#FDECEC;color:#B91C1C} .status-chip-belum_lunas .dot{background:#DC2626}
        .status-chip-sebagian{background:#FEF3E2;color:#B45309} .status-chip-sebagian .dot{background:#D97706}
        .status-chip-lunas{background:#E7F6EC;color:#15803D} .status-chip-lunas .dot{background:#16A34A}

        .btn-detail{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:13px;font-weight:600;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:8px;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
        .btn-detail:hover{background:#1f638b;color:#fff;border-color:#1f638b}

        /* kartu sales order untuk tampilan HP (< 768px), menggantikan tabel */
        .so-card{border:1px solid #E2EBF3;border-radius:12px;padding:12px 14px;background:#fff;margin-bottom:10px}
        .so-card:last-child{margin-bottom:0}
        .so-card-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}
        .so-card-customer{font-weight:700;color:#0D3D5E;font-size:15px;line-height:1.3;margin-bottom:6px}
        .so-card-meta{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:12.5px;color:#6B7280}
        .so-card-meta i{color:#1f638b;margin-right:4px}
        .so-card-bayar{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:10px;padding-top:10px;border-top:1px dashed #E2EBF3}
        .so-card-total{font-weight:700;color:#1f638b;font-size:15px}
        .so-card .status-chip{font-size:12px;padding:3px 9px}
        .so-card .btn-detail{width:100%;justify-content:center;padding:7px 12px;margin-top:10px}

        @media (max-width:575.98px){
            .so-head{padding-left:14px;padding-right:14px}
            .so-title{font-size:16px}
            .so-add{font-size:13px;padding:6px 12px;white-space:nowrap}
            .so-body{padding:12px}
        }
    </style>

    {{-- filter: pelanggan, status SO (SO dibatalkan hanya terlihat Owner), rentang tanggal pengiriman --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('sales-order.index') }}" id="filter-form">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="filter-label">Cari / Pilih Pelanggan</label>
                    <select name="customer_id" id="customer-filter" class="form-select">
                        <option value="">Semua Pelanggan</option>
                        @foreach($daftarPelanggan as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->nama_toko }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="filter-label">Status SO</label>
                    <select name="status_so" id="status-filter" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="menunggu" {{ request('status_so') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                        <option value="diproses" {{ request('status_so') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                        <option value="diterima" {{ request('status_so') === 'diterima' ? 'selected' : '' }}>Diterima</option>
                        <option value="selesai" {{ request('status_so') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        @if(auth()->user()->role === 'owner')
                            <option value="dibatalkan" {{ request('status_so') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                        @endif
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="filter-label">Dari Tanggal Pengiriman</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-6 col-md-3">
                    <label class="filter-label">Sampai Tanggal Pengiriman</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
            </div>
        </form>
    </div>

    {{-- tabel SO + pagination; tombol buat SO hanya untuk yang punya izin buat_so --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2 border-0 pt-3 so-head">
            <h5 class="fw-bold mb-0 so-title" style="color:#0D3D5E;">Daftar Sales Order</h5>
            @if(auth()->user()->punyaIzin('buat_so'))
            <a href="{{ route('sales-order.create') }}" class="btn text-white so-add" style="background:#1f638b;" aria-label="Buat Sales Order">
                <i class="bi bi-plus-lg"></i>
                <span class="d-none d-sm-inline">Buat Sales Order</span><span class="d-sm-none">Buat SO</span>
            </a>
            @endif
        </div>
        <div class="card-body so-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @forelse($salesOrders as $so)
                <div class="so-card">
                    <div class="so-card-head">
                        <span class="so-tag">{{ $so->nomor_so }}</span>
                        <span class="status-chip status-chip-{{ $so->status_so }}"><span class="dot"></span>{{ ucfirst($so->status_so) }}</span>
                    </div>
                    <div class="so-card-customer">{{ $so->customer->nama_toko }}</div>
                    <div class="so-card-meta">
                        <span><i class="bi bi-truck"></i>{{ $so->tanggal_pengiriman->format('d M Y') }}</span>
                        <span><i class="bi bi-person"></i>{{ $so->staf->name }}</span>
                    </div>
                    <div class="so-card-bayar">
                        <span class="status-chip status-chip-{{ $so->status_bayar }}"><span class="dot"></span>{{ ucfirst(str_replace('_',' ',$so->status_bayar)) }}</span>
                        <span class="so-card-total">Rp{{ number_format($so->total_harga, 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('sales-order.show', $so) }}" class="btn-detail"><i class="bi bi-eye"></i> Detail</a>
                </div>
                @empty
                <div class="text-center text-muted small py-4">Belum ada sales order.</div>
                @endforelse
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr><th class="table-row-number">No.</th><th>Nomor SO</th><th>Pelanggan</th><th>Petugas</th><th>Tgl Pengiriman</th><th>Status</th><th>Pembayaran</th><th class="text-end">Total</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($salesOrders as $so)
                        <tr>
                            <td class="table-row-number">{{ $salesOrders->firstItem() + $loop->index }}</td>
                            <td><span class="so-tag">{{ $so->nomor_so }}</span></td>
                            <td>{{ $so->customer->nama_toko }}</td>
                            <td>{{ $so->staf->name }}</td>
                            <td>{{ $so->tanggal_pengiriman->format('d M Y') }}</td>
                            <td><span class="status-chip status-chip-{{ $so->status_so }}"><span class="dot"></span>{{ ucfirst($so->status_so) }}</span></td>
                            <td><span class="status-chip status-chip-{{ $so->status_bayar }}"><span class="dot"></span>{{ ucfirst(str_replace('_',' ',$so->status_bayar)) }}</span></td>
                            <td class="text-end fw-semibold" style="color:#1f638b;">Rp{{ number_format($so->total_harga, 0, ',', '.') }}</td>
                            <td class="text-end"><a href="{{ route('sales-order.show', $so) }}" class="btn-detail"><i class="bi bi-eye"></i> Detail</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">Belum ada sales order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">Menampilkan {{ $salesOrders->firstItem() ?? 0 }}-{{ $salesOrders->lastItem() ?? 0 }} dari {{ $salesOrders->total() }} sales order</span>
                {{ $salesOrders->links() }}
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        // dropdown Choices.js (dengan/tanpa pencarian); form filter otomatis submit saat pilihan berubah
        const buatFilter = (id, cari) => {
            const el = document.getElementById(id);
            new Choices(el, { searchEnabled: cari, itemSelectText: '', shouldSort: false, placeholder: true });
            el.addEventListener('change', () => document.getElementById('filter-form').submit());
        };
        buatFilter('customer-filter', true);
        buatFilter('status-filter', false);
    </script>
</x-app-layout>