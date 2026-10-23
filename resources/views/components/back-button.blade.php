@props(['route'])
{{-- tombol "Kembali" ke halaman daftar (nama route dikirim lewat prop) --}}
<a href="{{ route($route) }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>