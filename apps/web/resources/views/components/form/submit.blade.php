{{--
    Tombol kirim dengan status loading (Alpine). Harus berada di dalam elemen yang punya
    state `loading`, mis. <form x-data="{ loading: false }" @submit="loading = true">.
--}}
<button type="submit" {{ $attributes->class(['btn', 'btn-primary']) }} :disabled="loading" :aria-busy="loading">
    <span x-show="loading" x-cloak class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
    {{ $slot }}
</button>