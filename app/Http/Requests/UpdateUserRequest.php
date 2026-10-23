<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi ubah pengguna (otorisasi role dijaga middleware di route). */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required', 'string', 'min:3', 'regex:/^\S+$/',
                Rule::unique('users', 'username')->ignore($this->pengguna),
            ],
            'password' => ['nullable', 'string', 'min:8'], // kosong = tidak ganti password
            'role' => ['required', 'in:owner,staf_gudang,sales'],
            'hak_akses_tambahan' => ['nullable', 'array'],
            'hak_akses_tambahan.*' => ['in:buat_so,kelola_data'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username tidak boleh mengandung spasi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.unique' => 'Username sudah digunakan.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.required' => 'Role wajib dipilih.',
        ];
    }
}