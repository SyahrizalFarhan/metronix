{{--
    Field select: label + select + pesan error.
    Bootstrap : .form-label, .form-select, .is-invalid, .invalid-feedback.
    Alpine    : x-select (resources/js/components/select.js) agar pilihan bisa dicari.
    Pemakaian : <x-form.select name="type" label="Jenis"> <option ...> </x-form.select>
                <x-form.select name="type" label="Jenis" :searchable="false"> ... </x-form.select>
--}}
@props(['name', 'label', 'id' => null, 'searchable' => true])

<div>
    <label for="{{ $id ?? $name }}" class="form-label">{{ $label }}</label>

    <select id="{{ $id ?? $name }}" name="{{ $name }}" @if ($searchable) x-select @endif
            {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
        {{ $slot }}
    </select>

    @error($name)
        <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
    @enderror
</div>