<x-app-layout>
    <x-slot name="header"><h2 class="fw-bold mb-0" style="color:#0D3D5E;">Edit Customer</h2></x-slot>

    <x-back-button route="customer.index" />

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}
    </style>

    {{-- form ubah customer: nama toko, nomor HP, alamat (opsional) --}}
    <div class="card border-0 shadow-sm" style="max-width:560px;">
        <div class="card-body p-4">
            <div class="form-section-label"><i class="bi bi-person-lines-fill"></i> Informasi Pelanggan</div>

            <form method="POST" action="{{ route('customer.update', $customer) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Toko</label>
                    <input type="text" name="nama_toko" value="{{ old('nama_toko', $customer->nama_toko) }}" class="form-control @error('nama_toko') is-invalid @enderror">
                    @error('nama_toko') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nomor HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $customer->no_hp) }}" class="form-control @error('no_hp') is-invalid @enderror">
                    @error('no_hp') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Alamat <span class="text-muted fw-normal small">(opsional)</span></label>
                    <textarea name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="2">{{ old('alamat', $customer->alamat) }}</textarea>
                    @error('alamat') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;"><i class="bi bi-check2-circle"></i> Perbarui</button>
            </form>
        </div>
    </div>
</x-app-layout>