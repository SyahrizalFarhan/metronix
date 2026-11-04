{{--
    Page Length: jumlah baris per halaman. Harus berada di dalam <form method="GET">; memilih nilai
    langsung mengirim form. Pilihan dan nilai bawaan ada di App\Support\PageLength.
    Pemakaian : <x-page-length :value="$pageLength" />
--}}
@props(['value', 'label' => 'Baris per halaman'])

<div class="position-relative" x-data="{ open: false, value: {{ (int) $value }} }"
     @keydown.escape.window="open = false" @click.outside="open = false">
    <input type="hidden" name="page_length" :value="value">

    <button type="button" class="btn btn-outline-secondary btn-icon"
            :class="{ active: open, 'border-primary': open }"
            aria-haspopup="true" :aria-expanded="open.toString()" aria-label="{{ $label }}: {{ $value }}"
            @click="open = !open">
        <i data-feather="menu"></i>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms role="menu" aria-label="{{ $label }}"
         class="dropdown-menu show top-100 end-0 mt-1 px-2">
        <div class="dropdown-header text-xs px-2">{{ $label }}</div>

        @foreach (\App\Support\PageLength::OPTIONS as $option)
            <button type="button" role="menuitemradio" :aria-checked="(value === {{ $option }}).toString()"
                    class="dropdown-item rounded-2 d-flex align-items-center justify-content-between"
                    :class="{ 'bg-primary-subtle text-primary-emphasis fw-medium': value === {{ $option }} }"
                    @click="value = {{ $option }}; open = false; $nextTick(() => $root.closest('form').requestSubmit())">
                {{ $option }}
                <span x-show="value === {{ $option }}"><i data-feather="check"></i></span>
            </button>
        @endforeach
    </div>
</div>