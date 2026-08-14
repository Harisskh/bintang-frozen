<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Buat Penyesuaian Stok</h2>
    </x-slot>

    <x-back-button route="penyesuaian-stok.index" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}

        .jenis-toggle{display:flex;gap:10px}
        .jenis-toggle-input{position:absolute;opacity:0;pointer-events:none}
        .jenis-toggle-label{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;padding:12px;border:1.5px solid #E2EBF3;border-radius:10px;font-weight:600;font-size:14px;color:#6B7280;cursor:pointer;transition:all .15s ease}
        .jenis-toggle-input:checked + .jenis-toggle-red{border-color:#DC2626;background:#FDECEC;color:#B91C1C}
        .jenis-toggle-input:checked + .jenis-toggle-green{border-color:#16A34A;background:#E7F6EC;color:#15803D}

        .preview-label{font-size:11px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:.04em;margin-bottom:3px}
        .preview-produk-value{font-size:15px;font-weight:700;color:#0D3D5E}
        .preview-flow{display:flex;align-items:center;gap:10px;margin:14px 0}
        .preview-flow-item{flex:1;background:#F7FBFD;border:1px solid #E2EBF3;border-radius:8px;padding:10px 12px;text-align:center}
        .preview-flow-value{font-size:16px;font-weight:700;color:#0D3D5E}
        .preview-flow-value-negative{color:#DC2626 !important}
        .preview-flow-arrow{font-size:20px;color:#9CA3AF;flex-shrink:0}
        .preview-delta{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600}
        .preview-delta-value{font-size:15px;font-weight:700}
        .preview-delta-red{background:#FDECEC;color:#B91C1C}
        .preview-delta-green{background:#E7F6EC;color:#15803D}
    </style>

    <div class="row g-3">
        {{-- Kolom kiri: Pratinjau --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm" style="position:sticky; top:16px;">
                <div class="card-body">
                    <div class="form-section-label"><i class="bi bi-eye"></i> Pratinjau Perubahan</div>
                    <div id="preview-empty" class="text-muted small">Pilih produk dan isi jumlah untuk melihat pratinjau.</div>
                    <div id="preview-box" style="display:none;">
                        <div class="preview-label">Produk</div>
                        <div class="preview-produk-value mb-1" id="preview-produk">-</div>

                        <div class="preview-flow">
                            <div class="preview-flow-item">
                                <div class="preview-label">Stok Sekarang</div>
                                <div class="preview-flow-value" id="preview-sebelum">-</div>
                            </div>
                            <i class="bi bi-arrow-right-short preview-flow-arrow"></i>
                            <div class="preview-flow-item">
                                <div class="preview-label">Stok Setelah</div>
                                <div class="preview-flow-value" id="preview-sesudah">-</div>
                            </div>
                        </div>

                        <div class="preview-delta" id="preview-delta-wrap">
                            <span id="preview-label-jumlah">Dikurangi</span>
                            <span class="preview-delta-value" id="preview-jumlah">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom kanan: Form --}}
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('penyesuaian-stok.store') }}">
                        @csrf

                        <div class="form-section-label"><i class="bi bi-box-seam"></i> Detail Penyesuaian</div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Produk</label>
                            <select name="product_id" id="product-select" class="form-select @error('product_id') is-invalid @enderror">
                                <option value="">-- Pilih Produk --</option>
                                @foreach($produk as $p)
                                    <option value="{{ $p->id }}" data-nama="{{ $p->nama_tampil }}" data-stok="{{ $p->stok }}" data-satuan="{{ $p->satuan }}" {{ old('product_id') == $p->id ? 'selected' : '' }}>
                                        {{ $p->nama_tampil }}
                                    </option>
                                @endforeach
                            </select>
                            @error('product_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block">Jenis Penyesuaian</label>
                            <div class="jenis-toggle">
                                <input type="radio" name="jenis_penyesuaian" value="pengurangan" id="jenis-kurang" class="jenis-toggle-input"
                                       {{ old('jenis_penyesuaian', 'pengurangan') === 'pengurangan' ? 'checked' : '' }}>
                                <label for="jenis-kurang" class="jenis-toggle-label jenis-toggle-red">
                                    <i class="bi bi-dash-circle"></i> Pengurangan
                                </label>

                                <input type="radio" name="jenis_penyesuaian" value="penambahan" id="jenis-tambah" class="jenis-toggle-input"
                                       {{ old('jenis_penyesuaian') === 'penambahan' ? 'checked' : '' }}>
                                <label for="jenis-tambah" class="jenis-toggle-label jenis-toggle-green">
                                    <i class="bi bi-plus-circle"></i> Penambahan
                                </label>
                            </div>
                            @error('jenis_penyesuaian') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" id="jumlah-label">Jumlah Dikurangi</label>
                                <input type="number" name="jumlah" id="jumlah-input" value="{{ old('jumlah') }}" class="form-control @error('jumlah') is-invalid @enderror">
                                @error('jumlah') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tanggal Penyesuaian</label>
                                <input type="date" name="tanggal_penyesuaian" value="{{ old('tanggal_penyesuaian', now()->format('Y-m-d')) }}" class="form-control @error('tanggal_penyesuaian') is-invalid @enderror">
                                @error('tanggal_penyesuaian') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <hr class="mb-4">

                        <div class="form-section-label"><i class="bi bi-chat-square-text"></i> Alasan</div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kategori Alasan</label>
                            <select name="kategori_alasan" id="kategori-select" class="form-select @error('kategori_alasan') is-invalid @enderror">
                                <option value="">-- Pilih Kategori --</option>
                                <option value="keperluan_sendiri" {{ old('kategori_alasan') === 'keperluan_sendiri' ? 'selected' : '' }}>Keperluan Sendiri (Toko)</option>
                                <option value="rusak" {{ old('kategori_alasan') === 'rusak' ? 'selected' : '' }}>Barang Rusak/Tidak Layak</option>
                                <option value="koreksi_selisih" {{ old('kategori_alasan') === 'koreksi_selisih' ? 'selected' : '' }}>Koreksi Selisih Stok</option>
                                <option value="lainnya" {{ old('kategori_alasan') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                            @error('kategori_alasan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                Keterangan <span class="text-muted fw-normal small" id="keterangan-optional-tag">(opsional)</span>
                            </label>
                            <textarea name="alasan_penyesuaian" id="keterangan-input" class="form-control @error('alasan_penyesuaian') is-invalid @enderror" rows="2" placeholder="Contoh: sample dicoba calon pelanggan, kemasan sobek, dll.">{{ old('alasan_penyesuaian') }}</textarea>
                            @error('alasan_penyesuaian') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;">
                            <i class="bi bi-check2-circle"></i> Simpan Penyesuaian
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('product-select'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        new Choices(document.getElementById('kategori-select'), {
            searchEnabled: false, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        const productSelect = document.getElementById('product-select');
        const jumlahInput = document.getElementById('jumlah-input');
        const jumlahLabel = document.getElementById('jumlah-label');
        const jenisKurang = document.getElementById('jenis-kurang');
        const jenisTambah = document.getElementById('jenis-tambah');
        const kategoriSelect = document.getElementById('kategori-select');
        const keteranganTag = document.getElementById('keterangan-optional-tag');

        const previewEmpty = document.getElementById('preview-empty');
        const previewBox = document.getElementById('preview-box');
        const previewProduk = document.getElementById('preview-produk');
        const previewSebelum = document.getElementById('preview-sebelum');
        const previewLabelJumlah = document.getElementById('preview-label-jumlah');
        const previewJumlah = document.getElementById('preview-jumlah');
        const previewSesudah = document.getElementById('preview-sesudah');
        const previewDeltaWrap = document.getElementById('preview-delta-wrap');

        function isPengurangan() {
            return jenisKurang.checked;
        }

        function updateLabels() {
            if (isPengurangan()) {
                jumlahLabel.textContent = 'Jumlah Dikurangi';
                previewLabelJumlah.textContent = 'Dikurangi';
            } else {
                jumlahLabel.textContent = 'Jumlah Ditambahkan';
                previewLabelJumlah.textContent = 'Ditambahkan';
            }
        }

        function updatePreview() {
            updateLabels();

            // Choices.js gak pernah dipanggil setChoices() di sini, jadi elemen <option>
            // asli beserta data-attribute-nya tetap utuh dan bisa dibaca langsung.
            const opt = productSelect.options[productSelect.selectedIndex];
            const stok = parseInt(opt?.dataset?.stok);
            const satuan = opt?.dataset?.satuan || '';
            const nama = opt?.dataset?.nama || '';
            const jumlah = parseInt(jumlahInput.value) || 0;

            if (isNaN(stok) || jumlahInput.value === '') {
                previewEmpty.style.display = 'block';
                previewBox.style.display = 'none';
                return;
            }

            previewEmpty.style.display = 'none';
            previewBox.style.display = 'block';

            previewProduk.textContent = nama;
            previewSebelum.textContent = `${stok} ${satuan}`;
            previewJumlah.textContent = `${isPengurangan() ? '-' : '+'}${jumlah} ${satuan}`;
            previewDeltaWrap.className = 'preview-delta ' + (isPengurangan() ? 'preview-delta-red' : 'preview-delta-green');

            const sesudah = isPengurangan() ? stok - jumlah : stok + jumlah;
            previewSesudah.textContent = `${sesudah} ${satuan}`;
            previewSesudah.classList.toggle('preview-flow-value-negative', sesudah < 0);
        }

        function updateKeteranganTag() {
            keteranganTag.style.display = kategoriSelect.value === 'lainnya' ? 'none' : 'inline';
        }

        productSelect.addEventListener('change', updatePreview);
        jumlahInput.addEventListener('input', updatePreview);
        jenisKurang.addEventListener('change', updatePreview);
        jenisTambah.addEventListener('change', updatePreview);
        kategoriSelect.addEventListener('change', updateKeteranganTag);

        updatePreview();
        updateKeteranganTag();
    </script>
</x-app-layout>