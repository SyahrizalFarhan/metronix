{{-- <x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout> --}}

<x-app-layout>
    <div class="pf">

        {{-- Toast status --}}
        @if (session('status'))
            @php
                $toast = [
                    'profile-updated' => 'Profil disimpan.',
                    'password-updated' => 'Kata sandi diperbarui.',
                    'verification-link-sent' => 'Tautan verifikasi baru telah dikirim ke email Anda.',
                ][session('status')] ?? null;
            @endphp
            @if ($toast)
                <div class="pf-toast" role="status"
                     x-data="{ show: true }" x-init="setTimeout(() => show = false, 3500)"
                     x-show="show" x-transition.opacity>{{ $toast }}</div>
            @endif
        @endif

        {{-- Header halaman --}}
        <div class="pf-head">
            <div>
                <div class="pf-crumb">Sistem / Pengaturan / Profil</div>
                <h1 class="pf-title">Profil</h1>
                <div class="pf-sub">Kelola informasi akun Anda</div>
            </div>
            <button type="submit" form="profile-form" class="pf-btn pf-btn--primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                Simpan perubahan
            </button>
        </div>

        {{-- ================= Kartu profil ================= --}}
        <form id="profile-form" method="POST" action="{{ route('profile.update') }}"
              enctype="multipart/form-data" class="pf-card"
              x-data="{
                  preview: @js($user->avatar_url),
                  remove: false,
                  error: '',
                  pick(e) {
                      const file = e.target.files[0];
                      this.error = '';
                      if (!file) return;
                      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                          this.error = 'Format foto harus JPG, PNG, atau WebP.';
                          e.target.value = '';
                          return;
                      }
                      if (file.size > 2 * 1024 * 1024) {
                          this.error = 'Ukuran foto maksimal 2 MB.';
                          e.target.value = '';
                          return;
                      }
                      this.preview = URL.createObjectURL(file);
                      this.remove = false;
                  },
                  clear() {
                      this.$refs.file.value = '';
                      this.preview = null;
                      this.remove = true;
                      this.error = '';
                  }
              }">
            @csrf
            @method('PATCH')

            <div class="pf-who">
                <div class="pf-av">
                    <template x-if="preview">
                        <img :src="preview" alt="Foto profil" class="pf-av-img">
                    </template>
                    <span x-show="!preview">{{ $user->initials }}</span>
                </div>
                <div>
                    <div class="pf-who-name">{{ $user->name }}</div>
                    <div class="pf-who-role">Pemilik akun</div>
                </div>
                <div class="pf-who-actions">
                    <button type="button" class="pf-btn" @click="$refs.file.click()">Ganti foto</button>
                    <button type="button" class="pf-btn" x-show="preview" x-cloak @click="clear()">Hapus foto</button>
                </div>

                <input type="file" name="avatar" x-ref="file" hidden
                       accept="image/jpeg,image/png,image/webp" @change="pick($event)">
                <input type="hidden" name="remove_avatar" :value="remove ? 1 : 0">
            </div>

            <p class="pf-error" x-show="error" x-cloak x-text="error" role="alert"></p>
            @error('avatar')
                <p class="pf-error" role="alert">{{ $message }}</p>
            @enderror

            <div class="pf-form pf-form--two">
                <div class="pf-field">
                    <label for="name" class="pf-label">Nama lengkap</label>
                    <input id="name" name="name" type="text" class="pf-input" required
                           autocomplete="name" value="{{ old('name', $user->name) }}"
                           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')
                        <p class="pf-error" id="name-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pf-field">
                    <label for="email" class="pf-label">Email</label>
                    <input id="email" name="email" type="email" class="pf-input" required
                           autocomplete="username" value="{{ old('email', $user->email) }}"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p class="pf-error" id="email-error">{{ $message }}</p>
                    @enderror

                    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <p class="pf-hint">
                            Email belum diverifikasi.
                            <button type="submit" form="send-verification" class="pf-link">
                                Kirim ulang tautan verifikasi
                            </button>
                        </p>
                    @endif
                </div>
            </div>
        </form>

        {{-- Form terpisah (HTML tidak mengizinkan form bersarang) --}}
        <form id="send-verification" method="POST" action="{{ route('verification.send') }}" hidden>
            @csrf
        </form>

        {{-- ================= Kartu kata sandi ================= --}}
        <form id="kata-sandi" method="POST" action="{{ route('password.update') }}" class="pf-card">
            @csrf
            @method('PUT')

            <h2 class="pf-card-title">
                <span class="pf-card-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </span>
                Ubah kata sandi
            </h2>

            <div class="pf-form pf-form--two">
                <div class="pf-field">
                    <label for="current_password" class="pf-label">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" class="pf-input"
                           autocomplete="current-password" placeholder="••••••••"
                           @if ($errors->updatePassword->has('current_password')) aria-invalid="true" @endif>
                    @foreach ($errors->updatePassword->get('current_password') as $message)
                        <p class="pf-error">{{ $message }}</p>
                    @endforeach
                </div>
                <div></div>

                <div class="pf-field">
                    <label for="password" class="pf-label">Kata sandi baru</label>
                    <input id="password" name="password" type="password" class="pf-input"
                           autocomplete="new-password" placeholder="Minimal 8 karakter"
                           @if ($errors->updatePassword->has('password')) aria-invalid="true" @endif>
                    <p class="pf-hint">Gunakan kombinasi huruf, angka, dan simbol.</p>
                    @foreach ($errors->updatePassword->get('password') as $message)
                        <p class="pf-error">{{ $message }}</p>
                    @endforeach
                </div>

                <div class="pf-field">
                    <label for="password_confirmation" class="pf-label">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           class="pf-input" autocomplete="new-password">
                    @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                        <p class="pf-error">{{ $message }}</p>
                    @endforeach
                </div>
            </div>

            <div class="pf-actions">
                <button type="submit" class="pf-btn">Perbarui kata sandi</button>
            </div>
        </form>

    </div>
</x-app-layout>
