{{-- toast notifikasi flash (success/warning/error); yang sukses hilang otomatis setelah 4 detik --}}
@if(session('success') || session('warning') || session('error'))
    @php
        $type = session('success') ? 'success' : (session('warning') ? 'warning' : 'danger');
        $message = session('success') ?? session('warning') ?? session('error');
        $autoDismiss = $type === 'success';
    @endphp

    <div class="toast-wrapper">
        <div class="toast-custom toast-{{ $type }} {{ $autoDismiss ? 'auto-dismiss' : '' }}" id="flash-toast">
            <i class="bi {{ $type === 'success' ? 'bi-check-circle-fill' : ($type === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-x-circle-fill') }} toast-icon"></i>
            <span class="toast-message">{{ $message }}</span>
            <button type="button" class="toast-close" onclick="document.getElementById('flash-toast').remove()"><i class="bi bi-x-lg"></i></button>
            @if($autoDismiss) <div class="toast-progress"></div> @endif
        </div>
    </div>

    <script>
        (function() {
            const toast = document.getElementById('flash-toast');
            if (toast && toast.classList.contains('auto-dismiss')) {
                setTimeout(() => {
                    toast.style.transition = 'opacity .3s, transform .3s';
                    toast.style.opacity = '0'; toast.style.transform = 'translateX(20px)';
                    setTimeout(() => toast.closest('.toast-wrapper')?.remove(), 300);
                }, 4000);
            }
        })();
    </script>
@endif