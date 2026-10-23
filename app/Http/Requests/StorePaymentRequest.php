<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi pengajuan pembayaran SO (pembayaran piutang). */
class StorePaymentRequest extends FormRequest
{
    /** Cek hak ajukan pembayaran: SO sudah diambil dan tidak dibatalkan, belum lunas, dan pengaju Owner/petugas yang ditugaskan. */
    public function authorize(): bool
    {
        $so = $this->route('salesOrder');
        if (in_array($so->status_so, ['menunggu', 'dibatalkan'])) { // Node 1 Pengajuan Pembayaran Piutang
            return false;
        }
        if ($this->sisaBayar() <= 0) { // Node 2 Pengajuan Pembayaran Piutang
            return false; // sudah lunas, tidak perlu diajukan lagi
        }
        return $this->user()->role === 'owner' || $so->assigned_to === $this->user()->id; // Node 3 Pengajuan pembayaran Piutang
    }

    protected function failedAuthorization()
    {
        abort(403, 'Akses ditolak. SO belum diambil, sudah lunas, atau Anda bukan petugas yang ditugaskan.');
    }

    public function rules(): array
    {
        return [
            'jumlah_bayar' => ['required', 'integer', 'min:1', 'max:' . $this->sisaBayar()],
            'metode_pembayaran' => ['required', 'in:tunai,transfer'],
            'bukti_transfer' => [
                Rule::requiredIf($this->metode_pembayaran === 'transfer' && $this->jumlah_bayar > 0),
                'nullable', 'image', 'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah_bayar.min' => 'Nominal pembayaran minimal Rp1.',
            'jumlah_bayar.max' => 'Nominal tidak boleh melebihi sisa piutang (Rp' . number_format($this->sisaBayar(), 0, ',', '.') . ').',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'bukti_transfer.required' => 'Bukti transfer wajib diunggah.',
            'bukti_transfer.image' => 'Bukti transfer harus berupa file gambar.',
            'bukti_transfer.max' => 'Ukuran gambar maksimal 2MB.',
        ];
    }

    /** Sisa piutang SO = total harga dikurangi pembayaran yang sudah dikonfirmasi. */
    private function sisaBayar()
    {
        $so = $this->route('salesOrder');
        return $so->total_harga - $so->payments()->where('status_konfirmasi', 'dikonfirmasi')->sum('jumlah_bayar');
    }
}