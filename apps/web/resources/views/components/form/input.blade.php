{{--
    Field form: label + input + pesan error.
    Bootstrap : .form-label, .form-control, .is-invalid, .invalid-feedback, .form-text, utilitas posisi.
    Alpine    : khusus type="password" -> tombol tampil/sembunyikan (ikon eye / eye-off) + peringatan Caps Lock.
    Ikon      : Feather lewat data-feather (diganti jadi SVG oleh feather.replace() di app.js).
    Pemakaian : <x-form.input name="email" label="Email" type="email" :value="old('email')" required>
                    <x-slot:icon><i data-feather="mail"></i></x-slot:icon>   (opsional)
                </x-form.input>
    Halaman di dalam aplikasi: tambahkan wrapper-class="" supaya ukuran khusus halaman login
    (kelas login-input) tidak ikut terpakai. Halaman login tidak perlu mengisinya.
    Atribut lain (value, placeholder, required, autocomplete, ...) diteruskan ke <input>.
    Di dalam tabel/baris : tambahkan :hide-label="true" (label disembunyikan secara visual, tetap terbaca pembaca layar).
    Nama berformat array ("items[3][amount]") otomatis dicocokkan ke kunci kesalahan "items.3.amount".
--}}
@props(['name', 'label', 'type' => 'text', 'id' => null, 'wrapperClass' => 'login-input', 'hideLabel' => false])

@php
    $errorKey = rtrim(str_replace(['][', '[', ']'], ['.', '.', ''], $name), '.');
@endphp

<div @if ($type === 'password') x-data="{ show: false, caps: false }" @pageshow.window="show = false" @endif>
    <label for="{{ $id ?? $name }}" @class(['form-label', 'visually-hidden' => $hideLabel])>{{ $label }}</label>

    <div @class(['position-relative', $wrapperClass, 'has-icon' => isset($icon)])>
        @isset($icon)
            <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-body-secondary" aria-hidden="true">{{ $icon }}</span>
        @endisset

        <input id="{{ $id ?? $name }}" name="{{ $name }}"
               @if ($type === 'password')
                   :type="show ? 'text' : 'password'"
                   autocapitalize="off" spellcheck="false"
                   @keydown="caps = $event.getModifierState('CapsLock')"
                   @keyup="caps = $event.getModifierState('CapsLock')"
                   @blur="caps = false"
               @else
                   type="{{ $type }}"
               @endif
               {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($errorKey)]) }}>

        @if ($type === 'password')
            {{-- Label statis + aria-pressed: pembaca layar tidak mendengar dua perubahan sekaligus --}}
            <button type="button" aria-label="Tampilkan kata sandi" aria-controls="{{ $id ?? $name }}"
                    class="btn btn-sm border-0 text-secondary position-absolute top-50 end-0 translate-middle-y me-1"
                    :aria-pressed="show.toString()"
                    @mousedown.prevent
                    @click="show = !show">
                <span x-show="!show"><i data-feather="eye"></i></span>
                <span x-show="show" x-cloak><i data-feather="eye-off"></i></span>
            </button>
        @endif
    </div>

    @if ($type === 'password')
        <div x-show="caps" x-cloak class="form-text text-warning-emphasis" role="status">Caps Lock sedang aktif.</div>
    @endif

    @error($errorKey)
        <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
    @enderror
</div>