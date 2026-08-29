<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Bintang Frozen') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bintang-frozen.png') }}">

    <link rel="stylesheet" href="{{ asset('css/app-components.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body { font-family: 'Inter', sans-serif; background: #F0F8FF; }

    .sidebar {
        width: 260px;
        height: 100vh;
        background: #3d9ec7;
        position: sticky;
        top: 0;
        overflow: hidden;
    }
    .sidebar-brand { padding: 10px 8px 9px; display: flex; justify-content: center; }
    .brand-logo {
        width: 60px;
        height: auto;
        max-width: 100%;
        object-fit: contain;
        flex-shrink: 0;
    }
    .brand-title { color: #fff; font-weight: 700; font-size: 14px; line-height: 1.2; }
    .brand-subtitle { color: rgba(255,255,255,.7); font-size: 11px; }

    .sidebar-nav {
        flex: 1;
        overflow-y: auto;
        padding: 0 10px;
        min-height: 0;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .sidebar-nav::-webkit-scrollbar { display: none; }
    .sidebar-group-label {
        color: rgba(255,255,255,.6);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .5px;
        padding: 14px 10px 6px;
        display: flex; justify-content: space-between; align-items: center;
        cursor: pointer;
        user-select: none;
    }
    .sidebar-group-label[aria-expanded="false"] .bi-chevron-down { transform: rotate(-90deg); }
    .sidebar-group-label .bi-chevron-down { transition: transform .2s; font-size: 10px; }

    .sidebar-link {
        display: flex; align-items: center; gap: 10px;
        color: rgba(255,255,255,.9);
        text-decoration: none;
        padding: 8px 10px;
        border-radius: 6px;
        font-size: 14px;
        margin-bottom: 2px;
    }
    .sidebar-link.sub { padding-left: 18px; font-size: 13.5px; }
    .sidebar-link:hover { background: rgba(255,255,255,.12); color: #fff; }
    .sidebar-link.active { background: #1f638b; color: #fff; font-weight: 600; }

    .sidebar-footer {
        flex-shrink: 0;
        border-top: 1px solid rgba(255,255,255,.15);
        padding: 14px 16px;
    }
    .avatar-circle {
        width: 34px; height: 34px; border-radius: 50%;
        background: #1f638b; color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-weight: 600; font-size: 14px;
    }
    .footer-name { color: #fff; font-size: 13px; font-weight: 500; }
    .footer-role { color: rgba(255,255,255,.6); font-size: 11px; }

    .btn-logout { transition: all .15s ease; }
    .btn-logout:hover { background: #dc3545; border-color: #dc3545; color: #fff; }

    .toast-wrapper { position: fixed; top: 20px; right: 20px; z-index: 1080; width: 340px; }
    .toast-custom {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #fff;
        padding: 14px 36px 14px 14px;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
        font-size: 13.5px;
        overflow: hidden;
        animation: slideIn .25s ease;
        border-left: 4px solid;
    }
    @keyframes slideIn { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }

    .toast-success { border-left-color: #16a34a; }
    .toast-success .toast-icon { color: #16a34a; }
    .toast-warning { border-left-color: #d97706; }
    .toast-warning .toast-icon { color: #d97706; }
    .toast-danger  { border-left-color: #dc2626; }
    .toast-danger .toast-icon { color: #dc2626; }

    .toast-icon { font-size: 16px; margin-top: 1px; }
    .toast-message { color: #1f2937; line-height: 1.4; }

    .toast-close {
        position: absolute; top: 12px; right: 10px;
        background: none; border: none; font-size: 12px;
        color: #9ca3af; cursor: pointer;
    }
    .toast-close:hover { color: #374151; }

    .toast-progress {
        position: absolute; bottom: 0; left: 0; height: 3px;
        background: #16a34a;
        opacity: .3;
        animation: shrinkBar 4s linear forwards;
    }
    @keyframes shrinkBar { from { width: 100%; } to { width: 0%; } }

    .page-header-icon {
        width: 48px; height: 48px;
        background: linear-gradient(135deg, #1f638b, #3d9ec7);
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 20px;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(31,99,139,.25);
    }

    /* ===== Stat card (dashboard) ===== */
    .stat-card {
        background: #fff;
        border-radius: 10px;
        padding: 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,.08);
        height: 100%;
        overflow: hidden; /* jaring pengaman terakhir kalau masih ada yg meluber */
    }
    .stat-icon {
        width: 44px; height: 44px;
        background: #e7f0f7;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px;
        color: #1f638b;
        flex-shrink: 0;
    }
    /* min-width:0 ini kuncinya: tanpa ini, flex item tidak mau menyusut
       di bawah lebar konten aslinya, jadi angka panjang akan menembus card */
    .stat-text { min-width: 0; flex: 1 1 auto; }
    .stat-value {
        font-size: 20px;
        font-weight: 700;
        color: #0D3D5E;
        line-height: 1.25;
        word-break: break-word;
        overflow-wrap: break-word;
    }
    .stat-label { font-size: 12.5px; color: #6B7280; }

    @media (max-width: 575.98px) {
        .stat-value { font-size: 16px; }
    }
    @media (max-width: 359.98px) {
        .stat-value { font-size: 14.5px; }
    }

    .filter-card {
        background: #fff;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,.06);
        border: 1px solid #E2EBF3;
        margin-bottom: 16px;
    }
    .filter-label {
        font-size: 11.5px;
        font-weight: 600;
        color: #6B7280;
        margin-bottom: 6px;
        display: block;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .table-row-number { color: #9ca3af; font-size: 13px; width: 40px; }

    /* Konsistensi warna kalender flatpickr dengan brand */
    .flatpickr-day.selected, .flatpickr-day.selected:hover {
        background: #1f638b;
        border-color: #1f638b;
    }
    .flatpickr-day.today { border-color: #1f638b; }
    .flatpickr-day.today:hover { background: #1f638b; color: #fff; }

    /* ===== Mobile topbar + off-canvas sidebar (< 992px) ===== */
    .mobile-topbar {
        position: sticky;
        top: 0;
        z-index: 1030;
        background: #fff;
        padding: 10px 16px;
        box-shadow: 0 1px 4px rgba(0,0,0,.08);
    }
    .mobile-topbar-logo { width: 28px; height: auto; object-fit: contain; }
    .mobile-topbar-title { font-weight: 700; color: #0D3D5E; font-size: 15px; }
    .mobile-sidebar-toggle {
        border: none;
        background: #EAF3F8;
        color: #1f638b;
        width: 36px; height: 36px;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 19px;
        flex-shrink: 0;
    }
    .mobile-sidebar-toggle:active { background: #CFE3EE; }

    .mobile-profile-btn {
        border: none;
        background: #1f638b;
        color: #fff;
        width: 34px; height: 34px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 600;
        font-size: 13px;
        flex-shrink: 0;
    }

    .sidebar-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(13,61,94,.45);
        z-index: 1040;
    }

    @media (max-width: 991.98px) {
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            transform: translateX(-100%);
            transition: transform .3s ease;
            z-index: 1045;
            box-shadow: 4px 0 20px rgba(0,0,0,.15);
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .sidebar-backdrop.show {
            display: block;
        }
    }
    </style>
</head>
<body>
    <div class="d-flex">
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        @include('layouts.partials.sidebar')

        <div class="flex-grow-1" style="min-width:0;">
            <div class="mobile-topbar d-flex d-lg-none align-items-center gap-2">
                <button type="button" class="mobile-sidebar-toggle" id="mobileSidebarToggle" aria-label="Buka menu navigasi">
                    <i class="bi bi-list"></i>
                </button>
                <img src="{{ asset('images/logo-bintang-frozen.png') }}" alt="Bintang Frozen" class="mobile-topbar-logo">
                <span class="mobile-topbar-title flex-grow-1">Bintang Frozen</span>

                <div class="dropdown">
                    <button class="mobile-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2">
                            <div class="fw-semibold" style="color:#0D3D5E; font-size:14px;">{{ Auth::user()->name }}</div>
                            <div class="text-muted" style="font-size:12px;">{{ ucfirst(str_replace('_', ' ', Auth::user()->role)) }}</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle me-2"></i>Profil</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>

            <main class="p-4">
                @isset($header)
                    <div class="mb-3">{{ $header }}</div>
                @endisset

                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.getElementById('mobileSidebarToggle');
            const backdrop = document.getElementById('sidebarBackdrop');

            function openSidebar() {
                sidebar.classList.add('show');
                backdrop.classList.add('show');
            }
            function closeSidebar() {
                sidebar.classList.remove('show');
                backdrop.classList.remove('show');
            }

            toggleBtn?.addEventListener('click', function () {
                sidebar.classList.contains('show') ? closeSidebar() : openSidebar();
            });
            backdrop?.addEventListener('click', closeSidebar);

            // Tutup otomatis saat salah satu menu di sidebar di-klik (mobile)
            document.querySelectorAll('.sidebar-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 992) closeSidebar();
                });
            });

            // Tutup otomatis kalau layar di-resize kembali ke ukuran desktop
            window.addEventListener('resize', function () {
                if (window.innerWidth >= 992) closeSidebar();
            });
        });
    </script>
</body>
</html>