<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Perbaiki Barang Masuk</h2>
    </x-slot>

    <a href="{{ route('barang-masuk.show', $barangMasuk) }}" class="btn btn-outline-secondary btn-sm mb-3">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>

    <div class="alert alert-danger">
        <i class="bi bi-info-circle"></i> Pengajuan <strong>{{ $barangMasuk->nomor_bm }}</strong> ini sebelumnya ditolak: <strong>{{ $barangMasuk->catatan_konfirmasi }}</strong>. Perbaiki datanya lalu ajukan ulang.
    </div>

    <style>
        .produk-item-hints { font-size: 12px; color: #6B7280; }
        .produk-item-hints span:not(:empty) { display: block; margin-top: 4px; }
        .mobile-label { display: none; }

        @media (max-width: 640px) {
            /* tiap produk jadi kartu sendiri */
            #items-wrapper .item-row {
                display: grid;
                grid-template-columns: 1fr 1fr 34px;
                column-gap: 8px;
                row-gap: 0;
                margin: 0 0 10px !important;
                padding: 12px;
                background: #fff;
                border: 1px solid #E2EBF3;
                border-radius: 12px;
                grid-template-areas:
                    "produk produk hapus"
                    "hints hints hints"
                    "jumlah harga .";
            }
            #items-wrapper .item-row > * { width: auto; max-width: none; flex: none; padding: 0; margin: 0; }
            .produk-item-produk { grid-area: produk; }
            .produk-item-hapus { grid-area: hapus; }
            .produk-item-hapus .remove-row { width: 34px; height: 34px; padding: 0; }
            .produk-item-hints { grid-area: hints; }
            #items-wrapper .item-row > .produk-item-jumlah-cell { grid-area: jumlah; margin-top: 10px; }
            #items-wrapper .item-row > .produk-item-harga-cell { grid-area: harga; margin-top: 10px; }
            .mobile-label { display: block; font-size: 11px; font-weight: 600; color: #6B7280; margin-bottom: 3px; }
            #items-wrapper .form-control, #items-wrapper .form-select { font-size: 14px; }

            .bm-form .form-label { font-size: 14px; margin-bottom: 4px; }
            .bm-help { font-size: 12.5px; }
            #tambah-baris { width: 100%; padding: 8px; }
        }
    </style>

    <div class="card border-0 shadow-sm" style="max-width:800px;">
        <div class="card-body">
            <form method="POST" action="{{ route('barang-masuk.update', $barangMasuk) }}" class="bm-form">
                @csrf
                @method('PUT')

                {{-- data pengiriman: supplier, tanggal, keterangan --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
                            <option value="">-- Pilih Supplier --</option>
                            @foreach($supplier as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id', $barangMasuk->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->nama_supplier }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Masuk</label>
                        <input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', $barangMasuk->tanggal_masuk->format('Y-m-d')) }}" class="form-control @error('tanggal_masuk') is-invalid @enderror">
                        @error('tanggal_masuk') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Keterangan <span class="text-muted small">(opsional)</span></label>
                    <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan', $barangMasuk->keterangan) }}</textarea>
                </div>

                <hr>

                {{-- daftar produk: baris awal dari data lama atau input sebelumnya (old) --}}
                <label class="form-label fw-semibold">Daftar Produk Diterima</label>
                <div class="text-muted small bm-help mb-2">Jumlah dan harga diisi dalam satuan per dus. Harga otomatis terisi dari pembelian terakhir yang sudah dikonfirmasi &mdash; boleh diubah kalau harga sekarang berbeda.</div>
                @error('items') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                @php
                    $oldItems = old('items', $barangMasuk->items->map(fn($item) => [
                        'product_id' => $item->product_id,
                        'jumlah' => $item->jumlah,
                        'harga_satuan' => $item->harga_satuan,
                    ])->toArray());
                @endphp

                <div id="items-wrapper">
                    @foreach($oldItems as $i => $item)
                    <div class="row g-2 mb-2 item-row align-items-start">
                        <div class="col-4 produk-item-produk">
                            <select name="items[{{ $i }}][product_id]" class="form-select produk-select @error('items.'.$i.'.product_id') is-invalid @enderror">
                                <option value="">-- Pilih Produk --</option>
                                @foreach($produk as $p)
                                    <option value="{{ $p->id }}" data-satuan="{{ $p->satuan }}" data-isi="{{ $p->isi_per_satuan }}"
                                        {{ ($item['product_id'] ?? '') == $p->id ? 'selected' : '' }}>{{ $p->nama_tampil }} ({{ $p->satuan }})</option>
                                @endforeach
                            </select>
                            @error('items.'.$i.'.product_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-3 produk-item-jumlah-cell">
                            <span class="mobile-label">Jumlah</span>
                            <input type="number" name="items[{{ $i }}][jumlah]" value="{{ $item['jumlah'] ?? '' }}"
                                   placeholder="Jumlah" class="form-control jumlah-input @error('items.'.$i.'.jumlah') is-invalid @enderror">
                            @error('items.'.$i.'.jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-4 produk-item-harga-cell">
                            <span class="mobile-label">Harga satuan</span>
                            <input type="number" name="items[{{ $i }}][harga_satuan]" value="{{ $item['harga_satuan'] ?? '' }}"
                                   placeholder="Harga beli/satuan" class="form-control harga-input @error('items.'.$i.'.harga_satuan') is-invalid @enderror">
                            @error('items.'.$i.'.harga_satuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-1 d-flex align-items-start pt-1 produk-item-hapus">
                            <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="bi bi-trash"></i></button>
                        </div>
                        <div class="col-12 produk-item-hints">
                            <span class="jumlah-info"></span>
                            <span class="harga-terakhir-info"></span>
                        </div>
                    </div>
                    @endforeach
                </div>

                <button type="button" id="tambah-baris" class="btn btn-outline-secondary btn-sm mb-3">
                    <i class="bi bi-plus-lg"></i> Tambah Produk
                </button>

                <button type="submit" class="btn w-100 text-white" style="background:#1f638b;">Ajukan Ulang Barang Masuk</button>
            </form>
        </div>
    </div>

    <script>
        const hargaTerakhir = {!! json_encode($hargaTerakhir) !!};
        const productOptionsHtml = `<option value="">-- Pilih Produk --</option>@foreach($produk as $p)<option value="{{ $p->id }}" data-satuan="{{ $p->satuan }}" data-isi="{{ $p->isi_per_satuan }}">{{ $p->nama_tampil }} ({{ $p->satuan }})</option>@endforeach`;
        let rowIndex = {{ count($oldItems) }};

        // isi placeholder, info satuan, dan harga terakhir satu baris; harga ikut terisi hanya saat user mengganti produk
        function updateInfoBaris(row, isPerubahanUser = false) {
            const select = row.querySelector('.produk-select');
            const opt = select.options[select.selectedIndex];
            const productId = select.value;
            const jumlahInput = row.querySelector('.jumlah-input');
            const jumlahInfo = row.querySelector('.jumlah-info');
            const hargaInput = row.querySelector('.harga-input');
            const hargaInfo = row.querySelector('.harga-terakhir-info');

            if (!productId) {
                jumlahInfo.textContent = '';
                hargaInfo.textContent = '';
                return;
            }

            const satuan = opt.dataset.satuan;
            const isi = parseInt(opt.dataset.isi || 1);

            jumlahInput.placeholder = `Jumlah (${satuan})`;
            jumlahInfo.textContent = isi > 1 ? `Diisi dalam satuan ${satuan} (1 ${satuan} = ${isi} pcs)` : `Diisi dalam satuan ${satuan}`;
            hargaInput.placeholder = `Harga per ${satuan}`;

            const hargaTerakhirProduk = hargaTerakhir[productId];
            hargaInfo.textContent = hargaTerakhirProduk ? `Harga beli terakhir: Rp${Number(hargaTerakhirProduk).toLocaleString('id-ID')} / ${satuan}` : '';
            if (isPerubahanUser) hargaInput.value = hargaTerakhirProduk || '';
        }

        // nonaktifkan produk yang sudah dipilih di baris lain (satu produk hanya boleh sekali)
        function refreshDisabledOptions() {
            const rows = document.querySelectorAll('.item-row');
            const terpilih = Array.from(rows).map(r => r.querySelector('.produk-select').value).filter(v => v);

            rows.forEach(row => {
                const select = row.querySelector('.produk-select');
                const nilaiSaatIni = select.value;
                Array.from(select.options).forEach(opt => {
                    if (opt.value) opt.disabled = terpilih.includes(opt.value) && opt.value !== nilaiSaatIni;
                });
            });
        }

        document.getElementById('items-wrapper').addEventListener('change', (e) => {
            if (e.target.classList.contains('produk-select')) {
                updateInfoBaris(e.target.closest('.item-row'), true);
                refreshDisabledOptions();
            }
        });

        document.querySelectorAll('.item-row').forEach(row => updateInfoBaris(row));
        refreshDisabledOptions();

        // tambah baris produk baru
        document.getElementById('tambah-baris').addEventListener('click', () => {
            const div = document.createElement('div');
            div.className = 'row g-2 mb-2 item-row align-items-start';
            div.innerHTML = `
                <div class="col-4 produk-item-produk">
                    <select name="items[${rowIndex}][product_id]" class="form-select produk-select">${productOptionsHtml}</select>
                </div>
                <div class="col-3 produk-item-jumlah-cell">
                    <span class="mobile-label">Jumlah</span>
                    <input type="number" name="items[${rowIndex}][jumlah]" placeholder="Jumlah" class="form-control jumlah-input">
                </div>
                <div class="col-4 produk-item-harga-cell">
                    <span class="mobile-label">Harga satuan</span>
                    <input type="number" name="items[${rowIndex}][harga_satuan]" placeholder="Harga beli/satuan" class="form-control harga-input">
                </div>
                <div class="col-1 d-flex align-items-start pt-1 produk-item-hapus">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="bi bi-trash"></i></button>
                </div>
                <div class="col-12 produk-item-hints">
                    <span class="jumlah-info"></span>
                    <span class="harga-terakhir-info"></span>
                </div>
            `;
            document.getElementById('items-wrapper').appendChild(div);
            refreshDisabledOptions();
            rowIndex++;
        });

        // hapus baris produk (minimal tersisa satu baris)
        document.getElementById('items-wrapper').addEventListener('click', (e) => {
            if (!e.target.closest('.remove-row') || document.querySelectorAll('.item-row').length <= 1) return;
            e.target.closest('.item-row').remove();
            refreshDisabledOptions();
        });
    </script>
</x-app-layout>