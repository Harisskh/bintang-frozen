<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Pengguna sistem (owner atau staf); izin staf ada di hak_akses_tambahan. */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'username', 'password', 'role', 'hak_akses_tambahan', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'hak_akses_tambahan' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** Owner punya semua izin; staf hanya yang ada di hak_akses_tambahan. */
    public function punyaIzin(string $kode): bool
    {
        return $this->role === 'owner' || in_array($kode, $this->hak_akses_tambahan ?? []);
    }
}