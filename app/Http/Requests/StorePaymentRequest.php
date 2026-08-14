<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $so = $this->route('salesOrder');

        if ($so->status_so === 'menunggu') {
            return false;
        }

        $sisaBayar = $so->total_harga - $so->payments()->where('status_konfirmasi', 'dikonfirmasi')->sum('jumlah_bayar');
        if ($sisaBayar <= 0) {
            return false; // sudah lunas, tidak perlu diajukan lagi
        }

        return $this->user()->role === 'owner' || $so->assigned_to === $this->user()->id;
    }

    protected function failedAuthorization()
    {
        abort(403, 'Akses ditolak. SO belum diambil, sudah lunas, atau Anda bukan petugas yang ditugaskan.');
    }

    public function rules(): array
    {
        $so = $this->route('salesOrder');
        $sisaBayar = $so->total_harga - $so->payments()->where('status_konfirmasi', 'dikonfirmasi')->sum('jumlah_bayar');

        return [
            'jumlah_bayar' => ['required', 'integer', 'min:1', 'max:' . $sisaBayar],
            'metode_pembayaran' => ['required', 'in:tunai,transfer'],
            'bukti_transfer' => [
                Rule::requiredIf($this->metode_pembayaran === 'transfer' && $this->jumlah_bayar > 0),
                'nullable', 'image', 'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        $so = $this->route('salesOrder');
        $sisaBayar = $so->total_harga - $so->payments()->where('status_konfirmasi', 'dikonfirmasi')->sum('jumlah_bayar');

        return [
            'jumlah_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah_bayar.max' => 'Nominal tidak boleh melebihi sisa piutang (Rp' . number_format($sisaBayar, 0, ',', '.') . ').',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'bukti_transfer.required' => 'Bukti transfer wajib diunggah.',
            'bukti_transfer.image' => 'Bukti transfer harus berupa file gambar.',
            'bukti_transfer.max' => 'Ukuran gambar maksimal 2MB.',
        ];
    }
}