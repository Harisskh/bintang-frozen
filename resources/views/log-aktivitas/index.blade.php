<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-clock-history"
            title="Log Aktivitas"
            description="Riwayat seluruh aktivitas pengguna dalam sistem." />
    </x-slot>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
    .role-tag{display:inline-block;font-size:12px;font-weight:600;color:#475569;background:#F1F5F9;padding:3px 10px;border-radius:999px;white-space:nowrap}
    .modul-tag{display:inline-block;font-size:12px;font-weight:600;color:#1f638b;background:#EAF3F8;padding:3px 10px;border-radius:999px;white-space:nowrap}

    .aksi-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .aksi-chip .dot{width:6px;height:6px;border-radius:50%}
    .aksi-blue{background:#E8F0FE;color:#1D4ED8} .aksi-blue .dot{background:#2563EB}
    .aksi-green{background:#E7F6EC;color:#15803D} .aksi-green .dot{background:#16A34A}
    .aksi-red{background:#FDECEC;color:#B91C1C} .aksi-red .dot{background:#DC2626}
    .aksi-gray{background:#F1F5F9;color:#475569} .aksi-gray .dot{background:#94A3B8}

    .table-modern{border-collapse:separate;border-spacing:0}
    .table-modern thead th{background:#EAF3F8;color:#1f638b;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #CFE3EE;padding:12px 14px;white-space:nowrap}
    .table-modern thead th:first-child{border-top-left-radius:10px}
    .table-modern thead th:last-child{border-top-right-radius:10px}
    .table-modern tbody td{padding:12px 14px;border-bottom:1px solid #F0F2F5;color:#1f2937;font-size:14px;vertical-align:middle}
    .table-modern tbody tr:last-child td{border-bottom:none}
    .table-modern tbody tr:hover td{background:#F7FBFD}
    </style>

    @php
        $warnaAksi = function ($aksi) {
            $a = strtolower($aksi);
            if (str_contains($a, 'tolak') || str_contains($a, 'hapus')) return 'aksi-red';
            if (str_contains($a, 'konfirmasi')) return 'aksi-green';
            if (str_contains($a, 'buat') || str_contains($a, 'ajukan') || str_contains($a, 'tambah') || str_contains($a, 'ambil')) return 'aksi-blue';
            return 'aksi-gray';
        };
    @endphp

    <div class="filter-card">
        <form method="GET" action="{{ route('log-aktivitas.index') }}" id="filter-form">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="filter-label">Pengguna</label>
                    <select name="user_id" id="user-filter" class="form-select">
                        <option value="">Semua Pengguna</option>
                        @foreach($daftarUser as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="filter-label">Modul</label>
                    <select name="modul" id="modul-filter" class="form-select">
                        <option value="">Semua Modul</option>
                        @foreach($daftarModul as $m)
                            <option value="{{ $m }}" {{ request('modul') == $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="filter-label">Aksi</label>
                    <select name="aksi" id="aksi-filter" class="form-select">
                        <option value="">Semua Aksi</option>
                        @foreach($daftarAksi as $a)
                            <option value="{{ $a }}" {{ request('aksi') == $a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="filter-label">Dari Tanggal</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
                <div class="col-md-6">
                    <label class="filter-label">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" onchange="document.getElementById('filter-form').submit()">
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Riwayat Aktivitas</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        <tr>
                            <td class="text-muted">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="fw-semibold">{{ $log->user->name ?? '-' }}</td>
                            <td><span class="role-tag">{{ ucfirst(str_replace('_',' ',$log->user->role ?? '-')) }}</span></td>
                            <td><span class="modul-tag">{{ $log->modul }}</span></td>
                            <td><span class="aksi-chip {{ $warnaAksi($log->aksi) }}"><span class="dot"></span>{{ $log->aksi }}</span></td>
                            <td class="small text-muted">{{ $log->detail }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada aktivitas tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $logs->firstItem() ?? 0 }}-{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} aktivitas
                </span>
                {{ $logs->links() }}
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('user-filter'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });
        new Choices(document.getElementById('modul-filter'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });
        new Choices(document.getElementById('aksi-filter'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        document.getElementById('user-filter').addEventListener('change', () => document.getElementById('filter-form').submit());
        document.getElementById('modul-filter').addEventListener('change', () => document.getElementById('filter-form').submit());
        document.getElementById('aksi-filter').addEventListener('change', () => document.getElementById('filter-form').submit());
    </script>
</x-app-layout>