@props(['icon' => 'bi-grid', 'title', 'description' => null])
{{-- judul halaman dengan ikon dan deskripsi opsional --}}
<div class="d-flex align-items-start gap-3">
    <div class="page-header-icon"><i class="bi {{ $icon }}"></i></div>
    <div>
        <h2 class="fw-bold mb-1" style="color:#0D3D5E;">{{ $title }}</h2>
        @if($description)
            <p class="text-muted mb-0" style="font-size:14px;">{{ $description }}</p>
        @endif
    </div>
</div>