<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi pembuatan Sales Order (izin buat_so, stok cukup, harga tidak melebihi harga jual). */
class StoreSalesOrderRequest extends FormRequest
{
    /** Owner selalu boleh (lihat User::punyaIzin()), staf lain harus punya izin "buat_so". */
    public function authorize(): bool
    {
        return $this->user()->punyaIzin('buat_so');
    }

    /** Pesan 403 bila authorize() gagal, konsisten dengan CheckRole. */
    protected function failedAuthorization()
    {
        abort(403, 'Akses ditolak. Anda tidak memiliki izin membuat sales order.');
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('is_active', true)],
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['sales', 'staf_gudang'])->where('is_active', true)),
            ],
            'tanggal_pengiriman' => ['required', 'date', 'after_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:255'],

            'produk' => ['required', 'array', 'min:1'],
            'produk.*.product_id' => ['required', 'exists:products,id', 'distinct'],
            'produk.*.jumlah' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (! is_numeric($value) || (float) $value != (int) $value) {
                        return $fail('Jumlah harus berupa angka bulat.');
                    }
                    if ($value < 1) {
                        $fail('Jumlah minimal 1.');
                    }
                },
            ],
            'produk.*.harga_satuan' => ['required', 'integer', 'min:1'],

            // flag dari modal konfirmasi harga khusus: bila true, harga_satuan baris ini juga disimpan sebagai harga khusus customer
            'produk.*.update_harga_khusus' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'customer_id.exists' => 'Pelanggan tidak ditemukan.',
            'assigned_to.required' => 'Petugas yang ditugaskan wajib dipilih.',
            'assigned_to.exists' => 'Petugas tidak valid.',
            'tanggal_pengiriman.required' => 'Tanggal pengiriman wajib diisi.',
            'tanggal_pengiriman.after_or_equal' => 'Tanggal pengiriman tidak boleh sebelum hari ini.',
            'produk.required' => 'Tambahkan minimal satu produk.',
            'produk.min' => 'Tambahkan minimal satu produk.',
            'produk.*.product_id.required' => 'Produk wajib dipilih.',
            'produk.*.product_id.distinct' => 'Produk tidak boleh dipilih lebih dari sekali.',
        ];
    }

    /** Cek per baris produk: jumlah tidak melebihi stok dan harga tidak melebihi harga jual. */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            foreach ($this->input('produk', []) as $i => $item) {
                $produk = empty($item['product_id']) ? null : Product::find($item['product_id']);
                if (! $produk) {
                    continue;
                }

                if (! empty($item['jumlah']) && $item['jumlah'] > $produk->stok) {
                    $validator->errors()->add("produk.{$i}.jumlah", "Stok hanya tersisa {$produk->stok}.");
                }
                if (! empty($item['harga_satuan']) && $item['harga_satuan'] > $produk->harga_default) {
                    $validator->errors()->add("produk.{$i}.harga_satuan", 'Harga tidak boleh melebihi harga jual (Rp' . number_format($produk->harga_default, 0, ',', '.') . ').');
                }
            }
        });
    }
}