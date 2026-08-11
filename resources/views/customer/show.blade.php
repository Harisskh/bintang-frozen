<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Detail Customer: {{ $customer->nama_toko }}</h2>
    </x-slot>

    <x-back-button route="customer.index" />

    @include('layouts.partials.alert')

    <style>
        .info-item .label{font-size:11.5px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:.04em;margin-bottom:3px}
        .info-item .value{font-size:14.5px;font-weight:600;color:#0D3D5E}

        .diskon-tag{display:inline-block;font-size:11px;font-weight:600;color:#475569;background:#F1F5F9;padding:2px 8px;border-radius:999px;margin-left:6px;white-space:nowrap}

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

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4 info-item">
                    <div class="label">Nama Toko</div>
                    <div class="value">{{ $customer->nama_toko }}</div>
                </div>
                <div class="col-md-4 info-item">
                    <div class="label">Nomor HP</div>
                    <div class="value">{{ $customer->no_hp }}</div>
                </div>
                <div class="col-md-4 info-item">
                    <div class="label">Alamat</div>
                    <div class="value">{{ $customer->alamat ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Harga Khusus</h5>
            <a href="{{ route('harga-khusus.create', ['customer_id' => $customer->id]) }}" class="btn text-white" style="background:#1f638b;">
                <i class="bi bi-plus-lg"></i> Tambah Harga Khusus
            </a>
        </div>
        <div class="card-body">
            @if($hargaKhusus->isEmpty())
                <div class="text-center text-muted py-5">Belum ada harga khusus untuk pelanggan ini.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-modern align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="table-row-number">No.</th>
                                <th>Produk</th>
                                <th>Harga Jual</th>
                                <th>Harga Khusus</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($hargaKhusus as $i => $h)
                            @php
                                $diskon = $h->product->harga_default - $h->harga_khusus;
                                $persen = $h->product->harga_default > 0 ? round($diskon / $h->product->harga_default * 100) : 0;
                            @endphp
                            <tr>
                                <td class="table-row-number">{{ $i + 1 }}</td>
                                <td class="fw-semibold">{{ $h->product->nama_tampil }}</td>
                                <td class="text-muted">Rp {{ number_format($h->product->harga_default, 0, ',', '.') }}</td>
                                <td>
                                    <span class="fw-semibold" style="color:#1f638b;">Rp {{ number_format($h->harga_khusus, 0, ',', '.') }}</span>
                                    @if($persen > 0)
                                        <span class="diskon-tag">-{{ $persen }}%</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a href="{{ route('harga-khusus.edit', $h) }}" class="btn-icon btn-icon-edit" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <button type="button" class="btn-icon btn-icon-delete" data-bs-toggle="modal" data-bs-target="#hapusModal{{ $h->id }}" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @foreach($hargaKhusus as $h)
    <div class="modal fade" id="hapusModal{{ $h->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('harga-khusus.destroy', $h) }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Harga Khusus</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        Yakin ingin menghapus harga khusus <strong>{{ $h->product->nama_tampil }}</strong> untuk pelanggan ini?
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
</x-app-layout>