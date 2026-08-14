<x-app-layout>
    <x-slot name="header">
        <x-page-header
            icon="bi-cart-plus"
            title="Buat Sales Order"
            description="Buat pesanan penjualan baru untuk pelanggan." />
    </x-slot>

    <x-back-button route="sales-order.index" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}

        .produk-item-card{border:1px solid #E2EBF3;border-radius:10px;padding:14px 16px;margin-bottom:12px;background:#FAFCFD}
        .produk-item-number{width:24px;height:24px;border-radius:50%;background:#EAF3F8;color:#1f638b;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:3px}
        .produk-item-subtotal{font-size:13px;color:#6B7280;text-align:right;margin-top:10px;padding-top:10px;border-top:1px dashed #E2EBF3}
        .produk-item-subtotal strong{color:#0D3D5E}

        .btn-tambah-produk{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;border:1.5px dashed #B9D3E0;background:#F7FBFD;color:#1f638b;font-weight:600;font-size:14px;border-radius:10px;padding:10px;transition:background .15s ease,border-color .15s ease}
        .btn-tambah-produk:hover{background:#EAF3F8;border-color:#1f638b}

        .total-keseluruhan{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;background:#F0F8FF;border-radius:10px;margin:16px 0}
        .total-keseluruhan .label{font-size:13px;color:#6B7280;font-weight:600}
        .total-keseluruhan .value{font-size:18px;font-weight:700;color:#1f638b}

        .daftar-perubahan-harga .list-group-item{border-color:#E2EBF3;font-size:14px}
        .daftar-perubahan-harga .harga-lama{color:#9ca3af;text-decoration:line-through;margin-right:6px}
        .daftar-perubahan-harga .harga-baru{color:#1f638b;font-weight:700}
    </style>

    <div class="card border-0 shadow-sm" style="max-width:900px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('sales-order.store') }}" id="form-sales-order">
                @csrf

                <div class="form-section-label"><i class="bi bi-person-lines-fill"></i> Informasi Pesanan</div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Pelanggan</label>
                        <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror">
                            <option value="">-- Pilih Pelanggan --</option>
                            @foreach($customer as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->nama_toko }}</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Petugas Ditugaskan</label>
                        <select name="assigned_to" id="assigned-to-select" class="form-select @error('assigned_to') is-invalid @enderror">
                            <option value="">-- Pilih Petugas --</option>
                            @foreach($staf as $s)
                                <option value="{{ $s->id }}" {{ old('assigned_to') == $s->id ? 'selected' : '' }}>{{ $s->name }} ({{ ucfirst(str_replace('_',' ',$s->role)) }})</option>
                            @endforeach
                        </select>
                        @error('assigned_to') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tanggal Pengiriman</label>
                        <input type="date" name="tanggal_pengiriman" value="{{ old('tanggal_pengiriman') }}"
                            class="form-control @error('tanggal_pengiriman') is-invalid @enderror">
                        @error('tanggal_pengiriman') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Catatan <span class="text-muted fw-normal small">(opsional)</span></label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" class="form-control" placeholder="Contoh: kirim pagi hari, konfirmasi dulu sebelum antar, dll.">
                </div>

                <hr class="mb-4">

                <div class="form-section-label"><i class="bi bi-box-seam"></i> Daftar Produk Dipesan</div>
                @error('produk') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

                <div id="items-wrapper">
                    @php $oldItems = old('produk', [['product_id' => '', 'jumlah' => '', 'harga_satuan' => '']]); @endphp
                    @foreach($oldItems as $i => $item)
                    <div class="produk-item-card item-row">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <div class="produk-item-number">{{ $i + 1 }}</div>
                            <div class="flex-grow-1">
                                <select name="produk[{{ $i }}][product_id]" class="form-select produk-select @error('produk.'.$i.'.product_id') is-invalid @enderror">
                                    <option value="">-- Pilih Produk --</option>
                                    @foreach($produk as $p)
                                        <option value="{{ $p->id }}" {{ ($item['product_id'] ?? '') == $p->id ? 'selected' : '' }}>{{ $p->nama_tampil }} ({{ $p->satuan }})</option>
                                    @endforeach
                                </select>
                                @error('produk.'.$i.'.product_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                <div class="form-text stok-info"></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Hapus produk ini">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" name="produk[{{ $i }}][jumlah]" value="{{ $item['jumlah'] ?? '' }}"
                                       placeholder="Jumlah" class="form-control jumlah-input @error('produk.'.$i.'.jumlah') is-invalid @enderror">
                                @error('produk.'.$i.'.jumlah') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <input type="number" name="produk[{{ $i }}][harga_satuan]" value="{{ $item['harga_satuan'] ?? '' }}"
                                       placeholder="Harga satuan" class="form-control harga-input @error('produk.'.$i.'.harga_satuan') is-invalid @enderror">
                                @error('produk.'.$i.'.harga_satuan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="produk-item-subtotal">Subtotal: <strong class="subtotal-value">Rp0</strong></div>
                    </div>
                    @endforeach
                </div>

                <button type="button" id="tambah-baris" class="btn-tambah-produk mb-3">
                    <i class="bi bi-plus-lg"></i> Tambah Produk
                </button>

                <div class="total-keseluruhan">
                    <span class="label">Total Keseluruhan</span>
                    <span class="value" id="total-keseluruhan-value">Rp0</span>
                </div>

                <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;">
                    <i class="bi bi-check2-circle"></i> Simpan Sales Order
                </button>
            </form>
        </div>
    </div>

    <!-- Modal konfirmasi harga khusus: muncul kalau ada harga_satuan yang beda dari harga khusus/harga jual yang lagi berlaku -->
    <div class="modal fade" id="modal-konfirmasi-harga" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" style="color:#0D3D5E;">
                        <i class="bi bi-tag me-2" style="color:#1f638b;"></i>Terapkan Harga Khusus?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Harga yang kamu masukkan berbeda dari harga khusus/harga jual yang berlaku untuk pelanggan ini.
                        Terapkan harga baru ini sebagai harga khusus, supaya jadi harga default lagi untuk pelanggan ini di transaksi berikutnya?
                    </p>
                    <ul id="daftar-perubahan-harga" class="list-group list-group-flush daftar-perubahan-harga mb-0"></ul>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" id="btn-lewati-harga-khusus" class="btn btn-outline-secondary">
                        Lewati, Simpan SO Saja
                    </button>
                    <button type="button" id="btn-terapkan-harga-khusus" class="btn text-white" style="background:#1f638b;">
                        <i class="bi bi-check2-circle"></i> Terapkan &amp; Simpan SO
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        // Peta harga khusus per pelanggan: { "customerId-productId": harga_khusus }
        const hargaKhusus = {};
        @foreach($hargaKhusus as $hk)
            hargaKhusus["{{ $hk->customer_id }}-{{ $hk->product_id }}"] = {{ $hk->harga_khusus }};
        @endforeach

        const semuaProduk = {!! $produk->map(fn($p) => [
            'id' => (string) $p->id,
            'label' => $p->nama_tampil.' ('.$p->satuan.')',
            'stok' => $p->stok,
            'hargaDefault' => $p->harga_default,
        ])->values()->toJson() !!};
        const produkMap = Object.fromEntries(semuaProduk.map(p => [p.id, p]));

        let rowIndex = {{ count($oldItems) }};

        new Choices(document.getElementById('customer_id'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });
        new Choices(document.getElementById('assigned-to-select'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        function initChoicesProduk(selectEl) {
            const instance = new Choices(selectEl, {
                searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
            });
            selectEl._choicesInstance = instance;
            return instance;
        }
        document.querySelectorAll('.produk-select').forEach(initChoicesProduk);

        function isiHargaOtomatis(row, isPerubahanUser = false) {
            const customerId = document.getElementById('customer_id').value;
            const select = row.querySelector('.produk-select');
            const productId = select.value;
            const hargaInput = row.querySelector('.harga-input');
            const stokInfo = row.querySelector('.stok-info');

            if (!productId || !produkMap[productId]) {
                stokInfo.textContent = '';
                return;
            }

            const { stok, hargaDefault } = produkMap[productId];
            stokInfo.textContent = `Stok tersedia: ${stok} dus`;

            if (isPerubahanUser) {
                const kunci = `${customerId}-${productId}`;
                // Harga khusus (kalau ada utk pelanggan ini) jadi prioritas, else harga jual
                hargaInput.value = hargaKhusus[kunci] ?? hargaDefault;
            }
        }

        function refreshDisabledOptions() {
            const rows = document.querySelectorAll('.item-row');
            const terpilih = Array.from(rows).map(r => r.querySelector('.produk-select').value).filter(v => v);

            rows.forEach(row => {
                const select = row.querySelector('.produk-select');
                const instance = select._choicesInstance;
                if (!instance) return;

                const nilaiSaatIni = select.value;
                const daftarChoices = [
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

        function renumberItems() {
            document.querySelectorAll('.item-row').forEach((row, idx) => {
                const badge = row.querySelector('.produk-item-number');
                if (badge) badge.textContent = idx + 1;
            });
        }

        function hitungSubtotal(row) {
            const jumlah = parseFloat(row.querySelector('.jumlah-input').value) || 0;
            const harga = parseFloat(row.querySelector('.harga-input').value) || 0;
            const subtotal = jumlah * harga;
            const el = row.querySelector('.subtotal-value');
            if (el) el.textContent = `Rp${subtotal.toLocaleString('id-ID')}`;
            return subtotal;
        }

        function hitungTotalKeseluruhan() {
            let total = 0;
            document.querySelectorAll('.item-row').forEach(row => { total += hitungSubtotal(row); });
            const el = document.getElementById('total-keseluruhan-value');
            if (el) el.textContent = `Rp${total.toLocaleString('id-ID')}`;
        }

        document.getElementById('customer_id').addEventListener('change', () => {
            document.querySelectorAll('.item-row').forEach(row => isiHargaOtomatis(row, true));
            hitungTotalKeseluruhan();
        });

        document.getElementById('items-wrapper').addEventListener('change', (e) => {
            if (e.target.classList.contains('produk-select')) {
                isiHargaOtomatis(e.target.closest('.item-row'), true);
                refreshDisabledOptions();
                hitungTotalKeseluruhan();
            }
        });

        document.getElementById('items-wrapper').addEventListener('input', (e) => {
            if (e.target.classList.contains('jumlah-input') || e.target.classList.contains('harga-input')) {
                hitungTotalKeseluruhan();
            }
        });

        document.querySelectorAll('.item-row').forEach(row => isiHargaOtomatis(row, false));
        refreshDisabledOptions();
        renumberItems();
        hitungTotalKeseluruhan();

        document.getElementById('tambah-baris').addEventListener('click', () => {
            const wrapper = document.getElementById('items-wrapper');
            const div = document.createElement('div');
            div.className = 'produk-item-card item-row';
            div.innerHTML = `
                <div class="d-flex align-items-start gap-2 mb-3">
                    <div class="produk-item-number"></div>
                    <div class="flex-grow-1">
                        <select name="produk[${rowIndex}][product_id]" class="form-select produk-select"></select>
                        <div class="form-text stok-info"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Hapus produk ini">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <input type="number" name="produk[${rowIndex}][jumlah]" placeholder="Jumlah" class="form-control jumlah-input">
                    </div>
                    <div class="col-6">
                        <input type="number" name="produk[${rowIndex}][harga_satuan]" placeholder="Harga satuan" class="form-control harga-input">
                    </div>
                </div>
                <div class="produk-item-subtotal">Subtotal: <strong class="subtotal-value">Rp0</strong></div>
            `;
            wrapper.appendChild(div);

            initChoicesProduk(div.querySelector('.produk-select'));
            refreshDisabledOptions();
            renumberItems();
            hitungTotalKeseluruhan();

            rowIndex++;
        });

        document.getElementById('items-wrapper').addEventListener('click', (e) => {
            if (e.target.closest('.remove-row')) {
                const rows = document.querySelectorAll('.item-row');
                if (rows.length > 1) {
                    e.target.closest('.item-row').remove();
                    refreshDisabledOptions();
                    renumberItems();
                    hitungTotalKeseluruhan();
                }
            }
        });

        // ================= Konfirmasi Harga Khusus =================
        // Kalau harga_satuan yang diisi user beda dari harga referensi (harga khusus yang lagi
        // berlaku, atau harga jual default kalau belum ada harga khusus), tampilkan modal
        // konfirmasi dulu sebelum SO benar-benar disimpan.

        const formSalesOrder = document.getElementById('form-sales-order');
        const modalKonfirmasiEl = document.getElementById('modal-konfirmasi-harga');
        let formSudahDikonfirmasi = false;
        let perubahanHargaTerakhir = [];
        let modalKonfirmasiInstance = null;

        // PENTING: bootstrap.bundle.min.js dimuat di paling bawah app.blade.php, SETELAH
        // konten halaman ini di-render. Kalau instance modal dibuat langsung di sini (top-level),
        // "bootstrap" belum ke-load dan bikin ReferenceError yang menghentikan seluruh script di
        // bawahnya. Makanya instance-nya baru dibuat pas benar-benar dipakai (saat submit).
        function modalKonfirmasi() {
            if (!modalKonfirmasiInstance) {
                modalKonfirmasiInstance = new bootstrap.Modal(modalKonfirmasiEl);
            }
            return modalKonfirmasiInstance;
        }

        function ambilHargaReferensi(customerId, productId) {
            if (!customerId || !productId || !produkMap[productId]) return null;
            const kunci = `${customerId}-${productId}`;
            return hargaKhusus[kunci] ?? produkMap[productId].hargaDefault;
        }

        function cariPerubahanHarga() {
            const customerId = document.getElementById('customer_id').value;
            const perubahan = [];

            document.querySelectorAll('.item-row').forEach(row => {
                const productId = row.querySelector('.produk-select').value;
                const hargaInput = row.querySelector('.harga-input');
                const hargaBaru = parseInt(hargaInput.value, 10);

                if (!productId || !customerId || !hargaBaru || !produkMap[productId]) return;

                // Harga yang udah melebihi harga jual default itu gak valid sama sekali (baik buat
                // SO biasa maupun buat dijadiin harga khusus). Jangan ditawarin lewat modal ini —
                // biarkan submit jalan normal, validasi server yang udah ada bakal nolak & nampilin
                // pesan error di baris tersebut (atribut is-invalid + invalid-feedback di Blade).
                if (hargaBaru > produkMap[productId].hargaDefault) return;

                const referensi = ambilHargaReferensi(customerId, productId);
                if (referensi !== null && hargaBaru !== referensi) {
                    perubahan.push({
                        row,
                        produkNama: produkMap[productId].label,
                        hargaLama: referensi,
                        hargaBaru,
                    });
                }
            });

            return perubahan;
        }

        function tampilkanModalKonfirmasi(perubahan) {
            const daftarEl = document.getElementById('daftar-perubahan-harga');
            daftarEl.innerHTML = perubahan.map(p => `
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <span>${p.produkNama}</span>
                    <span>
                        <span class="harga-lama">Rp${p.hargaLama.toLocaleString('id-ID')}</span>
                        <i class="bi bi-arrow-right text-muted mx-1"></i>
                        <span class="harga-baru">Rp${p.hargaBaru.toLocaleString('id-ID')}</span>
                    </span>
                </li>
            `).join('');

            modalKonfirmasi().show();
        }

        function lanjutkanSubmit() {
            modalKonfirmasi().hide();
            formSudahDikonfirmasi = true;
            formSalesOrder.requestSubmit();
        }

        formSalesOrder.addEventListener('submit', (e) => {
            if (formSudahDikonfirmasi) return;

            const perubahan = cariPerubahanHarga();
            if (perubahan.length === 0) return;

            e.preventDefault();
            perubahanHargaTerakhir = perubahan;
            tampilkanModalKonfirmasi(perubahan);
        });

        document.getElementById('btn-terapkan-harga-khusus').addEventListener('click', () => {
            perubahanHargaTerakhir.forEach(p => {
                const namaSelect = p.row.querySelector('.produk-select').getAttribute('name');
                const idxMatch = namaSelect.match(/produk\[(\d+)\]/);
                if (!idxMatch) return;

                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = `produk[${idxMatch[1]}][update_harga_khusus]`;
                hiddenInput.value = '1';
                p.row.appendChild(hiddenInput);
            });

            lanjutkanSubmit();
        });

        document.getElementById('btn-lewati-harga-khusus').addEventListener('click', () => {
            lanjutkanSubmit();
        });
    </script>
</x-app-layout>