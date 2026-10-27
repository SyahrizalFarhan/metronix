{{-- <x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required
                autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <div class="relative mt-1">
                <x-text-input id="password" class="block w-full pe-10" type="password" name="password" required
                    autocomplete="current-password" />

                <!-- Toggle View Password -->
                <button type="button" id="togglePassword"
                    class="btn btn-sm border-0 text-secondary position-absolute top-50 end-0 translate-middle-y me-1"
                    aria-label="Tampilkan password" aria-controls="password" aria-pressed="false">
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout> --}}

<x-guest-layout>
    <h1 class="login-title">Masuk ke {{ config('app.name') }}</h1>
    <p class="login-sub">Kelola keuangan dan perawatan motor Anda di satu tempat.</p>

    <!-- Session Status -->
    @if (session('status'))
        <div class="alert alert-success py-2" role="status">{{ session('status') }}</div>
    @endif

    {{-- Alpine: loading mencegah kirim ganda, remember menampilkan bantuan, pageshow mereset saat kembali (Back) --}}
    <form method="POST" action="{{ route('login') }}" class="d-flex flex-column gap-3"
          x-data="{ loading: false, remember: false }"
          @submit="loading ? $event.preventDefault() : loading = true"
          @pageshow.window="loading = false">
        @csrf

        <x-form.input name="email" label="Email" type="email" :value="old('email')"
            placeholder="nama@contoh.com" required autofocus autocomplete="username">
            <x-slot:icon>
                <i data-feather="mail"></i>
            </x-slot:icon>
        </x-form.input>

        <x-form.input name="password" label="Kata sandi" type="password"
            placeholder="Masukkan kata sandi" required autocomplete="current-password">
            <x-slot:icon>
                <i data-feather="lock"></i>
            </x-slot:icon>
        </x-form.input>

        <div class="d-flex justify-content-between align-items-center gap-3">
            <div class="form-check mb-0">
                <input id="remember_me" type="checkbox" name="remember" class="form-check-input" x-model="remember">
                <label for="remember_me" class="form-check-label">Ingat saya</label>
            </div>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="login-link">Lupa kata sandi?</a>
            @endif
        </div>

        <div x-show="remember" x-cloak class="form-text mt-0" role="status">
            Anda tetap masuk di perangkat ini. Jangan aktifkan di komputer bersama.
        </div>

        <x-form.submit class="w-100 login-submit">Masuk</x-form.submit>
    </form>
</x-guest-layout>
