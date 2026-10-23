<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi barang masuk; saat update, hanya pengajuan berstatus "ditolak" yang boleh diedit. */
class StoreStockInRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barangMasuk = $this->route('barangMasuk');

        // request UPDATE (ada barangMasuk di route) dengan status bukan "ditolak" -> tidak boleh diedit
        return ! $barangMasuk || $barangMasuk->status_konfirmasi === 'ditolak';
    }

    protected function failedAuthorization()
    {
        abort(403, 'Hanya barang masuk berstatus "Ditolak" yang dapat diedit.');
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'tanggal_masuk' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id', 'distinct'],
            'items.*.jumlah' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (! is_numeric($value)) return $fail('Qty harus berupa angka.');
                    if ((float) $value != (int) $value) return $fail('Qty harus berupa bilangan bulat.');
                    if ($value < 1) return $fail('Qty minimal 1.');
                    if ($value > 999) $fail('Qty maksimal 999.');
                },
            ],
            'items.*.harga_satuan' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier tidak terdaftar.',
            'tanggal_masuk.required' => 'Tanggal wajib diisi.',
            'items.required' => 'Tambahkan minimal satu produk.',
            'items.min' => 'Tambahkan minimal satu produk.',
            'items.*.product_id.required' => 'Produk wajib dipilih.',
            'items.*.product_id.exists' => 'Produk tidak ditemukan.',
            'items.*.product_id.distinct' => 'Produk tidak boleh dipilih lebih dari sekali dalam satu transaksi.',
            'items.*.harga_satuan.required' => 'Harga beli wajib diisi.',
        ];
    }
}