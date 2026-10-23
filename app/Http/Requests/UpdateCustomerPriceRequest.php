<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi ubah harga khusus (satu produk per customer, tidak boleh melebihi harga jual). */
class UpdateCustomerPriceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => [
                'required', 'exists:products,id',
                Rule::unique('customer_prices')
                    ->where(fn ($q) => $q->where('customer_id', $this->customer_id))
                    ->ignore($this->route('customerPrice')?->id),
            ],
            'harga_khusus' => ['required', 'integer', 'min:1', 'max:9999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.unique' => 'Pelanggan ini sudah memiliki harga khusus untuk produk tersebut.',
            'harga_khusus.required' => 'Harga khusus wajib diisi.',
            'harga_khusus.integer' => 'Harga khusus harus berupa angka.',
            'harga_khusus.min' => 'Harga khusus minimal Rp1.',
            'harga_khusus.max' => 'Harga khusus maksimal Rp9.999.999.',
        ];
    }

    /** Harga khusus tidak boleh lebih tinggi dari harga jual produk. */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $produk = $this->filled('product_id') && $this->filled('harga_khusus') ? Product::find($this->product_id) : null;

            if ($produk && $this->harga_khusus > $produk->harga_default) {
                $validator->errors()->add('harga_khusus', 'Harga khusus tidak boleh melebihi harga jual produk (Rp' . number_format($produk->harga_default, 0, ',', '.') . ').');
            }
        });
    }
}