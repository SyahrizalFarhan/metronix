{{--
    Field select: label + select + pesan error.
    Bootstrap : .form-label, .form-select, .is-invalid, .invalid-feedback.
    Alpine    : x-select (resources/js/components/select.js) agar pilihan bisa dicari.
    Pemakaian : <x-form.select name="type" label="Jenis"> <option ...> </x-form.select>
                <x-form.select name="type" label="Jenis" :searchable="false"> ... </x-form.select>
    Di dalam tabel/baris : tambahkan :hide-label="true".
    Nama berformat array ("items[3][category_id]") otomatis dicocokkan ke kunci kesalahan "items.3.category_id".
--}}
@props(['name', 'label', 'id' => null, 'searchable' => true, 'hideLabel' => false])

@php
    $errorKey = rtrim(str_replace(['][', '[', ']'], ['.', '.', ''], $name), '.');
@endphp

<div>
    <label for="{{ $id ?? $name }}" @class(['form-label', 'visually-hidden' => $hideLabel])>{{ $label }}</label>

    <select id="{{ $id ?? $name }}" name="{{ $name }}" @if ($searchable) x-select @endif
            {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($errorKey)]) }}>
        {{ $slot }}
    </select>

    @error($errorKey)
        <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
    @enderror
</div>