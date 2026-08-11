<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi role sudah dijaga middleware di route, bukan di sini
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'regex:/^\S+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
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
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.required' => 'Role wajib dipilih.',
        ];
    }
}