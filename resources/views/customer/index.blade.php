<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-people"
            title="Kelola Customer"
            description="Kelola data pelanggan Bintang Frozen beserta kontak dan alamat." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .btn-detail{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;font-size:13px;font-weight:600;color:#1f638b;background:#EAF3F8;border:1px solid #CFE3EE;border-radius:8px;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
    .btn-detail:hover{background:#1f638b;color:#fff;border-color:#1f638b}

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
        <form method="GET" action="{{ route('customer.index') }}" id="filter-form">
            <label class="filter-label">Pencarian</label>
            <div class="input-group" style="max-width:420px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="cari" value="{{ request('cari') }}"
                       placeholder="Cari nama toko..." class="form-control border-start-0 border-end-0">
                <button type="submit" class="btn text-white" style="background:#1f638b;">Cari</button>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Customer</h5>
            <a href="{{ route('customer.create') }}" class="btn text-white" style="background:#1f638b;">
                <i class="bi bi-plus-lg"></i> Tambah Customer
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nama Toko</th>
                            <th>No. HP</th>
                            <th>Alamat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer as $c)
                        <tr>
                            <td class="table-row-number">{{ $customer->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $c->nama_toko }}</td>
                            <td>{{ $c->no_hp }}</td>
                            <td class="text-muted">{{ $c->alamat ?? '-' }}</td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    @if(auth()->user()->role === 'owner')
                                        <a href="{{ route('customer.show', $c) }}" class="btn-detail"><i class="bi bi-tag"></i> Detail</a>
                                    @endif
                                    <a href="{{ route('customer.edit', $c) }}" class="btn-icon btn-icon-edit" title="Edit"><i class="bi bi-pencil"></i></a>                                    <button type="button" class="btn-icon btn-icon-delete" data-bs-toggle="modal" data-bs-target="#hapusModal{{ $c->id }}" title="Hapus"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Belum ada pelanggan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $customer->firstItem() ?? 0 }}-{{ $customer->lastItem() ?? 0 }} dari {{ $customer->total() }} pelanggan
                </span>
                {{ $customer->links() }}
            </div>
        </div>
    </div>

    @foreach($customer as $c)
    <div class="modal fade" id="hapusModal{{ $c->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('customer.destroy', $c) }}" method="POST">
                    @csrf @method('DELETE')
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Pelanggan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        Yakin ingin menghapus pelanggan <strong>{{ $c->nama_toko }}</strong>? Kalau pelanggan ini punya riwayat transaksi, penghapusan akan ditolak sistem.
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