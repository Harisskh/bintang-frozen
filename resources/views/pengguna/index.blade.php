<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-person-badge"
            title="Manajemen Pengguna"
            description="Kelola akun pengguna sistem, atur role dan hak akses tambahan." />
    </x-slot>

    @include('layouts.partials.alert')

    <style>
    .role-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .role-chip .dot{width:6px;height:6px;border-radius:50%}
    .role-owner{background:#E8F0FE;color:#1D4ED8} .role-owner .dot{background:#2563EB}
    .role-staf_gudang{background:#E7F6EC;color:#15803D} .role-staf_gudang .dot{background:#16A34A}
    .role-sales{background:#FEF3E2;color:#B45309} .role-sales .dot{background:#D97706}

    .status-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600}
    .status-chip .dot{width:6px;height:6px;border-radius:50%}
    .status-aktif{background:#E7F6EC;color:#15803D} .status-aktif .dot{background:#16A34A}
    .status-nonaktif{background:#F1F5F9;color:#475569} .status-nonaktif .dot{background:#94A3B8}

    .izin-tag{display:inline-block;font-size:11px;font-weight:600;color:#475569;background:#F1F5F9;padding:2px 8px;border-radius:999px;margin:1px 2px 1px 0}

    .btn-icon{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:1px solid #E2EBF3;background:#fff;transition:all .15s ease}
    .btn-icon-edit{color:#1f638b}
    .btn-icon-edit:hover{background:#1f638b;color:#fff;border-color:#1f638b}
    .btn-icon-warning{color:#B45309}
    .btn-icon-warning:hover{background:#D97706;color:#fff;border-color:#D97706}
    .btn-icon-success{color:#15803D}
    .btn-icon-success:hover{background:#16A34A;color:#fff;border-color:#16A34A}
    .btn-icon-delete{color:#DC2626}
    .btn-icon-delete:hover{background:#DC2626;color:#fff;border-color:#DC2626}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}

    /* Modal konfirmasi - konsisten dengan modal Hapus Supplier */
    .confirm-modal .modal-content{border:0;border-radius:14px}
    .confirm-modal .modal-header{border-bottom:0;padding-bottom:0}
    .confirm-modal .modal-title{color:#0D3D5E;font-weight:700}
    .confirm-modal .modal-body{padding-top:8px;color:#475569;font-size:14.5px;line-height:1.5}
    .confirm-modal .modal-body strong{color:#0D3D5E}
    .confirm-modal .modal-footer{border-top:0;padding-top:0}
    </style>

    <div class="filter-card">
        <form method="GET" action="{{ route('pengguna.index') }}" id="filter-form">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="filter-label">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="cari" value="{{ request('cari') }}"
                               placeholder="Cari nama atau username..." class="form-control border-start-0 border-end-0">
                        <button type="submit" class="btn text-white" style="background:#1f638b;">Cari</button>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="filter-label">Role</label>
                    <select name="role" class="form-select" onchange="document.getElementById('filter-form').submit()">
                        <option value="">Semua Role</option>
                        <option value="owner" {{ request('role') === 'owner' ? 'selected' : '' }}>Owner</option>
                        <option value="staf_gudang" {{ request('role') === 'staf_gudang' ? 'selected' : '' }}>Staf Gudang</option>
                        <option value="sales" {{ request('role') === 'sales' ? 'selected' : '' }}>Sales</option>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Daftar Pengguna</h5>
            <a href="{{ route('pengguna.create') }}" class="btn text-white" style="background:#1f638b;">
                <i class="bi bi-plus-lg"></i> Tambah Pengguna
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Hak Akses Tambahan</th>
                            <th>Akses Login</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pengguna as $p)
                        <tr>
                            <td class="table-row-number">{{ $pengguna->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">
                                {{ $p->name }}
                                @if($p->id === auth()->id())
                                    <span class="text-muted small">(Anda)</span>
                                @endif
                            </td>
                            <td>{{ $p->username }}</td>
                            <td>
                                <span class="role-chip role-{{ $p->role }}">
                                    <span class="dot"></span>{{ ucfirst(str_replace('_',' ',$p->role)) }}
                                </span>
                            </td>
                            <td>
                                @if($p->role === 'owner')
                                    <span class="text-muted small">Semua akses</span>
                                @elseif(empty($p->hak_akses_tambahan))
                                    <span class="text-muted small">-</span>
                                @else
                                    @foreach($p->hak_akses_tambahan as $izin)
                                        <span class="izin-tag">{{ str_replace('_',' ', $izin) }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                @if($p->is_active)
                                    <span class="status-chip status-aktif"><span class="dot"></span>Diizinkan</span>
                                @else
                                    <span class="status-chip status-nonaktif"><span class="dot"></span>Diblokir</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="{{ route('pengguna.edit', $p) }}" class="btn-icon btn-icon-edit" title="Edit"><i class="bi bi-pencil"></i></a>

                                    @if($p->id !== auth()->id())
                                        <button type="button" class="btn-icon {{ $p->is_active ? 'btn-icon-warning' : 'btn-icon-success' }}"
                                                title="{{ $p->is_active ? 'Blokir Akses' : 'Izinkan Akses' }}"
                                                data-bs-toggle="modal" data-bs-target="#modalToggle{{ $p->id }}">
                                            <i class="bi {{ $p->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                        </button>

                                        <button type="button" class="btn-icon btn-icon-delete" title="Hapus"
                                                data-bs-toggle="modal" data-bs-target="#modalHapus{{ $p->id }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada pengguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $pengguna->firstItem() ?? 0 }}-{{ $pengguna->lastItem() ?? 0 }} dari {{ $pengguna->total() }} pengguna
                </span>
                {{ $pengguna->links() }}
            </div>
        </div>
    </div>

    {{-- Modal konfirmasi diletakkan di luar <table> supaya tidak ke-clip oleh .table-responsive
         dan tetap valid secara struktur HTML --}}
    @foreach($pengguna as $p)
        @if($p->id !== auth()->id())
        <div class="modal fade confirm-modal" id="modalToggle{{ $p->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $p->is_active ? 'Blokir Akses Login' : 'Izinkan Akses Login' }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if($p->is_active)
                            Yakin ingin memblokir akses login untuk <strong>{{ $p->name }}</strong> ({{ $p->username }})?
                            Pengguna ini tidak akan bisa login ke sistem sampai diizinkan kembali.
                        @else
                            Yakin ingin mengizinkan kembali akses login untuk <strong>{{ $p->name }}</strong> ({{ $p->username }})?
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route('pengguna.toggle-status', $p) }}" method="POST" class="m-0">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn text-white" style="background:{{ $p->is_active ? '#D97706' : '#16A34A' }};">
                                <i class="bi {{ $p->is_active ? 'bi-toggle-off' : 'bi-toggle-on' }}"></i>
                                {{ $p->is_active ? 'Blokir' : 'Izinkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade confirm-modal" id="modalHapus{{ $p->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Hapus Pengguna</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Yakin ingin menghapus/menonaktifkan akun <strong>{{ $p->name }}</strong> ({{ $p->username }})?
                        Pengguna ini akan kehilangan akses ke sistem.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <form action="{{ route('pengguna.destroy', $p) }}" method="POST" class="m-0">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn text-white" style="background:#DC2626;">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endforeach
</x-app-layout>