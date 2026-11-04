{{-- Tag status. <x-tag tone="ok|warn|bad|pri|line">Teks</x-tag>. Warna dari token tema (bootstrap-theme.css). --}}
@props(['tone' => 'line'])

@php
    $classes = match ($tone) {
        'ok' => 'bg-success-subtle text-success-emphasis',
        'warn' => 'bg-warning-subtle text-warning-emphasis',
        'bad' => 'bg-danger-subtle text-danger-emphasis',
        'pri' => 'bg-primary-subtle text-primary-emphasis',
        default => 'border text-body-2',
    };
@endphp

<span {{ $attributes->class(['badge', $classes]) }}>{{ $slot }}</span>