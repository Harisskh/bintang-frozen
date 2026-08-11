<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Product;

class UpdateCustomerPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $idSaatIni = $this->route('customerPrice')?->id;

        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => [
                'required', 'exists:products,id',
                Rule::unique('customer_prices')
                    ->where(fn ($q) => $q->where('customer_id', $this->customer_id))
                    ->ignore($idSaatIni),
            ],
            'harga_khusus' => ['required', 'integer', 'min:1', 'max:999999'],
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
            'harga_khusus.max' => 'Harga khusus maksimal Rp999.999.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->filled('product_id') && $this->filled('harga_khusus')) {
                $produk = Product::find($this->product_id);
                if ($produk && $this->harga_khusus > $produk->harga_default) {
                    $validator->errors()->add(
                        'harga_khusus',
                        'Harga khusus tidak boleh melebihi harga jual produk (Rp' . number_format($produk->harga_default, 0, ',', '.') . ').'
                    );
                }
            }
        });
    }
}