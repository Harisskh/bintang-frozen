<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Owner selalu boleh (lihat User::punyaIzin()), staf lain harus punya izin "buat_so"
        return $this->user()->punyaIzin('buat_so');
    }

    // Pesan 403 kalau authorize() di atas gagal, biar konsisten dengan CheckRole
    protected function failedAuthorization()
    {
        abort(403, 'Akses ditolak. Anda tidak memiliki izin membuat sales order.');
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['sales', 'staf_gudang'])),
            ],
            'tanggal_pengiriman' => ['required', 'date', 'after_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:255'],

            'produk' => ['required', 'array', 'min:1'],
            'produk.*.product_id' => ['required', 'exists:products,id', 'distinct'],
            'produk.*.jumlah' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (!is_numeric($value) || (float) $value != (int) $value) {
                        $fail('Jumlah harus berupa angka bulat.');
                        return;
                    }
                    if ($value < 1) {
                        $fail('Jumlah minimal 1.');
                    }
                },
            ],
            'produk.*.harga_satuan' => ['required', 'integer', 'min:1'],

            // Flag dari modal konfirmasi harga khusus di form create. Kalau true, harga_satuan
            // baris ini akan disimpan/diupdate juga sebagai harga khusus customer terkait.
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

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            foreach ($this->input('produk', []) as $i => $item) {
                if (empty($item['product_id'])) {
                    continue;
                }

                $produk = Product::find($item['product_id']);
                if (!$produk) {
                    continue;
                }

                if (!empty($item['jumlah']) && $item['jumlah'] > $produk->stok) {
                    $validator->errors()->add(
                        "produk.{$i}.jumlah",
                        "Stok hanya tersisa {$produk->stok}."
                    );
                }

                if (!empty($item['harga_satuan']) && $item['harga_satuan'] > $produk->harga_default) {
                    $validator->errors()->add(
                        "produk.{$i}.harga_satuan",
                        'Harga tidak boleh melebihi harga jual (Rp' . number_format($produk->harga_default, 0, ',', '.') . ').'
                    );
                }
            }
        });
    }
}