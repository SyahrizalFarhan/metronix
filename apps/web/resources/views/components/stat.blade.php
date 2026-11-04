{{-- Kartu angka ringkasan. <x-stat label="Pemasukan" :value="Rupiah::format($n)" caption="Oktober 2026" /> --}}
@props(['label', 'value', 'caption' => null])

<div {{ $attributes->class(['card', 'h-100']) }}>
    <div class="card-body">
        <div class="text-body-secondary">{{ $label }}</div>
        <div class="text-display mt-2 mb-1">{{ $value }}</div>
        @if ($caption)
            <div class="text-xs text-body-secondary">{{ $caption }}</div>
        @endif
    </div>
</div>