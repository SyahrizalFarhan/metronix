{{-- Kolom cari dengan ikon. <x-form.search name="q" :value="$q" placeholder="Cari..." label="Cari transaksi" /> --}}
@props(['name' => 'q', 'label' => 'Cari'])

<label class="search-field">
    <i data-feather="search"></i>
    <input type="search" name="{{ $name }}" aria-label="{{ $label }}" {{ $attributes }}>
</label>