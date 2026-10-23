<x-app-layout>
    <x-slot name="header"><h2 class="fw-bold mb-0" style="color:#0D3D5E;">Kelola Profil</h2></x-slot>

    @include('layouts.partials.alert')

    <style>
        .form-section-label{display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#1f638b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:16px}
        .form-section-label i{font-size:14px}
        .info-readonly{background:#F7FBFD;border:1px solid #E2EBF3;border-radius:8px;padding:10px 14px;font-size:13.5px;color:#475569;margin-bottom:16px}
        .info-readonly strong{color:#0D3D5E}
        .username-warning{display:flex;align-items:flex-start;gap:8px;background:#FEF3E2;border:1px solid #FCE0B0;border-radius:8px;padding:8px 12px;font-size:12.5px;color:#92400E;margin-top:6px}
        .username-warning i{color:#D97706;margin-top:1px}
    </style>

    <div class="row g-3">
        {{-- kiri: ubah nama dan username --}}
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="form-section-label"><i class="bi bi-person"></i> Informasi Profil</div>

                    <div class="info-readonly d-flex justify-content-between">
                        <span>Role: <strong>{{ ucfirst(str_replace('_',' ',$user->role)) }}</strong></span>
                        <span>Bergabung sejak: <strong>{{ $user->created_at->format('d M Y') }}</strong></span>
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror">
                            @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" value="{{ old('username', $user->username) }}" class="form-control @error('username') is-invalid @enderror">
                            @error('username') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="username-warning mb-4"><i class="bi bi-exclamation-triangle-fill"></i> <span>Kalau username diubah, ingat baik-baik username barunya — itu yang perlu dipakai untuk login berikutnya.</span></div>

                        <button type="submit" class="btn text-white" style="background:#1f638b;">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- kanan: ganti password (error masuk bag "updatePassword") --}}
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="form-section-label"><i class="bi bi-shield-lock"></i> Ganti Password</div>

                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror">
                            @error('current_password', 'updatePassword') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Baru</label>
                            <input type="password" name="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror">
                            @error('password', 'updatePassword') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="form-control">
                        </div>

                        <button type="submit" class="btn text-white" style="background:#1f638b;">Ganti Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>