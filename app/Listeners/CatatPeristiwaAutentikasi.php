<?php

namespace App\Listeners;

use App\Support\SecurityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;

/** Catat kejadian login/logout bawaan Laravel ke Log Keamanan (method "handle*" terdaftar otomatis; password tidak dicatat). */
class CatatPeristiwaAutentikasi
{
    public function handleLogin(Login $event): void
    {
        $data = $this->dataUser($event->user) + ['ingat_saya' => $event->remember ? 'ya' : null];

        // event Login tetap terpicu untuk akun nonaktif (is_active baru dicek setelah attempt), jangan dicatat "berhasil"
        SecurityLog::catat($this->nonaktif($event->user) ? 'LOGIN_AKUN_NONAKTIF' : 'LOGIN_BERHASIL', $data);
    }

    public function handleFailed(Failed $event): void
    {
        SecurityLog::catat('LOGIN_GAGAL', [
            'user_id'  => $event->user?->getAuthIdentifier(),
            'username' => $event->credentials['username'] ?? $event->credentials['email'] ?? null,
            'akun'     => $event->user ? 'terdaftar' : 'tidak_terdaftar',
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        SecurityLog::catat('LOGIN_DIKUNCI', ['username' => $event->request->input('username')], $event->request);
    }

    public function handleLogout(Logout $event): void
    {
        // logout akun nonaktif sudah tercatat sebagai LOGIN_AKUN_NONAKTIF, baris LOGOUT tambahan hanya noise
        if (! $this->nonaktif($event->user)) {
            SecurityLog::catat('LOGOUT', $this->dataUser($event->user));
        }
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        SecurityLog::catat('PASSWORD_DIRESET', $this->dataUser($event->user));
    }

    /** Akun nonaktif (is_active = false); akun tanpa kolom is_active dianggap aktif. */
    private function nonaktif(?Authenticatable $user): bool
    {
        return $user && ! ($user->is_active ?? true);
    }

    /** Data pengguna diambil dari event, karena Auth::user() belum terisi saat event Login. */
    private function dataUser(?Authenticatable $user): array
    {
        return $user ? [
            'user_id'  => $user->getAuthIdentifier(),
            'username' => $user->username ?? null,
            'role'     => $user->role ?? null,
        ] : [];
    }
}