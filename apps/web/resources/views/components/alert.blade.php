{{--
    Alert Bootstrap bertema (warna dari theme.css) yang hilang otomatis.
    Bootstrap : .alert, .alert-{type}, .alert-dismissible, .btn-close.
    Alpine    : tampil/sembunyi, hitung mundur, jeda saat disorot mouse atau difokus keyboard.
    Pemakaian : <x-alert type="success">Kategori ditambahkan.</x-alert>
                <x-alert type="danger" :timeout="0">...</x-alert>   (0 = tidak hilang otomatis)
    type      : success | danger | warning | info
--}}
@props(['type' => 'success', 'timeout' => null, 'dismissible' => true])

@php
    // Lama tampil (ms): pesan sukses singkat, kesalahan lebih lama karena perlu dibaca
    $delay = (int) ($timeout ?? match ($type) {
        'danger', 'warning' => 8000,
        default => 4000,
    });
@endphp

<div x-data="{
         show: true,
         timer: null,
         start() {
             clearTimeout(this.timer);
             if ({{ $delay }} > 0) this.timer = setTimeout(() => this.show = false, {{ $delay }});
         },
         stop() { clearTimeout(this.timer); },
     }"
     x-init="start()"
     x-show="show" x-transition.opacity.duration.200ms
     @mouseenter="stop()" @mouseleave="start()"
     @focusin="stop()" @focusout="start()"
     role="{{ in_array($type, ['danger', 'warning'], true) ? 'alert' : 'status' }}"
     {{ $attributes->class(['alert', "alert-{$type}", 'alert-dismissible' => $dismissible]) }}>
    {{ $slot }}

    @if ($dismissible)
        <button type="button" class="btn-close" aria-label="Tutup" @click="show = false"></button>
    @endif
</div>