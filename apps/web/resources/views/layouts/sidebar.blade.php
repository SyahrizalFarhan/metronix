{{--
    Sidebar Metronik. Menu aktif ditentukan otomatis dari route yang sedang dibuka.
    - Tautan biasa  : aria-current="page" jika route cocok.
    - Menu induk    : submenu terbuka otomatis dan induk diberi kelas is-parent-active jika salah satu anak aktif.
    - href="#"      : route modul belum dibuat. Ganti dengan route(...) pada komentarnya setelah route ada
                      (pola routeIs() aman dipakai walau route-nya belum ada).
--}}
<aside id="app-sidebar" class="sidebar" :class="{ 'is-collapsed': collapsed, 'is-open': mobileOpen }"
    aria-label="Navigasi utama">

    {{-- Logo row --}}
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-brand">
            <span class="sidebar-logo">M</span>
            <span class="sidebar-brand-text">
                <span class="sidebar-brand-name">Metronik</span>
                <span class="sidebar-brand-sub">Keuangan dan motor</span>
            </span>
        </a>
        <button type="button" class="sidebar-toggle" x-on:click="toggle()"
            :aria-label="collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'">
            <i data-feather="sidebar"></i>
        </button>
    </div>

    <nav>

        {{-- ================= UTAMA ================= --}}
        <ul class="sidebar-list">
            <li>
                <a href="{{ route('dashboard') }}" class="sidebar-link" title="Dashboard"
                    @if (request()->routeIs('dashboard')) aria-current="page" @endif x-on:click="closeMobile()">
                    <span class="sidebar-link-main">
                        <svg class="feather" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <rect x="3" y="3" width="7" height="9" rx="1" />
                            <rect x="14" y="3" width="7" height="5" rx="1" />
                            <rect x="14" y="12" width="7" height="9" rx="1" />
                            <rect x="3" y="16" width="7" height="5" rx="1" />
                        </svg>
                        <span class="sidebar-label">Dashboard</span>
                    </span>
                </a>
            </li>
        </ul>

        {{-- ================= KEUANGAN ================= --}}
        <div class="sidebar-heading">Keuangan</div>
        <ul class="sidebar-list">
            <li x-data="{ open: @js(request()->routeIs('transactions.*')) }">
                <a href="#" @class([
                    'sidebar-link',
                    'is-parent-active' => request()->routeIs('transactions.*'),
                ]) title="Transaksi" x-on:click.prevent="open = !open"
                    :aria-expanded="open.toString()" aria-controls="submenu-transactions">
                    <span class="sidebar-link-main">
                        <svg class="feather" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <rect x="1" y="4" width="22" height="16" rx="3" />
                            <line x1="1" y1="10" x2="23" y2="10" />
                        </svg>
                        <span class="sidebar-label">Transaksi</span>
                    </span>
                    <span class="sidebar-link-end">
                        <span class="sidebar-badge sidebar-badge--danger">3</span>
                        <span class="sidebar-chevron" :class="{ 'is-open': open }">
                            <i data-feather="chevron-down"></i>
                        </span>
                    </span>
                </a>
                <ul id="submenu-transactions" class="sidebar-submenu" x-show="open" x-cloak x-collapse>
                    <li><a href="{{ route('transactions.index') }}" class="sidebar-sublink"
                            @if (request()->routeIs('transactions.index')) aria-current="page" @endif>Daftar transaksi</a></li>
                    {{-- route('transactions.index') --}}
                    <li><a href="{{ route('transactions.categories.index') }}" class="sidebar-sublink"
                            @if (request()->routeIs('transactions.categories.*')) aria-current="page" @endif>Kategori</a></li>
                    <li><a href="#" class="sidebar-sublink"
                            @if (request()->routeIs('transactions.history')) aria-current="page" @endif>Riwayat</a></li>
                    {{-- route('transactions.history') --}}
                    <li><a href="#" class="sidebar-sublink"
                            @if (request()->routeIs('transactions.import')) aria-current="page" @endif>Impor mutasi</a></li>
                    {{-- route('transactions.import') --}}
                </ul>
            </li>
            <li x-data="{ open: @js(request()->routeIs('wallet.*')) }">
                <a href="#" @class([
                    'sidebar-link',
                    'is-parent-active' => request()->routeIs('wallet.*'),
                ]) title="Dompet" x-on:click.prevent="open = !open"
                    :aria-expanded="open.toString()" aria-controls="submenu-wallet">
                    <span class="sidebar-link-main">
                        <i data-feather="dollar-sign"></i>
                        <span class="sidebar-label">Dompet</span>
                    </span>
                    <span class="sidebar-link-end">
                        <span class="sidebar-chevron" :class="{ 'is-open': open }">
                            <i data-feather="chevron-down"></i>
                        </span>
                    </span>
                </a>
                <ul id="submenu-wallet" class="sidebar-submenu" x-show="open" x-cloak x-collapse>
                    <li><a href="{{ route('wallet.index') }}" class="sidebar-sublink"
                            @if (request()->routeIs('wallet.index')) aria-current="page" @endif>Buku kas tunai</a></li>
                    <li><a href="{{ route('wallet.cash-expenses.create') }}" class="sidebar-sublink"
                            @if (request()->routeIs('wallet.cash-expenses.*')) aria-current="page" @endif>Catat pengeluaran tunai</a>
                    </li>
                                        <li><a href="{{ route('wallet.coins.index') }}" class="sidebar-sublink" @if (request()->routeIs('wallet.coins.*')) aria-current="page" @endif>Tabungan recehan</a></li>
                </ul>
            </li>
        </ul>

        {{-- ================= MOTOR ================= --}}
        <div class="sidebar-heading">Motor</div>
        <ul class="sidebar-list">
            <li>
                <a href="#" class="sidebar-link" title="Master motor"
                    @if (request()->routeIs('motors.*')) aria-current="page" @endif
                    x-on:click="closeMobile()">{{-- route('motors.index') --}}
                    <span class="sidebar-link-main">
                        <svg class="feather" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <circle cx="5.5" cy="17.5" r="3.5" />
                            <circle cx="18.5" cy="17.5" r="3.5" />
                            <path d="M15 6h3l1 5M5.5 17.5L9 9h6l3.5 8.5" />
                        </svg>
                        <span class="sidebar-label">Master motor</span>
                    </span>
                    <span class="sidebar-link-end">
                        <span class="sidebar-badge">2</span>
                    </span>
                </a>
            </li>

            <li x-data="{ open: @js(request()->routeIs('maintenance.*')) }">
                <a href="#" @class([
                    'sidebar-link',
                    'is-parent-active' => request()->routeIs('maintenance.*'),
                ]) title="Maintenance" x-on:click.prevent="open = !open"
                    :aria-expanded="open.toString()" aria-controls="submenu-maintenance">
                    <span class="sidebar-link-main">
                        <i data-feather="tool"></i>
                        <span class="sidebar-label">Maintenance</span>
                    </span>
                    <span class="sidebar-link-end">
                        <span class="sidebar-badge sidebar-badge--danger">2</span>
                        <span class="sidebar-chevron" :class="{ 'is-open': open }">
                            <i data-feather="chevron-down"></i>
                        </span>
                    </span>
                </a>
                <ul id="submenu-maintenance" class="sidebar-submenu" x-show="open" x-cloak x-collapse>
                    <li><a href="#" class="sidebar-sublink"
                            @if (request()->routeIs('maintenance.services.*')) aria-current="page" @endif>Catatan servis</a></li>
                    {{-- route('maintenance.services.index') --}}
                    <li><a href="#" class="sidebar-sublink"
                            @if (request()->routeIs('maintenance.fuel.*')) aria-current="page" @endif>Bensin dan KM</a></li>
                    {{-- route('maintenance.fuel.index') --}}
                    <li><a href="#" class="sidebar-sublink"
                            @if (request()->routeIs('maintenance.components.*')) aria-current="page" @endif>Komponen</a></li>
                    {{-- route('maintenance.components.index') --}}
                </ul>
            </li>
        </ul>

        {{-- ================= PERENCANAAN ================= --}}
        <div class="sidebar-heading">Perencanaan</div>
        <ul class="sidebar-list">
            <li>
                <a href="#" class="sidebar-link" title="Rencana pembelian"
                    @if (request()->routeIs('purchase-plans.*')) aria-current="page" @endif
                    x-on:click="closeMobile()">{{-- route('purchase-plans.index') --}}
                    <span class="sidebar-link-main">
                        <i data-feather="shopping-bag"></i>
                        <span class="sidebar-label">Rencana pembelian</span>
                    </span>
                    <span class="sidebar-link-end">
                        <span class="sidebar-badge">2</span>
                    </span>
                </a>
            </li>
            <li>
                <a href="#" class="sidebar-link" title="Catatan"
                    @if (request()->routeIs('notes.*')) aria-current="page" @endif
                    x-on:click="closeMobile()">{{-- route('notes.index') --}}
                    <span class="sidebar-link-main">
                        <i data-feather="file"></i>
                        <span class="sidebar-label">Catatan</span>
                    </span>
                </a>
            </li>
        </ul>

        {{-- ================= SISTEM ================= --}}
        <div class="sidebar-heading">Sistem</div>
        <ul class="sidebar-list">
            <li x-data="{ open: @js(request()->routeIs('profile.*', 'settings.*')) }">
                <a href="#" @class([
                    'sidebar-link',
                    'is-parent-active' => request()->routeIs('profile.*', 'settings.*'),
                ]) title="Pengaturan" x-on:click.prevent="open = !open"
                    :aria-expanded="open.toString()" aria-controls="submenu-settings">
                    <span class="sidebar-link-main">
                        <i data-feather="settings"></i>
                        <span class="sidebar-label">Pengaturan</span>
                    </span>
                    <span class="sidebar-link-end">
                        <span class="sidebar-chevron" :class="{ 'is-open': open }">
                            <i data-feather="chevron-down"></i>
                        </span>
                    </span>
                </a>
                <ul id="submenu-settings" class="sidebar-submenu" x-show="open" x-cloak x-collapse>
                    <li><a href="{{ route('profile.edit') }}" class="sidebar-sublink"
                            @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a></li>
                    {{-- Sesuaikan nama route Tampilan dengan route Anda (cek: php artisan route:list --path=settings) --}}
                    <li><a href="{{ route('settings.appearance') }}" class="sidebar-sublink"
                            @if (request()->routeIs('settings.appearance*')) aria-current="page" @endif>Tampilan</a></li>
                    <li><a href="#" class="sidebar-sublink"
                            @if (request()->routeIs('settings.notifications*')) aria-current="page" @endif>Notifikasi</a></li>
                    {{-- route('settings.notifications') --}}
                </ul>
            </li>
        </ul>

        {{-- TAMBAH MENU BARU: salin salah satu blok <li> di atas ke grup yang sesuai --}}

    </nav>
</aside>
