<aside class="sidebar"
       :class="{ 'is-collapsed': collapsed, 'is-open': mobileOpen }"
       aria-label="Navigasi utama">

    {{-- Logo row --}}
    <div class="sidebar-header">
        <a href="#" class="sidebar-brand">{{-- route('dashboard') --}}
            <span class="sidebar-logo">M</span>
            <span class="sidebar-brand-text">
                <span class="sidebar-brand-name">Metronik</span>
                <span class="sidebar-brand-sub">Keuangan dan motor</span>
            </span>
        </a>
        <button type="button" class="sidebar-toggle"
                x-on:click="toggle()"
                :aria-label="collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'">
            <i data-feather="sidebar"></i>
        </button>
    </div>

    <nav>

        {{-- ================= UTAMA ================= --}}
        <ul class="sidebar-list">
            <li>
                <a href="#" class="sidebar-link" title="Dashboard" aria-current="page"
                   x-on:click="closeMobile()">{{-- route('dashboard') --}}
                    <span class="sidebar-link-main">
                        <svg class="feather" width="16" height="16" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" aria-hidden="true">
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
            <li x-data="{ open: false }">
                <a href="#" class="sidebar-link" title="Transaksi"
                   x-on:click.prevent="open = !open"
                   :aria-expanded="open.toString()">
                    <span class="sidebar-link-main">
                        <svg class="feather" width="16" height="16" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" aria-hidden="true">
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
                <ul class="sidebar-submenu" x-show="open" x-collapse>
                    <li><a href="#" class="sidebar-sublink">Daftar transaksi</a></li>{{-- route('transactions.index') --}}
                    <li><a href="#" class="sidebar-sublink">Riwayat</a></li>{{-- route('transactions.history') --}}
                    <li><a href="#" class="sidebar-sublink">Impor mutasi</a></li>{{-- route('transactions.import') --}}
                </ul>
            </li>
        </ul>

        {{-- ================= MOTOR ================= --}}
        <div class="sidebar-heading">Motor</div>
        <ul class="sidebar-list">
            <li>
                <a href="#" class="sidebar-link" title="Master motor"
                   x-on:click="closeMobile()">{{-- route('motors.index') --}}
                    <span class="sidebar-link-main">
                        <svg class="feather" width="16" height="16" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" aria-hidden="true">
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

            <li x-data="{ open: false }">
                <a href="#" class="sidebar-link" title="Maintenance"
                   x-on:click.prevent="open = !open"
                   :aria-expanded="open.toString()">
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
                <ul class="sidebar-submenu" x-show="open" x-collapse>
                    <li><a href="#" class="sidebar-sublink">Catatan servis</a></li>{{-- route('maintenance.services.index') --}}
                    <li><a href="#" class="sidebar-sublink">Bensin dan KM</a></li>{{-- route('maintenance.fuel.index') --}}
                    <li><a href="#" class="sidebar-sublink">Komponen</a></li>{{-- route('maintenance.components.index') --}}
                </ul>
            </li>
        </ul>

        {{-- ================= PERENCANAAN ================= --}}
        <div class="sidebar-heading">Perencanaan</div>
        <ul class="sidebar-list">
            <li>
                <a href="#" class="sidebar-link" title="Rencana pembelian"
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
            <li x-data="{ open: false }">
                <a href="#" class="sidebar-link" title="Pengaturan"
                   x-on:click.prevent="open = !open"
                   :aria-expanded="open.toString()">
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
                <ul class="sidebar-submenu" x-show="open" x-collapse>
                    <li><a href="#" class="sidebar-sublink">Profil</a></li>{{-- route('profile.edit') --}}
                    <li><a href="#" class="sidebar-sublink">Tampilan</a></li>
                    <li><a href="#" class="sidebar-sublink">Notifikasi</a></li>
                </ul>
            </li>
        </ul>

        {{-- TAMBAH MENU BARU: salin salah satu blok <li> di atas ke grup yang sesuai --}}

    </nav>
</aside>