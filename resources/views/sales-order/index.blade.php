<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-cart-check"
            title="Sales Order"
            description="Daftar pesanan penjualan pelanggan." />
    </x-slot>

    @include('layouts.partials.alert')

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

        .so-tag {
            display: inline-block;
            font-family: 'SFMono-Regular', Consolas, monospace;
            font-size: 12.5px;
            color: #1f638b;
            background: #EAF3F8;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 600;
        }

        .status-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .status-chip .dot { width: 6px; height: 6px; border-radius: 50%; }

        .status-chip-menunggu { background: #FEF3E2; color: #B45309; }
        .status-chip-menunggu .dot { background: #D97706; }
        .status-chip-diproses { background: #E8F0FE; color: #1D4ED8; }
        .status-chip-diproses .dot { background: #2563EB; }
        .status-chip-selesai { background: #E7F6EC; color: #15803D; }
        .status-chip-dibatalkan{background:#F1F5F9;color:#475569} .status-chip-dibatalkan .dot{background:#94A3B8}
        .status-chip-selesai .dot { background: #16A34A; }

        .status-chip-belum_lunas { background: #FDECEC; color: #B91C1C; }
        .status-chip-belum_lunas .dot { background: #DC2626; }
        .status-chip-sebagian { background: #FEF3E2; color: #B45309; }
        .status-chip-sebagian .dot { background: #D97706; }
        .status-chip-lunas { background: #E7F6EC; color: #15803D; }
        .status-chip-lunas .dot { background: #16A34A; }

        .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            font-size: 13px;
            font-weight: 600;
            color: #1f638b;
            background: #EAF3F8;
            border: 1px solid #CFE3EE;
            border-radius: 8px;
            text-decoration: none;
            transition: background .15s ease, color .15s ease, border-color .15s ease;
        }
        .btn-detail:hover {
            background: #1f638b;
            color: #fff;
            border-color: #1f638b;
        }
    </style>

    <div class="filter-card">
        <form method="GET" action="{{ route('sales-order.index') }}" id="filter-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="filter-label">Cari / Pilih Pelanggan</label>
                    <select name="customer_id" id="customer-filter" class="form-select">
                        <option value="">Semua Pelanggan</option>
                        @foreach($daftarPelanggan as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->nama_toko }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="filter-label">Dari Tanggal Pengiriman</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-md-3">
                    <label class="filter-label">Sampai Tanggal Pengiriman</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Sales Order</h5>
            @if(auth()->user()->punyaIzin('buat_so'))
            <a href="{{ route('sales-order.create') }}" class="btn text-white" style="background:#1f638b;">
                <i class="bi bi-plus-lg"></i> Buat Sales Order
            </a>
            @endif
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nomor SO</th>
                            <th>Pelanggan</th>
                            <th>Petugas</th>
                            <th>Tgl Pengiriman</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($salesOrders as $so)
                        <tr>
                            <td class="table-row-number">{{ $salesOrders->firstItem() + $loop->index }}</td>
                            <td><span class="so-tag">{{ $so->nomor_so }}</span></td>
                            <td>{{ $so->customer->nama_toko }}</td>
                            <td>{{ $so->staf->name }}</td>
                            <td>{{ $so->tanggal_pengiriman->format('d M Y') }}</td>
                            <td>
                                <span class="status-chip status-chip-{{ $so->status_so }}">
                                    <span class="dot"></span>{{ ucfirst($so->status_so) }}
                                </span>
                            </td>
                            <td>
                                <span class="status-chip status-chip-{{ $so->status_bayar }}">
                                    <span class="dot"></span>{{ ucfirst(str_replace('_',' ',$so->status_bayar)) }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold" style="color:#1f638b;">Rp{{ number_format($so->total_harga, 0, ',', '.') }}</td>
                            <td class="text-end">
                                <a href="{{ route('sales-order.show', $so) }}" class="btn-detail">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">Belum ada sales order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $salesOrders->firstItem() ?? 0 }}-{{ $salesOrders->lastItem() ?? 0 }} dari {{ $salesOrders->total() }} sales order
                </span>
                {{ $salesOrders->links() }}
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('customer-filter'), {
            searchEnabled: true,
            itemSelectText: '',
            shouldSort: false,
            placeholder: true,
        });

        document.getElementById('customer-filter').addEventListener('change', () => {
            document.getElementById('filter-form').submit();
        });
    </script>
</x-app-layout>