<x-app-layout>
    <x-slot name="header"><h2 class="fw-bold mb-0" style="color:#0D3D5E;">Tambah Pengguna</h2></x-slot>

    <x-back-button route="pengguna.index" />

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}
        .izin-card{border:1px solid #E2EBF3;border-radius:10px;padding:10px 14px;margin-bottom:8px}
        .izin-card:last-child{margin-bottom:0}

        .password-field-wrapper{position:relative}
        .password-field-wrapper .form-control{padding-right:42px}
        .btn-toggle-password{position:absolute;top:50%;right:8px;transform:translateY(-50%);border:none;background:transparent;color:#6B7280;padding:4px 6px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:15px;line-height:1}
        .btn-toggle-password:hover{color:#1f638b}

        /* matikan ikon reveal bawaan Edge lama supaya tidak dobel dengan ikon custom */
        input[type="password"]::-ms-reveal, input[type="password"]::-ms-clear{display:none}
    </style>

    <div class="card border-0 shadow-sm" style="max-width:560px;">
        <div class="card-body p-4">
            <div class="form-section-label"><i class="bi bi-person-plus"></i> Informasi Akun</div>

            <form method="POST" action="{{ route('pengguna.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror">
                    @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Username (untuk login)</label>
                    <input type="text" name="username" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror">
                    @error('username') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Password</label>
                    <div class="password-field-wrapper">
                        <input type="password" name="password" id="password-input" class="form-control @error('password') is-invalid @enderror">
                        <button type="button" class="btn-toggle-password" id="toggle-password" tabindex="-1" aria-label="Tampilkan atau sembunyikan password"><i class="bi bi-eye"></i></button>
                    </div>
                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Role</label>
                    <select name="role" id="role-select" class="form-select @error('role') is-invalid @enderror">
                        <option value="">-- Pilih Role --</option>
                        <option value="staf_gudang" {{ old('role') === 'staf_gudang' ? 'selected' : '' }}>Staf Gudang</option>
                        <option value="sales" {{ old('role') === 'sales' ? 'selected' : '' }}>Sales</option>
                        <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner</option>
                    </select>
                    @error('role') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4" id="izin-tambahan-wrapper">
                    <label class="form-label fw-semibold">Hak Akses Tambahan</label>
                    <div class="izin-card">
                        <div class="form-check">
                            <input type="checkbox" name="hak_akses_tambahan[]" value="buat_so" class="form-check-input" id="izin-so" {{ in_array('buat_so', old('hak_akses_tambahan', [])) ? 'checked' : '' }}>
                            <label class="form-check-label" for="izin-so">Boleh membuat Sales Order</label>
                        </div>
                    </div>
                    <div class="izin-card">
                        <div class="form-check">
                            <input type="checkbox" name="hak_akses_tambahan[]" value="kelola_data" class="form-check-input" id="izin-data" {{ in_array('kelola_data', old('hak_akses_tambahan', [])) ? 'checked' : '' }}>
                            <label class="form-check-label" for="izin-data">Boleh kelola Produk/Pelanggan/Supplier</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn w-100 text-white d-flex align-items-center justify-content-center gap-2" style="background:#1f638b;"><i class="bi bi-check2-circle"></i> Simpan</button>
            </form>
        </div>
    </div>

    <script>
        // sembunyikan hak akses tambahan kalau role = owner (owner sudah otomatis akses semua)
        const roleSelect = document.getElementById('role-select');
        const izinWrapper = document.getElementById('izin-tambahan-wrapper');
        function toggleIzin() { izinWrapper.style.display = roleSelect.value === 'owner' ? 'none' : 'block'; }
        roleSelect.addEventListener('change', toggleIzin);
        toggleIzin();

        // tombol mata: tampilkan/sembunyikan password
        const togglePassword = document.getElementById('toggle-password');
        const passwordInput = document.getElementById('password-input');
        togglePassword.addEventListener('click', function () {
            const sedangTersembunyi = passwordInput.type === 'password';
            passwordInput.type = sedangTersembunyi ? 'text' : 'password';
            const ikon = this.querySelector('i').classList;
            ikon.toggle('bi-eye', !sedangTersembunyi); ikon.toggle('bi-eye-slash', sedangTersembunyi);
        });
    </script>
</x-app-layout>