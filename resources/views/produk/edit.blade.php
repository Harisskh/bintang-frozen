<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Edit Produk</h2>
    </x-slot>

    <x-back-button route="produk.index" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}
    </style>

    <div class="card border-0 shadow-sm" style="max-width:560px;">
        <div class="card-body p-4">
            <div class="form-section-label"><i class="bi bi-box-seam"></i> Informasi Produk</div>

            <form method="POST" action="{{ route('produk.update', $produk) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Produk</label>
                    <input type="text" name="nama_produk" value="{{ old('nama_produk', $produk->nama_produk) }}" class="form-control @error('nama_produk') is-invalid @enderror">
                    @error('nama_produk') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Kategori</label>
                    @php $kategoriLama = old('kategori', $produk->kategori); @endphp
                    <select id="kategori-select" class="form-select">
                        @foreach($daftarKategori as $kat)
                            <option value="{{ $kat }}" {{ $kategoriLama === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                        <option value="__baru__" {{ !$daftarKategori->contains($kategoriLama) ? 'selected' : '' }}>+ Tambah kategori baru...</option>
                    </select>
                    <div id="kategori-baru-wrapper" class="mt-2" style="display:{{ !$daftarKategori->contains($kategoriLama) ? 'block' : 'none' }};">
                        <input type="text" id="kategori-baru-input" class="form-control" placeholder="Nama kategori baru"
                               value="{{ !$daftarKategori->contains($kategoriLama) ? $kategoriLama : '' }}">
                    </div>
                    <input type="hidden" name="kategori" id="kategori-real-input" value="{{ $kategoriLama }}">
                    @error('kategori') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Satuan</label>
                            <select name="satuan" id="satuan-select" class="form-select @error('satuan') is-invalid @enderror">
                                <option value="dus" {{ old('satuan', $produk->satuan) === 'dus' ? 'selected' : '' }}>Dus</option>
                                <option value="ball" {{ old('satuan', $produk->satuan) === 'ball' ? 'selected' : '' }}>Ball</option>
                                <option value="karung" {{ old('satuan', $produk->satuan) === 'karung' ? 'selected' : '' }}>Karung</option>
                            </select>
                            @error('satuan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Isi per Satuan</label>
                            <input type="number" name="isi_per_satuan" value="{{ old('isi_per_satuan', $produk->isi_per_satuan) }}" class="form-control @error('isi_per_satuan') is-invalid @enderror">
                            <div class="form-text">Berapa pcs dalam 1 satuan di atas</div>
                            @error('isi_per_satuan') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Harga Jual</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white">Rp</span>
                        <input type="number" name="harga_default" value="{{ old('harga_default', $produk->harga_default) }}" class="form-control @error('harga_default') is-invalid @enderror">
                    </div>
                    @error('harga_default') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;">
                    <i class="bi bi-check2-circle"></i> Perbarui
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('kategori-select'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });
        new Choices(document.getElementById('satuan-select'), {
            searchEnabled: false, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        const kategoriSelect = document.getElementById('kategori-select');
        const kategoriBaruWrapper = document.getElementById('kategori-baru-wrapper');
        const kategoriBaruInput = document.getElementById('kategori-baru-input');
        const kategoriRealInput = document.getElementById('kategori-real-input');

        function syncKategori() {
            if (kategoriSelect.value === '__baru__') {
                kategoriBaruWrapper.style.display = 'block';
                kategoriRealInput.value = kategoriBaruInput.value;
            } else {
                kategoriBaruWrapper.style.display = 'none';
                kategoriRealInput.value = kategoriSelect.value;
            }
        }

        kategoriSelect.addEventListener('change', syncKategori);
        kategoriBaruInput.addEventListener('input', syncKategori);
        syncKategori();
    </script>
</x-app-layout>