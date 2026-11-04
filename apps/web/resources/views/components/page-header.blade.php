{{--
    Kepala halaman. <x-page-header title="Daftar transaksi" breadcrumb="Keuangan / Transaksi" subtitle="...">
                        <x-slot:actions> tombol-tombol </x-slot:actions>
                    </x-page-header>
--}}
@props(['title', 'breadcrumb' => null, 'subtitle' => null])

<div {{ $attributes->class(['d-flex', 'flex-wrap', 'align-items-end', 'justify-content-between', 'gap-3']) }}>
    <div>
        @if ($breadcrumb)
            <div class="text-xs text-body-secondary">{{ $breadcrumb }}</div>
        @endif
        <h1 class="mt-1 mb-0">{{ $title }}</h1>
        @if ($subtitle)
            <div class="text-body-secondary mt-1">{{ $subtitle }}</div>
        @endif
    </div>

    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>