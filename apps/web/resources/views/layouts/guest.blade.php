{{-- <!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html> --}}


<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
<body>
    <div class="login row g-0 min-vh-100">

        {{-- ============ Kolom kiri: isi halaman ($slot) ============ --}}
        <div class="login-left col-lg-6 col-xl-4 d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3 fw-semibold fs-6"><span class="login-logo">{{ mb_substr(config('app.name'), 0, 1) }}</span>{{ config('app.name') }}</div>

                {{-- Tombol tema terang/gelap (store `theme` dari theme.js, Alpine) --}}
                <div class="topbar-toggle" x-data role="group" aria-label="Mode tampilan">
                    <button type="button" class="topbar-btn" @click="$store.theme.set({ mode: 'light' })"
                            :aria-pressed="($store.theme.resolved === 'light').toString()" aria-label="Tema terang">
                        <i data-feather="sun"></i>
                    </button>
                    <button type="button" class="topbar-btn" @click="$store.theme.set({ mode: 'dark' })"
                            :aria-pressed="($store.theme.resolved === 'dark').toString()" aria-label="Tema gelap">
                        <i data-feather="moon"></i>
                    </button>
                </div>
            </div>

            <div class="login-main">
                {{ $slot }}
            </div>

            <div class="login-foot">&copy; {{ now()->year }} {{ config('app.name') }}. Farhan Dev.</div>
        </div>

        {{-- ============ Kolom kanan: ringkasan produk (disembunyikan di layar kecil) ============ --}}
        <div class="login-right col d-none d-lg-flex align-items-center justify-content-center" aria-hidden="true">
            <div class="login-right-inner">
                <div class="login-headline">Catat keuangan dan rawat motor dalam satu tempat.</div>

                <ul class="login-feat list-unstyled mb-0 d-flex flex-column gap-3">
                    <li class="d-flex align-items-center gap-3">
                        <span class="d-flex text-primary-emphasis"><i data-feather="credit-card"></i></span>
                        <span>Pantau pemasukan dan pengeluaran bulanan</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="d-flex text-primary-emphasis"><i data-feather="tool"></i></span>
                        <span>Pengingat servis dan umur komponen</span>
                    </li>
                    <li class="d-flex align-items-center gap-3">
                        <span class="d-flex text-primary-emphasis"><i data-feather="shopping-bag"></i></span>
                        <span>Rencana pembelian dengan target tabungan</span>
                    </li>
                </ul>

                <div class="card login-preview">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="theme-tile">
                            <i data-feather="credit-card"></i>
                        </span>
                        <span class="fw-semibold small" style="color: var(--mtk-ok-text)">▲ 4,2%</span>
                    </div>
                    <div class="theme-amount">Rp 8.450.000</div>
                    <div class="small text-body-secondary mb-3">Saldo semua rekening</div>
                    <div class="theme-bar"><div style="width: 62%"></div></div>
                    <div class="d-flex gap-2 mt-3">
                        <span class="theme-tag theme-tag--ok">Aman</span>
                        <span class="theme-tag theme-tag--warn">Segera ganti</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>