{{-- <nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav> --}}


{{--
    Navigation Metronik (hanya navbar atas, tanpa sidebar)

    Asumsi: elemen induk (x-data milik sidebar Anda) punya state `mobileOpen`.
    Tombol hamburger memakai `mobileOpen = true`. Semua state lain (dropdown, tema, jam)
    dikelola sendiri oleh x-data="navigation()" (lihat resources/js/navigation.js), jadi tidak mengganggu sidebar.
--}}
<header class="topbar" x-data="navigation()" x-init="init()"
        @keydown.window.ctrl.k.prevent="$refs.search.focus()"
        @keydown.escape.window="dd = null">

    {{-- Hamburger (mobile) --}}
    <button type="button" class="topbar-btn topbar-burger" @click="mobileOpen = true" aria-label="Buka menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>

    {{-- Tautan navigasi opsional dengan komponen x-nav-link Anda.
         Prototipe tidak punya tautan di topbar, jadi dikomentari.
         Catatan: kelas di x-nav-link berbasis Tailwind (border-indigo-400, dst.),
         tidak tampil benar di proyek Bootstrap kecuali Tailwind juga dimuat.
    <nav class="topbar-links topbar-hide-sm">
        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
            {{ __('Dashboard') }}
        </x-nav-link>
    </nav>
    --}}

    {{-- Pencarian --}}
    <label class="topbar-search">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input x-ref="search" type="search" aria-label="Cari" placeholder="Cari transaksi, motor, catatan">
        <span class="topbar-kbd topbar-hide-sm">Ctrl K</span>
    </label>

    <div class="topbar-spacer"></div>

    {{-- Jam WIB --}}
    <span class="topbar-clock topbar-hide-sm">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <strong x-text="clock">--:--</strong><span>WIB</span>
    </span>

    {{-- Toggle tema --}}
    <div class="topbar-toggle topbar-hide-sm" role="group" aria-label="Mode tampilan">
        <button type="button" class="topbar-btn" @click="setMode('light')" :aria-pressed="(mode === 'light').toString()" aria-label="Tema terang">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>
        </button>
        <button type="button" class="topbar-btn" @click="setMode('dark')" :aria-pressed="(mode === 'dark').toString()" aria-label="Tema gelap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
    </div>

    {{-- Notifikasi --}}
    <div class="topbar-dd-wrap" @click.outside="dd === 'notif' && (dd = null)">
        <button type="button" class="topbar-btn" @click="dd = dd === 'notif' ? null : 'notif'"
                :aria-expanded="(dd === 'notif').toString()" aria-label="Notifikasi">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            {{-- Tampilkan bila ada notifikasi belum dibaca: --}}
            {{-- <span class="topbar-dot">2</span> --}}
        </button>
        <div class="topbar-dd" x-show="dd === 'notif'" x-cloak x-transition.opacity.duration.100ms role="region" aria-label="Notifikasi">
            <div class="topbar-dd-head"><strong>Notifikasi</strong></div>
            {{-- Ganti dengan @forelse ($notifikasi as $n) ... @empty ... @endforelse --}}
            <a href="#" class="topbar-dd-item">
                <span class="topbar-dd-icon topbar-dd-icon--danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </span>
                <span>
                    <span class="d-block fw-medium">Contoh notifikasi</span>
                    <span class="d-block small text-secondary">Isi dari database Anda</span>
                </span>
            </a>
        </div>
    </div>

    {{-- Profil --}}
    <div class="topbar-dd-wrap topbar-profile" @click.outside="dd === 'prof' && (dd = null)">
        <button type="button" class="topbar-profile-btn" @click="dd = dd === 'prof' ? null : 'prof'"
                :aria-expanded="(dd === 'prof').toString()" aria-label="Menu profil">
            <span class="topbar-avatar">{{ Auth::user()->initials }}</span>
            <span class="topbar-hide-sm small fw-semibold">{{ Auth::user()->name }}</span>
            <svg class="topbar-hide-sm text-secondary" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="topbar-dd topbar-dd--sm" x-show="dd === 'prof'" x-cloak x-transition.opacity.duration.100ms>
            <div class="topbar-dd-head d-block">
                <div class="fw-semibold">{{ Auth::user()->name }}</div>
                <div class="small text-secondary">{{ Auth::user()->email }}</div>
            </div>
            <a href="{{ route('profile.edit') }}" class="topbar-dd-item">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Profil</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="topbar-dd-item topbar-dd-item--btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</header>
