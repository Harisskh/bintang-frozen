<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'hak_akses_tambahan',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'hak_akses_tambahan' => 'array',
            'is_active' => 'boolean',   // ← tambahan
        ];
    }

    // ← tambahan: method baru di bawah casts()
    public function punyaIzin(string $kode): bool
    {
        return $this->role === 'owner' || in_array($kode, $this->hak_akses_tambahan ?? []);
    }
}