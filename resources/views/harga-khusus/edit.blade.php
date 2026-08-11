<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-bold mb-0" style="color:#0D3D5E;">Edit Harga Khusus</h2>
    </x-slot>

    <a href="{{ route('customer.show', $customerPrice->customer_id) }}" class="btn btn-outline-secondary btn-sm mb-3">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}
    </style>

    <div class="card border-0 shadow-sm" style="max-width:560px;">
        <div class="card-body p-4">
            <div class="form-section-label"><i class="bi bi-tag"></i> Detail Harga Khusus</div>

            <form method="POST" action="{{ route('harga-khusus.update', $customerPrice) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-semibold">Pelanggan</label>
                    <select name="customer_id" id="customer-select" class="form-select @error('customer_id') is-invalid @enderror">
                        @foreach($customer as $c)
                            <option value="{{ $c->id }}" {{ old('customer_id', $customerPrice->customer_id) == $c->id ? 'selected' : '' }}>{{ $c->nama_toko }}</option>
                        @endforeach
                    </select>
                    @error('customer_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Produk</label>
                    <select name="product_id" id="product-select" class="form-select @error('product_id') is-invalid @enderror">
                        @foreach($produk as $p)
                            <option value="{{ $p->id }}" data-harga="{{ $p->harga_default }}" {{ old('product_id', $customerPrice->product_id) == $p->id ? 'selected' : '' }}>{{ $p->nama_tampil }}</option>
                        @endforeach
                    </select>
                    @error('product_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div class="form-text" id="harga-default-info"></div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Harga Khusus</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white">Rp</span>
                        <input type="number" name="harga_khusus" value="{{ old('harga_khusus', $customerPrice->harga_khusus) }}" class="form-control @error('harga_khusus') is-invalid @enderror">
                    </div>
                    @error('harga_khusus') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;">
                    <i class="bi bi-check2-circle"></i> Perbarui
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        new Choices(document.getElementById('customer-select'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });
        new Choices(document.getElementById('product-select'), {
            searchEnabled: true, itemSelectText: '', shouldSort: false, placeholder: true,
        });

        const productSelect = document.getElementById('product-select');
        const hargaInfo = document.getElementById('harga-default-info');

        function tampilkanHargaDefault() {
            const opt = productSelect.options[productSelect.selectedIndex];
            const harga = opt?.dataset?.harga;
            hargaInfo.textContent = harga ? `Harga default: Rp${Number(harga).toLocaleString('id-ID')}` : '';
        }

        productSelect.addEventListener('change', tampilkanHargaDefault);
        tampilkanHargaDefault();
    </script>
</x-app-layout>