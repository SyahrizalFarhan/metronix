{{--
    Tombol aksi yang mengikuti route. Bila route belum dibuat, tampil sebagai tombol nonaktif;
    begitu route ada, otomatis menjadi tautan (tanpa mengubah halaman).
    Pemakaian : <x-action route="transactions.create" variant="primary">Catat transaksi</x-action>
                <x-action route="transactions.export" :params="request()->query()">Ekspor</x-action>
--}}
@props(['route', 'variant' => 'outline-secondary', 'params' => []])

@if (Route::has($route))
    <a href="{{ route($route, $params) }}" {{ $attributes->class(['btn', "btn-{$variant}"]) }}>{{ $slot }}</a>
@else
    <button type="button" disabled title="Segera hadir" {{ $attributes->class(['btn', "btn-{$variant}"]) }}>{{ $slot }}</button>
@endif