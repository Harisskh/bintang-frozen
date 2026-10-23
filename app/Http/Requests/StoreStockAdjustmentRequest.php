<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi penyesuaian stok (pengurangan tidak boleh melebihi stok tersedia). */
class StoreStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'exists:products,id'],
            'jenis_penyesuaian' => ['required', 'in:pengurangan,penambahan'],
            'tanggal_penyesuaian' => ['required', 'date'],
            'kategori_alasan' => ['required', 'in:keperluan_sendiri,rusak,koreksi_selisih,lainnya'],
            'alasan_penyesuaian' => [
                Rule::requiredIf($this->kategori_alasan === 'lainnya'),
                'nullable', 'string', 'max:255',
            ],
            'jumlah' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (! is_numeric($value)) return $fail('Jumlah harus berupa angka.');
                    if ((float) $value != (int) $value) return $fail('Jumlah harus berupa bilangan bulat.');
                    if ($value < 1) return $fail('Jumlah harus lebih dari 0.');
                    if ($value > 999) return $fail('Jumlah maksimal 999.');

                    // batas "tidak boleh melebihi stok tersedia" HANYA berlaku untuk pengurangan
                    $produk = $this->jenis_penyesuaian === 'pengurangan' ? Product::find($this->product_id) : null;
                    if ($produk && $value > $produk->stok) {
                        $fail("Jumlah penyesuaian melebihi stok tersedia ({$produk->stok}).");
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'jenis_penyesuaian.required' => 'Jenis penyesuaian wajib dipilih.',
            'kategori_alasan.required' => 'Kategori alasan wajib dipilih.',
            'alasan_penyesuaian.required_if' => 'Keterangan wajib diisi untuk kategori "Lainnya".',
        ];
    }
}