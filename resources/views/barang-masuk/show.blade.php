<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0 bm-show-title" style="color:#0D3D5E;">Detail Barang Masuk — {{ $barangMasuk->nomor_bm }}</h2>
    </x-slot>

    <x-back-button route="barang-masuk.index" />

    @include('layouts.partials.alert')

    <style>
        @keyframes pulseDot { 0%, 100% { opacity: 1; } 50% { opacity: 0.25; } }

        .info-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
        @media (max-width: 767px) {
            .info-grid { grid-template-columns: repeat(2, 1fr); }
        }

        .status-chip-menunggu .dot { background: #D97706; }
        .status-chip-dikonfirmasi .dot { background: #16A34A; }
        .status-chip-ditolak .dot { background: #DC2626; }

        .alasan-box { background: #FDECEC; border: 1px solid #F5C6C6; border-radius: 10px; padding: 12px 16px; display: flex; align-items: flex-start; gap: 10px; }
        .alasan-box i { color: #B91C1C; font-size: 16px; margin-top: 2px; }
        .alasan-box .label { font-size: 11.5px; font-weight: 700; color: #B91C1C; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
        .alasan-box .text { font-size: 14px; color: #7F1D1D; }

        .keterangan-box { background: #F7FBFD; border: 1px solid #E2EBF3; border-radius: 10px; padding: 12px 16px; }

        .table-modern { border-collapse: separate; border-spacing: 0; }
        .table-modern thead th { background: #EAF3F8; color: #1f638b; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #CFE3EE; padding: 13px 14px; white-space: nowrap; }
        .table-modern thead th:first-child { border-top-left-radius: 10px; }
        .table-modern thead th:last-child { border-top-right-radius: 10px; }
        .table-modern tbody td { padding: 14px; border-bottom: 1px solid #F0F2F5; color: #1f2937; font-size: 14px; vertical-align: middle; }
        .table-modern tbody tr:last-child td { border-bottom: none; }
        .table-modern tbody tr:hover td { background: #F7FBFD; }
        .table-modern tfoot td { padding: 14px; border-top: 2px solid #E2EBF3; }

        .dot-naik { display:inline-block; width:8px; height:8px; border-radius:50%; background:#E24B4A; margin-right:4px; animation: pulseDot 1.2s infinite; }
        .dot-turun { display:inline-block; width:8px; height:8px; border-radius:50%; background:#16A34A; margin-right:4px; animation: pulseDot 1.2s infinite; }

        .harga-tag { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; margin-left: 6px; }
        .harga-tag-naik { background: #FDECEC; color: #B91C1C; }
        .harga-tag-turun { background: #E7F6EC; color: #15803D; }

        .btn-konfirmasi{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;font-weight:600;font-size:14px;color:#fff;background:#16A34A;border:none;border-radius:6px}
        .btn-konfirmasi:hover{background:#15803D;color:#fff}
        .btn-tolak{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;font-weight:600;font-size:14px;color:#DC2626;background:transparent;border:1.5px solid #DC2626;border-radius:6px}
        .btn-tolak:hover{background:#DC2626;color:#fff}

        /* kartu produk untuk tampilan HP (< 768px), menggantikan tabel */
        .pi-card { border: 1px solid #E2EBF3; border-radius: 12px; padding: 12px 14px; background: #fff; margin-bottom: 10px; }
        .pi-card-head { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .pi-num { flex-shrink: 0; width: 24px; height: 24px; border-radius: 50%; background: #EAF3F8; color: #1f638b; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
        .pi-name { font-weight: 700; color: #0D3D5E; font-size: 15px; line-height: 1.3; }
        .pi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 12px; }
        .pi-grid .span-2 { grid-column: 1 / -1; }
        .pi-label { font-size: 11px; font-weight: 600; color: #6B7280; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 2px; }
        .pi-value { font-size: 14px; color: #1f2937; }
        .pi-sub { font-size: 11.5px; color: #9CA3AF; margin-top: 2px; }
        .pi-foot { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; padding-top: 10px; border-top: 1px dashed #E2EBF3; font-size: 13px; color: #6B7280; font-weight: 600; }
        .pi-foot strong { color: #0D3D5E; font-size: 14px; }
        .pi-total { display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; background: #F0F8FF; border-radius: 10px; font-size: 13px; font-weight: 600; color: #6B7280; }
        .pi-total strong { color: #1f638b; font-size: 17px; }

        @media (max-width: 575.98px) {
            .bm-show-title { font-size: 18px; line-height: 1.3; }
            .aksi-owner form { flex: 1; }
            .aksi-owner .btn-konfirmasi, .aksi-owner .btn-tolak { width: 100%; justify-content: center; }
            .bm-show-body { padding: 12px; }
        }
    </style>

    {{-- ringkasan: tanggal, supplier, pengaju, status, dan hasil konfirmasi --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3 p-sm-4">
            <div class="info-grid mb-3">
                <div class="info-item">
                    <div class="label">Tanggal Masuk</div>
                    <div class="value">{{ $barangMasuk->tanggal_masuk->format('d M Y') }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Supplier</div>
                    <div class="value">{{ $barangMasuk->supplier->nama_supplier }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Diajukan Oleh</div>
                    <div class="value">{{ $barangMasuk->user->name }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Status</div>
                    @php $status = in_array($barangMasuk->status_konfirmasi, ['dikonfirmasi', 'ditolak']) ? $barangMasuk->status_konfirmasi : 'menunggu'; @endphp
                    <span class="status-chip status-chip-{{ $status }}"><span class="dot"></span>{{ ucfirst($status) }}</span>
                </div>

                @if($barangMasuk->confirmedBy)
                <div class="info-item">
                    <div class="label">{{ $barangMasuk->status_konfirmasi === 'ditolak' ? 'Ditolak Oleh' : 'Dikonfirmasi Oleh' }}</div>
                    <div class="value">{{ $barangMasuk->confirmedBy->name }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Tanggal Konfirmasi</div>
                    <div class="value">{{ $barangMasuk->tanggal_konfirmasi->format('d M Y H:i') }}</div>
                </div>
                @endif
            </div>

            @if($barangMasuk->status_konfirmasi === 'ditolak' && $barangMasuk->catatan_konfirmasi)
            <div class="alasan-box mb-3">
                <i class="bi bi-exclamation-circle-fill"></i>
                <div>
                    <div class="label">Alasan Penolakan</div>
                    <div class="text">{{ $barangMasuk->catatan_konfirmasi }}</div>
                </div>
            </div>
            @endif

            @if($barangMasuk->keterangan)
            <div class="keterangan-box">
                <div class="text-muted small mb-1">Keterangan</div>
                <div style="color:#1f2937;">{{ $barangMasuk->keterangan }}</div>
            </div>
            @endif
        </div>
    </div>

    @php
        $bisaKonfirmasi = auth()->user()->role === 'owner' && $barangMasuk->status_konfirmasi === 'menunggu';
        $bisaEdit = auth()->user()->role === 'staf_gudang' && $barangMasuk->status_konfirmasi === 'ditolak';
    @endphp

    {{-- aksi Owner: konfirmasi atau tolak (dengan alasan) --}}
    @if($bisaKonfirmasi)
    <div class="d-flex gap-2 mb-3 aksi-owner">
        <form method="POST" action="{{ route('barang-masuk.konfirmasi', $barangMasuk) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="aksi" value="konfirmasi">
            <button type="submit" class="btn-konfirmasi"><i class="bi bi-check-lg"></i> Konfirmasi</button>
        </form>
        <button type="button" class="btn-tolak" data-bs-toggle="modal" data-bs-target="#tolakBM"><i class="bi bi-x-lg"></i> Tolak</button>
    </div>

    <div class="modal fade" id="tolakBM" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('barang-masuk.konfirmasi', $barangMasuk) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="aksi" value="tolak">
                    <div class="modal-header">
                        <h5 class="modal-title">Tolak Barang Masuk</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Alasan Penolakan</label>
                        <textarea name="catatan" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- aksi staf gudang: perbaiki pengajuan yang ditolak --}}
    @if($bisaEdit)
    <div class="mb-3">
        <a href="{{ route('barang-masuk.edit', $barangMasuk) }}" class="btn text-white" style="background:#1f638b;">
            <i class="bi bi-pencil"></i> Perbaiki & Ajukan Ulang
        </a>
    </div>
    @endif

    @php $totalBiaya = $barangMasuk->items->sum(fn($i) => $i->jumlah * $i->harga_satuan); @endphp

    {{-- produk diterima (penanda harga naik/turun hanya muncul saat Owner menilai pengajuan) --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3">
            <h5 class="fw-bold mb-0" style="color:#0D3D5E;">Produk Diterima</h5>
        </div>
        <div class="card-body bm-show-body">
            {{-- tampilan HP: kartu --}}
            <div class="d-md-none">
                @foreach($barangMasuk->items as $item)
                @php $arah = isset($item->harga_naik) ? ($item->harga_naik ? 'naik' : ($item->harga_turun ? 'turun' : null)) : null; @endphp
                <div class="pi-card">
                    <div class="pi-card-head">
                        <span class="pi-num">{{ $loop->iteration }}</span>
                        <span class="pi-name">{{ $item->product->nama_produk }}</span>
                    </div>
                    <div class="pi-grid">
                        <div>
                            <div class="pi-label">Jumlah</div>
                            <div class="pi-value">{{ $item->jumlah }} {{ $item->product->satuan }}</div>
                        </div>
                        <div>
                            <div class="pi-label">Isi/Satuan</div>
                            <div class="pi-value text-muted">{{ $item->product->isi_per_satuan }} pcs/{{ $item->product->satuan }}</div>
                        </div>
                        <div class="span-2">
                            <div class="pi-label">Harga Beli</div>
                            <div class="pi-value">
                                @if($arah) <span class="dot-{{ $arah }}"></span> @endif
                                Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}
                                @if($arah) <span class="harga-tag harga-tag-{{ $arah }}">{{ ucfirst($arah) }}</span> @endif
                            </div>
                            @if($arah)
                            <div class="pi-sub">{{ ucfirst($arah) }} dari Rp{{ number_format($item->harga_sebelumnya, 0, ',', '.') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="pi-foot">
                        <span>Subtotal</span>
                        <strong>Rp{{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}</strong>
                    </div>
                </div>
                @endforeach

                <div class="pi-total">
                    <span>Total Biaya Pembelian</span>
                    <strong>Rp{{ number_format($totalBiaya, 0, ',', '.') }}</strong>
                </div>
            </div>

            {{-- tampilan tablet/desktop: tabel --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-modern align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="table-row-number">No.</th>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Isi/Satuan</th>
                            <th class="text-end">Harga Beli</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($barangMasuk->items as $item)
                        @php $arah = isset($item->harga_naik) ? ($item->harga_naik ? 'naik' : ($item->harga_turun ? 'turun' : null)) : null; @endphp
                        <tr>
                            <td class="table-row-number">{{ $loop->iteration }}</td>
                            <td>{{ $item->product->nama_produk }}</td>
                            <td>{{ $item->jumlah }} {{ $item->product->satuan }}</td>
                            <td class="text-muted">{{ $item->product->isi_per_satuan }} pcs/{{ $item->product->satuan }}</td>
                            <td class="text-end">
                                @if($arah) <span class="dot-{{ $arah }}" title="{{ ucfirst($arah) }} dari Rp{{ number_format($item->harga_sebelumnya, 0, ',', '.') }}"></span> @endif
                                Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}
                                @if($arah) <span class="harga-tag harga-tag-{{ $arah }}">{{ ucfirst($arah) }}</span> @endif
                            </td>
                            <td class="text-end fw-semibold">Rp{{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-semibold">Total Biaya Pembelian</td>
                            <td class="text-end fw-bold" style="color:#1f638b; font-size:16px;">
                                Rp{{ number_format($totalBiaya, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>