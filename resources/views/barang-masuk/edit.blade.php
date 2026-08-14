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

    <div class="card border-0 shadow-sm" style="max-width:800px;">
        <div class="card-body">
            <form method="POST" action="{{ route('barang-masuk.update', $barangMasuk) }}">
                @csrf
                @method('PUT')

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

                <label class="form-label fw-semibold">Daftar Produk Diterima</label>
                <div class="text-muted small mb-2">Jumlah dan harga diisi dalam satuan per dus. Harga otomatis terisi dari pembelian terakhir yang sudah dikonfirmasi &mdash; boleh diubah kalau harga sekarang berbeda.</div>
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
                        <div class="col-4">
                            <select name="items[{{ $i }}][product_id]" class="form-select produk-select @error('items.'.$i.'.product_id') is-invalid @enderror">
                                <option value="">-- Pilih Produk --</option>
                                @foreach($produk as $p)
                                    <option value="{{ $p->id }}" data-satuan="{{ $p->satuan }}" data-isi="{{ $p->isi_per_satuan }}"
                                        {{ ($item['product_id'] ?? '') == $p->id ? 'selected' : '' }}>{{ $p->nama_tampil }} ({{ $p->satuan }})</option>
                                @endforeach
                            </select>
                            @error('items.'.$i.'.product_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-3">
                            <input type="number" name="items[{{ $i }}][jumlah]" value="{{ $item['jumlah'] ?? '' }}"
                                   placeholder="Jumlah" class="form-control jumlah-input @error('items.'.$i.'.jumlah') is-invalid @enderror">
                            @error('items.'.$i.'.jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text jumlah-info"></div>
                        </div>
                        <div class="col-4">
                            <input type="number" name="items[{{ $i }}][harga_satuan]" value="{{ $item['harga_satuan'] ?? '' }}"
                                   placeholder="Harga beli/satuan" class="form-control harga-input @error('items.'.$i.'.harga_satuan') is-invalid @enderror">
                            @error('items.'.$i.'.harga_satuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text harga-terakhir-info"></div>
                        </div>
                        <div class="col-1 d-flex align-items-start pt-1">
                            <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="bi bi-trash"></i></button>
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
          if (hargaTerakhirProduk) {
              hargaInfo.textContent = `Harga beli terakhir: Rp${Number(hargaTerakhirProduk).toLocaleString('id-ID')} / ${satuan}`;
              if (isPerubahanUser) {
                  hargaInput.value = hargaTerakhirProduk;
              }
          } else {
              hargaInfo.textContent = '';
              if (isPerubahanUser) {
                  hargaInput.value = '';
              }
          }
      }

        function refreshDisabledOptions() {
            const rows = document.querySelectorAll('.item-row');
            const terpilih = Array.from(rows)
                .map(r => r.querySelector('.produk-select').value)
                .filter(v => v);

            rows.forEach(row => {
                const select = row.querySelector('.produk-select');
                const nilaiSaatIni = select.value;
                Array.from(select.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.disabled = terpilih.includes(opt.value) && opt.value !== nilaiSaatIni;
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

        document.getElementById('tambah-baris').addEventListener('click', () => {
            const wrapper = document.getElementById('items-wrapper');
            const div = document.createElement('div');
            div.className = 'row g-2 mb-2 item-row align-items-start';
            div.innerHTML = `
                <div class="col-4">
                    <select name="items[${rowIndex}][product_id]" class="form-select produk-select">${productOptionsHtml}</select>
                </div>
                <div class="col-3">
                    <input type="number" name="items[${rowIndex}][jumlah]" placeholder="Jumlah" class="form-control jumlah-input">
                    <div class="form-text jumlah-info"></div>
                </div>
                <div class="col-4">
                    <input type="number" name="items[${rowIndex}][harga_satuan]" placeholder="Harga beli/satuan" class="form-control harga-input">
                    <div class="form-text harga-terakhir-info"></div>
                </div>
                <div class="col-1 d-flex align-items-start pt-1">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="bi bi-trash"></i></button>
                </div>
            `;
            wrapper.appendChild(div);
            refreshDisabledOptions();
            rowIndex++;
        });

        document.getElementById('items-wrapper').addEventListener('click', (e) => {
            if (e.target.closest('.remove-row')) {
                const rows = document.querySelectorAll('.item-row');
                if (rows.length > 1) {
                    e.target.closest('.item-row').remove();
                    refreshDisabledOptions();
                }
            }
        });
    </script>
</x-app-layout>