{{--
    Pilihan tunggal berbentuk segmen (radio asli). Mendukung <form x-data="autoSubmit">.
    <x-segmented name="type" label="Jenis" :options="['' => 'Semua', 'income' => 'Pemasukan']" :value="$type" />
--}}
@props(['name', 'options', 'value' => null, 'label' => null])

<div class="seg" role="radiogroup" @if ($label) aria-label="{{ $label }}" @endif {{ $attributes }}>
    @foreach ($options as $optionValue => $optionLabel)
        <label>
            <input type="radio" name="{{ $name }}" value="{{ $optionValue }}" @checked((string) $value === (string) $optionValue)>
            <span>{{ $optionLabel }}</span>
        </label>
    @endforeach
</div>