<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi ubah produk. */
class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nama_produk' => [
                'required', 'string', 'max:150',
                Rule::unique('products', 'nama_produk')->ignore($this->produk),
            ],
            'kategori' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'in:dus,ball,karung'],
            'isi_per_satuan' => ['required', 'integer', 'min:1'],
            'harga_default' => ['required', 'integer', 'min:1', 'max:9999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.unique' => 'Nama produk sudah terdaftar.',
            'kategori.required' => 'Kategori wajib diisi.',
            'satuan.required' => 'Satuan wajib dipilih.',
            'satuan.in' => 'Satuan wajib dipilih.',
            'isi_per_satuan.required' => 'Isi per satuan wajib diisi.',
            'isi_per_satuan.integer' => 'Isi per satuan harus berupa angka bulat.',
            'isi_per_satuan.min' => 'Isi per satuan minimal 1.',
            'harga_default.required' => 'Harga wajib diisi.',
            'harga_default.integer' => 'Harga harus berupa angka.',
            'harga_default.min' => 'Harga minimal Rp1.',
            'harga_default.max' => 'Harga maksimal Rp9.999.999.',
        ];
    }
}