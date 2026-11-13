{{--
    Tombol kirim dengan status loading (Alpine). Harus berada di dalam elemen yang punya
    state `loading`, mis. <form x-data="{ loading: false }" @submit="loading = true">.
    Opsional: disabled-when="ekspresi Alpine" untuk menonaktifkan tombol di luar status loading,
    mis. <x-form.submit disabled-when="total === 0">.
--}}
@props(['disabledWhen' => 'false'])

<button type="submit" {{ $attributes->class(['btn', 'btn-primary']) }} :disabled="loading || ({{ $disabledWhen }})" :aria-busy="loading">
    <span x-show="loading" x-cloak class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
    {{ $slot }}
</button>