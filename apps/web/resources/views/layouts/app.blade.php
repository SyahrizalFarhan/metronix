{{-- <!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Metronix') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html> --}}


<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Metronix') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|inter:400,500,600,700&display=swap"
        rel="stylesheet" />

    {{-- Pasang palet dan mode tersimpan SEBELUM paint pertama, supaya layar tidak
             berkedip terang lalu gelap. Mencerminkan resources/js/layout/theme.js;
             kunci 'mtk-theme' harus sama di kedua tempat. --}}
    <script>
        try {
            var s = JSON.parse(localStorage.getItem('mtk-theme')) || {},
                d = document.documentElement;
            if (/^[a-z]+$/.test(s.palette || '')) d.dataset.palette = s.palette;
            var m = s.mode || 'system';
            d.setAttribute('data-bs-theme',
                m === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : m);
        } catch (e) {}
    </script>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased">
    <div class="app-shell" x-data="sidebar" x-on:keydown.escape.window="closeMobile()">

        {{-- Backdrop (hanya ponsel) --}}
        <div class="sidebar-backdrop" x-show="mobileOpen" x-cloak x-transition.opacity x-on:click="closeMobile()"></div>

        @include('layouts.sidebar')

        {{-- Sidebar ciut tersimpan: pasang sebelum paint agar tidak menyusut setelah JS siap.
                 Kunci 'sidebar.collapsed' harus sama dengan resources/js/layout/sidebar.js. --}}
        <script>
            try {
                if (localStorage.getItem('sidebar.collapsed') === '1') {
                    document.querySelector('.sidebar').classList.add('is-collapsed');
                }
            } catch (e) {}
        </script>

        {{-- Kolom kanan: margin-kiri dari sidebar.css --}}
        <div class="app-main">
            @include('layouts.navigation')

            {{-- Padding halaman: 24px 32px 64px (ponsel 16px 16px 48px) --}}
            <main class="app-content">
                @isset($header)
                    <div class="mb-4">{{ $header }}</div>
                @endisset

                {{ $slot }}
            </main>
        </div>
        <dialog id="confirm-dialog" x-data class="w-100 mw-dialog p-0 border-0 rounded-3 bg-transparent">
            <div class="card">
                <div class="card-body">
                    <h2 class="mb-2" x-text="$store.confirm.title"></h2>
                    <p class="text-body-secondary mb-4" x-text="$store.confirm.message"></p>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary"
                            @click="$store.confirm.close()">Batal</button>
                        <button type="button" class="btn btn-danger" x-text="$store.confirm.confirmLabel"
                            @click="$store.confirm.accept()"></button>
                    </div>
                </div>
            </div>
        </dialog>
    </div>
</body>

</html>
