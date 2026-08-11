<aside class="sidebar d-flex flex-column">
    <div class="sidebar-brand">
        <img src="{{ asset('images/logo-bintang-frozen.png') }}" alt="Bintang Frozen" width="100" height="90" class="brand-logo">
    </div>

    @php
        $isOwner = Auth::user()->role === 'owner';
        $bisaKelolaData = $isOwner || Auth::user()->punyaIzin('kelola_data');
    @endphp

    <nav class="sidebar-nav flex-grow-1">
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        @if($bisaKelolaData)
        <div class="sidebar-group-label" data-bs-toggle="collapse" data-bs-target="#group-master">
            <span>MASTER DATA</span>
            <i class="bi bi-chevron-down"></i>
        </div>
        <div class="collapse show" id="group-master">
            <a href="{{ route('produk.index') }}" class="sidebar-link sub {{ request()->routeIs('produk.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Produk
            </a>
            <a href="{{ route('customer.index') }}" class="sidebar-link sub {{ request()->routeIs('customer.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Customer
            </a>
            <a href="{{ route('supplier.index') }}" class="sidebar-link sub {{ request()->routeIs('supplier.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Supplier
            </a>
            @if($isOwner)
                <a href="{{ route('pengguna.index') }}" class="sidebar-link sub {{ request()->routeIs('pengguna.*') ? 'active' : '' }}">
                    <i class="bi bi-person-badge"></i> Pengguna
                </a>
            @endif
        </div>
        @endif

        <div class="sidebar-group-label" data-bs-toggle="collapse" data-bs-target="#group-stok">
            <span>STOK & PERSEDIAAN</span>
            <i class="bi bi-chevron-down"></i>
        </div>
        <div class="collapse show" id="group-stok">
            @if(in_array(Auth::user()->role, ['owner', 'staf_gudang']))
                <a href="{{ route('barang-masuk.index') }}" class="sidebar-link sub {{ request()->routeIs('barang-masuk.*') ? 'active' : '' }}">
                    <i class="bi bi-box-arrow-in-down"></i> Barang Masuk
                </a>
            @endif
            <a href="{{ route('monitoring-stok.index') }}" class="sidebar-link sub {{ request()->routeIs('monitoring-stok.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i> Lihat Stok
            </a>
            @if($isOwner)
                <a href="{{ route('penyesuaian-stok.index') }}" class="sidebar-link sub {{ request()->routeIs('penyesuaian-stok.*') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i> Penyesuaian Stok
                </a>
            @endif
        </div>

        <div class="sidebar-group-label" data-bs-toggle="collapse" data-bs-target="#group-penjualan">
            <span>PENJUALAN & PIUTANG</span>
            <i class="bi bi-chevron-down"></i>
        </div>
        <div class="collapse show" id="group-penjualan">
            <a href="{{ route('sales-order.index') }}" class="sidebar-link sub {{ request()->routeIs('sales-order.*') ? 'active' : '' }}">
                <i class="bi bi-cart-check"></i> Sales Order
            </a>
            <a href="{{ route('piutang.index') }}" class="sidebar-link sub {{ request()->routeIs('piutang.*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Piutang
            </a>
        </div>

        @if($isOwner)
        <div class="sidebar-group-label" data-bs-toggle="collapse" data-bs-target="#group-laporan">
            <span>LAPORAN & SISTEM</span>
            <i class="bi bi-chevron-down"></i>
        </div>
        <div class="collapse show" id="group-laporan">
            <a href="{{ route('laporan.index') }}" class="sidebar-link sub {{ request()->routeIs('laporan-penjualan.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart"></i> Laporan Penjualan
            </a>
            <a href="{{ route('log-aktivitas.index') }}" class="sidebar-link sub {{ request()->routeIs('log-aktivitas.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Log Aktivitas
            </a>
        </div>
        @endif
    </nav>

    <div class="sidebar-footer">
        <a href="{{ route('profile.edit') }}" class="d-flex align-items-center gap-2 mb-2 text-decoration-none">
            <div class="avatar-circle">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</div>
            <div>
                <div class="footer-name">{{ Auth::user()->name }}</div>
                <div class="footer-role">{{ ucfirst(str_replace('_', ' ', Auth::user()->role)) }}</div>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-sm btn-outline-light w-100 btn-logout">
                <i class="bi bi-box-arrow-right"></i> Keluar
            </button>
        </form>
    </div>
</aside>