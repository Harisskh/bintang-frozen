<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Detail Supplier: {{ $supplier->nama_supplier }}</h2>
    </x-slot>

    <x-back-button route="supplier.index" />

    <style>
        .table-modern{border-collapse:separate;border-spacing:0}
        .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
        .table-modern thead th:first-child{border-top-left-radius:10px}
        .table-modern thead th:last-child{border-top-right-radius:10px}
        .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
        .table-modern tbody tr:last-child td{border-bottom:none}
        .table-modern tbody tr:hover td{background:#F7FBFD}
    </style>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Produk yang Pernah Disuplai</h5>
        </div>
        <div class="card-body">
            @if($riwayatPasokan->isEmpty())
                <div class="text-center text-muted py-5">Belum ada riwayat Barang Masuk terkonfirmasi dari supplier ini.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="table-row-number">No.</th>
                                <th>Produk</th>
                                <th class="text-end">Harga Terakhir</th>
                                <th>Terakhir Disuplai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($riwayatPasokan as $i => $r)
                            <tr>
                                <td class="table-row-number">{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $r->nama_produk }}</td>
                                <td class="text-end fw-semibold" style="color:#1f638b;">Rp {{ number_format($r->harga_satuan, 0, ',', '.') }} / {{ $r->satuan }}</td>
                                <td class="text-muted">{{ \Carbon\Carbon::parse($r->tanggal_masuk)->format('d M Y') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>