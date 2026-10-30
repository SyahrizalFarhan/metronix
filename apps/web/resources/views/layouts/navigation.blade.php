{{--
    Navigation Metronik (topbar). Pembagian peran:
      Bootstrap : tata letak dasar (d-flex, align-items-center, gap-2, flex-grow-1)
      Alpine    : dropdown, jam, pintasan, tema (navigation.js, theme.js). Hamburger memakai
                  `mobileOpen` dari x-data="sidebar" di layout.
      Blade     : struktur, route, kondisi login, data pengguna
      CSS       : tampilan khas (navigation.css). Breakpoint 820px sama dengan sidebar.css.
--}}
<header class="topbar d-flex align-items-center gap-2" x-data="navigation"
    @keydown.window="shortcut($event)" @keydown.escape.window="closeMenu()">

    {{-- Hamburger (ponsel): membuka sidebar sebagai drawer --}}
    <button type="button" class="topbar-btn topbar-burger" @click="mobileOpen = true"
        :aria-expanded="mobileOpen.toString()" aria-controls="app-sidebar" aria-label="Buka menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>

    {{-- Pencarian (Ctrl+K atau Cmd+K) --}}
    <label class="topbar-search d-flex align-items-center gap-2">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input x-ref="search" type="search" aria-label="Cari" placeholder="Cari transaksi, motor, catatan">
        <span class="topbar-kbd topbar-hide-sm">Ctrl K</span>
    </label>

    <div class="flex-grow-1"></div>

    {{-- Jam WIB --}}
    <span class="topbar-clock topbar-hide-sm">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <strong x-text="clock">--:--</strong><span>WIB</span>
    </span>

    {{-- Tema (status mengikuti mode yang benar-benar tampil, termasuk saat "sistem") --}}
    <div class="topbar-toggle topbar-hide-sm" role="group" aria-label="Mode tampilan">
        <button type="button" class="topbar-btn" @click="$store.theme.set({ mode: 'light' })"
            :aria-pressed="($store.theme.resolved === 'light').toString()" aria-label="Tema terang">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>
        </button>
        <button type="button" class="topbar-btn" @click="$store.theme.set({ mode: 'dark' })"
            :aria-pressed="($store.theme.resolved === 'dark').toString()" aria-label="Tema gelap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
    </div>

    {{-- Notifikasi (ganti isinya dengan @forelse ($notifikasi as $n) ... @endforelse) --}}
    <div class="topbar-dd-wrap" @click.outside="closeMenu('notif')">
        <button type="button" class="topbar-btn" @click="toggleMenu('notif')"
            :aria-expanded="(dd === 'notif').toString()" aria-controls="menu-notif" aria-label="Notifikasi">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            {{-- Jumlah belum dibaca: <span class="topbar-dot">2</span> --}}
        </button>
        <div id="menu-notif" class="topbar-dd" x-show="dd === 'notif'" x-cloak x-transition.opacity.duration.100ms
            role="region" aria-label="Notifikasi">
            <div class="topbar-dd-head"><strong>Notifikasi</strong></div>
            <a href="#" class="topbar-dd-item">
                <span class="topbar-dd-icon topbar-dd-icon--danger d-flex align-items-center justify-content-center">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </span>
                <span>
                    <span class="d-block fw-medium">Contoh notifikasi</span>
                    <span class="d-block small text-secondary">Isi dari database Anda</span>
                </span>
            </a>
        </div>
    </div>

    {{-- Profil (hanya untuk pengguna yang login) --}}
    @auth
        <div class="topbar-dd-wrap topbar-profile" @click.outside="closeMenu('prof')">
            <button type="button" class="topbar-profile-btn d-flex align-items-center gap-2" @click="toggleMenu('prof')"
                :aria-expanded="(dd === 'prof').toString()" aria-controls="menu-prof" aria-label="Menu profil">
                <x-user-avatar :user="auth()->user()" class="topbar-avatar" />
                <span class="topbar-hide-sm small fw-semibold">{{ auth()->user()->name }}</span>
                <svg class="topbar-hide-sm text-secondary" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
            </button>

            <div id="menu-prof" class="topbar-dd topbar-dd--sm" x-show="dd === 'prof'" x-cloak x-transition.opacity.duration.100ms>
                <div class="topbar-dd-head">
                    <x-user-avatar :user="auth()->user()" class="topbar-avatar topbar-avatar--lg" />
                    <div>
                        <div class="fw-semibold text-truncate">{{ auth()->user()->name }}</div>
                        <div class="small text-secondary text-truncate">{{ auth()->user()->email }}</div>
                    </div>
                </div>

                <a href="{{ route('profile.edit') }}" class="topbar-dd-item"
                    @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Profil dan foto</span>
                </a>

                {{-- Hanya tampil di ponsel, karena toggle tema di topbar disembunyikan --}}
                <button type="button" class="topbar-dd-item topbar-dd-item--btn topbar-show-sm"
                    @click="$store.theme.set({ mode: $store.theme.resolved === 'dark' ? 'light' : 'dark' })">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <span x-text="$store.theme.resolved === 'dark' ? 'Tema terang' : 'Tema gelap'"></span>
                </button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="topbar-dd-item topbar-dd-item--btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    @endauth
</header>