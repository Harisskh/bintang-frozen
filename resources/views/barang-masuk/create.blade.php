<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-clipboard-plus"
            title="Catat Barang Masuk"
            description="Catat detail pengiriman dari supplier. Pengajuan ini akan menunggu konfirmasi Owner sebelum stok diperbarui." />
    </x-slot>

    <x-back-button route="barang-masuk.index" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
        .form-section-label { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; color: #1f638b; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 16px; }
        .form-section-label i { font-size: 14px; }

        .items-box{border:1px solid #E2EBF3;border-radius:10px;background:#FAFCFD;margin-bottom:12px}
        .items-header,.produk-item-row{display:grid;grid-template-columns:26px minmax(0,2.2fr) 90px 120px 110px 34px;gap:10px}
        .items-header{padding:10px 12px 8px;font-size:11px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em}
        .items-header .text-end{text-align:right}
        .produk-item-row{align-items:start;padding:8px 12px;border-top:1px solid #E2EBF3}
        .produk-item-number{font-size:12px;font-weight:700;color:#6B7280;padding-top:9px}
        .produk-item-produk .choices{margin-bottom:0;font-size:13px}
        .produk-item-produk .choices__inner{min-height:38px;padding:4px 7.5px}
        .produk-item-subtotal-cell{font-size:13px;font-weight:700;color:#0D3D5E;text-align:right;padding-top:9px}
        .produk-item-row .remove-row{margin-top:1px}
        .produk-item-hints{grid-column:2/6;display:flex;flex-wrap:wrap;gap:2px 16px;font-size:11px;color:#9CA3AF;margin-top:4px}
        .mobile-label{display:none}

        @media (max-width:640px){
            .items-box{border:0;background:transparent;margin-bottom:0}
            .items-header{display:none}
            .produk-item-row{
                grid-template-columns:22px 1fr 1fr 34px;
                row-gap:0;
                column-gap:8px;
                padding:12px;
                margin-bottom:10px;
                background:#fff;
                border:1px solid #E2EBF3;
                border-radius:12px;
                grid-template-areas:
                    "num produk produk hapus"
                    "hints hints hints hints"
                    "jumlah jumlah harga harga"
                    "subtotal subtotal subtotal subtotal";
            }
            .produk-item-number{grid-area:num;padding-top:8px}
            .produk-item-produk{grid-area:produk}
            .produk-item-jumlah-cell{grid-area:jumlah;margin-top:10px}
            .produk-item-harga-cell{grid-area:harga;margin-top:10px}
            .produk-item-subtotal-cell{
                grid-area:subtotal;
                display:flex;justify-content:space-between;align-items:center;
                margin-top:10px;padding-top:8px;border-top:1px dashed #E2EBF3;
            }
            .produk-item-subtotal-cell::before{content:'Subtotal';font-size:12px;font-weight:600;color:#6B7280}
            .produk-item-row .remove-row{grid-area:hapus;align-self:start;width:34px;height:34px;padding:0}
            .produk-item-row .form-control{font-size:14px;padding:7px 10px}
            .produk-item-hints{grid-area:hints;display:block;margin-top:0}
            .produk-item-hints span:not(:empty){display:block;margin-top:4px}
            .mobile-label{display:block;font-size:11px;font-weight:600;color:#6B7280;margin-bottom:3px}

            /* form lebih lega untuk lebar HP */
            .bm-form .form-label{font-size:14px;margin-bottom:4px}
            .bm-help{font-size:12.5px}
            .total-keseluruhan{padding:12px 14px}
            .total-keseluruhan .value{font-size:17px}
        }

        .btn-tambah-produk { display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; border: 1.5px dashed #B9D3E0; background: #F7FBFD; color: #1f638b; font-weight: 600; font-size: 14px; border-radius: 10px; padding: 9px; transition: background .15s ease, border-color .15s ease; }
        .btn-tambah-produk:hover { background: #EAF3F8; border-color: #1f638b; }

        .total-keseluruhan { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; background: #F0F8FF; border-radius: 10px; margin: 16px 0; }
        .total-keseluruhan .label { font-size: 13px; color: #6B7280; font-weight: 600; }
        .total-keseluruhan .value { font-size: 18px; font-weight: 700; color: #1f638b; }
    </style>

    <div class="card border-0 shadow-sm" style="max-width:800px;">
        <div class="card-body p-3 p-sm-4">
            <form method="POST" action="{{ route('barang-masuk.store') }}" class="bm-form">
                @csrf

                {{-- data pengiriman: supplier, tanggal, keterangan --}}
                <div class="form-section-label"><i class="bi bi-truck"></i> Informasi Pengiriman</div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Supplier</label>
                        <select name="supplier_id" id="supplier-select" class="form-select @error('supplier_id') is-invalid @enderror">
                            <option value="" {{ old('supplier_id') ? '' : 'selected' }}>-- Pilih Supplier --</option>
                            @foreach($supplier as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->nama_supplier }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tanggal Masuk</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-muted"></i></span>
                            <input type="text" name="tanggal_masuk" id="tanggal-masuk-input"
                                   value="{{ old('tanggal_masuk', now()->format('Y-m-d')) }}"
                                   class="form-control border-start-0 @error('tanggal_masuk') is-invalid @enderror">
                        </div>
                        @error('tanggal_masuk') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Keterangan <span class="text-muted fw-normal small">(opsional)</span></label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Contoh: pengiriman rutin mingguan, kondisi kemasan sedikit penyok, dll.">{{ old('keterangan') }}</textarea>
                </div>

                <hr class="mb-4">

                {{-- daftar produk diterima: baris bisa ditambah/dihapus lewat JS di bawah --}}
                <div class="form-section-label"><i class="bi bi-box-seam"></i> Daftar Produk Diterima</div>
                <div class="text-muted small bm-help mb-3">Jumlah dan harga diisi dalam satuan jual produk (misal per dus), bukan per pcs. Harga otomatis terisi dari pembelian terakhir yang sudah dikonfirmasi &mdash; boleh diubah kalau harga sekarang berbeda.</div>
                @error('items') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

                <div class="items-box">
                    <div class="items-header">
                        <span></span>
                        <span>Produk</span>
                        <span>Jumlah</span>
                        <span>Harga Satuan</span>
                        <span class="text-end">Subtotal</span>
                        <span></span>
                    </div>
                    <div id="items-wrapper">
                        @php $oldItems = old('items', [['product_id' => '', 'jumlah' => '', 'harga_satuan' => '']]); @endphp
                        @foreach($oldItems as $i => $item)
                        <div class="produk-item-row item-row">
                            <div class="produk-item-number">{{ $i + 1 }}</div>
                            <div class="produk-item-produk">
                                <select name="items[{{ $i }}][product_id]" class="form-select produk-select @error('items.'.$i.'.product_id') is-invalid @enderror">
                                    <option value="" {{ ($item['product_id'] ?? '') ? '' : 'selected' }}>-- Pilih Produk --</option>
                                    @foreach($produk as $p)
                                        <option value="{{ $p->id }}" {{ ($item['product_id'] ?? '') == $p->id ? 'selected' : '' }}>{{ $p->nama_tampil }} ({{ $p->satuan }})</option>
                                    @endforeach
                                </select>
                                @error('items.'.$i.'.product_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="produk-item-jumlah-cell">
                                <span class="mobile-label">Jumlah</span>
                                <input type="number" name="items[{{ $i }}][jumlah]" value="{{ $item['jumlah'] ?? '' }}"
                                       placeholder="Jumlah" class="form-control jumlah-input @error('items.'.$i.'.jumlah') is-invalid @enderror">
                                @error('items.'.$i.'.jumlah') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="produk-item-harga-cell">
                                <span class="mobile-label">Harga satuan</span>
                                <input type="number" name="items[{{ $i }}][harga_satuan]" value="{{ $item['harga_satuan'] ?? '' }}"
                                       placeholder="Harga beli/satuan" class="form-control harga-input @error('items.'.$i.'.harga_satuan') is-invalid @enderror">
                                @error('items.'.$i.'.harga_satuan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="produk-item-subtotal-cell"><strong class="subtotal-value">Rp0</strong></div>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Hapus produk ini">
                                <i class="bi bi-trash"></i>
                            </button>
                            <div class="produk-item-hints">
                                <span class="jumlah-info"></span>
                                <span class="harga-terakhir-info"></span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <button type="button" id="tambah-baris" class="btn-tambah-produk mb-3">
                    <i class="bi bi-plus-lg"></i> Tambah Produk
                </button>

                <div class="total-keseluruhan">
                    <span class="label">Total Keseluruhan</span>
                    <span class="value" id="total-keseluruhan-value">Rp0</span>
                </div>

                <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;">
                    <i class="bi bi-send-check"></i> Ajukan Barang Masuk
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        const hargaTerakhir = {!! json_encode($hargaTerakhir) !!};

        const semuaProduk = {!! $produk->map(fn($p) => [
            'id' => (string) $p->id,
            'label' => $p->nama_tampil.' ('.$p->satuan.')',
            'satuan' => $p->satuan,
            'isi' => $p->isi_per_satuan,
        ])->values()->toJson() !!};
        const produkMap = Object.fromEntries(semuaProduk.map(p => [p.id, p]));

        let rowIndex = {{ count($oldItems) }};

        // dropdown pencarian (Choices.js) untuk supplier dan produk
        const buatChoices = (el) => new Choices(el, { searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true });

        buatChoices(document.getElementById('supplier-select'));

        function initChoicesProduk(selectEl) {
            selectEl._choicesInstance = buatChoices(selectEl);
            return selectEl._choicesInstance;
        }

        document.querySelectorAll('.produk-select').forEach(initChoicesProduk);

        // isi placeholder, info satuan, dan harga terakhir satu baris; harga ikut terisi hanya saat user mengganti produk
        function updateInfoBaris(row, isPerubahanUser = false) {
            const select = row.querySelector('.produk-select');
            const productId = select.value;
            const jumlahInput = row.querySelector('.jumlah-input');
            const jumlahInfo = row.querySelector('.jumlah-info');
            const hargaInput = row.querySelector('.harga-input');
            const hargaInfo = row.querySelector('.harga-terakhir-info');

            if (!productId || !produkMap[productId]) {
                jumlahInfo.textContent = '';
                hargaInfo.textContent = '';
                return;
            }

            const { satuan, isi } = produkMap[productId];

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
                const instance = select._choicesInstance;
                if (!instance) return;

                const nilaiSaatIni = select.value;
                const daftarChoices = [
                    { value: '', label: '-- Pilih Produk --', selected: !nilaiSaatIni, placeholder: true },
                    ...semuaProduk.map(p => ({
                        value: p.id,
                        label: p.label,
                        disabled: terpilih.includes(p.id) && p.id !== nilaiSaatIni,
                    })),
                ];

                instance.setChoices(daftarChoices, 'value', 'label', true);
                if (nilaiSaatIni) instance.setChoiceByValue(nilaiSaatIni);
            });
        }

        // nomor urut baris
        function renumberItems() {
            document.querySelectorAll('.item-row').forEach((row, idx) => {
                const badge = row.querySelector('.produk-item-number');
                if (badge) badge.textContent = idx + 1;
            });
        }

        // subtotal satu baris (jumlah x harga), dikembalikan agar bisa dijumlahkan
        function hitungSubtotal(row) {
            const subtotal = (parseFloat(row.querySelector('.jumlah-input').value) || 0) * (parseFloat(row.querySelector('.harga-input').value) || 0);
            const subtotalEl = row.querySelector('.subtotal-value');
            if (subtotalEl) subtotalEl.textContent = `Rp${subtotal.toLocaleString('id-ID')}`;
            return subtotal;
        }

        function hitungTotalKeseluruhan() {
            let total = 0;
            document.querySelectorAll('.item-row').forEach(row => { total += hitungSubtotal(row); });
            const totalEl = document.getElementById('total-keseluruhan-value');
            if (totalEl) totalEl.textContent = `Rp${total.toLocaleString('id-ID')}`;
        }

        document.getElementById('items-wrapper').addEventListener('change', (e) => {
            if (e.target.classList.contains('produk-select')) {
                updateInfoBaris(e.target.closest('.item-row'), true);
                refreshDisabledOptions();
                hitungTotalKeseluruhan();
            }
        });

        document.getElementById('items-wrapper').addEventListener('input', (e) => {
            if (e.target.classList.contains('jumlah-input') || e.target.classList.contains('harga-input')) {
                hitungTotalKeseluruhan();
            }
        });

        document.querySelectorAll('.item-row').forEach(row => updateInfoBaris(row));
        refreshDisabledOptions();
        renumberItems();
        hitungTotalKeseluruhan();

        // tambah baris produk baru
        document.getElementById('tambah-baris').addEventListener('click', () => {
            const wrapper = document.getElementById('items-wrapper');
            const div = document.createElement('div');
            div.className = 'produk-item-row item-row';
            div.innerHTML = `
                <div class="produk-item-number"></div>
                <div class="produk-item-produk">
                    <select name="items[${rowIndex}][product_id]" class="form-select produk-select"></select>
                </div>
                <div class="produk-item-jumlah-cell">
                    <span class="mobile-label">Jumlah</span>
                    <input type="number" name="items[${rowIndex}][jumlah]" placeholder="Jumlah" class="form-control jumlah-input">
                </div>
                <div class="produk-item-harga-cell">
                    <span class="mobile-label">Harga satuan</span>
                    <input type="number" name="items[${rowIndex}][harga_satuan]" placeholder="Harga beli/satuan" class="form-control harga-input">
                </div>
                <div class="produk-item-subtotal-cell"><strong class="subtotal-value">Rp0</strong></div>
                <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Hapus produk ini">
                    <i class="bi bi-trash"></i>
                </button>
                <div class="produk-item-hints">
                    <span class="jumlah-info"></span>
                    <span class="harga-terakhir-info"></span>
                </div>
            `;
            wrapper.appendChild(div);

            initChoicesProduk(div.querySelector('.produk-select'));
            refreshDisabledOptions();
            renumberItems();
            hitungTotalKeseluruhan();

            rowIndex++;
        });

        // hapus baris produk (minimal tersisa satu baris)
        document.getElementById('items-wrapper').addEventListener('click', (e) => {
            if (!e.target.closest('.remove-row') || document.querySelectorAll('.item-row').length <= 1) return;
            e.target.closest('.item-row').remove();
            refreshDisabledOptions();
            renumberItems();
            hitungTotalKeseluruhan();
        });

        flatpickr('#tanggal-masuk-input', { locale: 'id', dateFormat: 'Y-m-d', altInput: true, altFormat: 'j M Y' });
    </script>
</x-app-layout>