@use('App\Support\Rupiah')

{{--
    Kartu angka ringkasan. Tiga cara pakai, satu file:

    1. Banyak kartu dalam satu baris (halaman Transaksi, Dompet, Tabungan recehan):
         <x-stat :cards="$cards" />            $cards = array App\Support\StatCard
    2. Satu kartu lengkap (ikon, persentase, bar perbandingan):
         <x-stat :card="$card" />              $card = App\Support\StatCard
    3. Kartu sederhana tanpa ikon dan perbandingan (cara lama, tetap berlaku):
         <x-stat label="Pemasukan" :value="Rupiah::format($n)" caption="Oktober 2026" />

    Angka (persentase, panah, warna, bar) dihitung di App\Support\StatCard, bukan di view ini.
--}}
@props(['cards' => null, 'card' => null, 'label' => null, 'value' => null, 'caption' => null])

@if ($cards !== null)
    {{-- 1. Baris kartu: 1 kolom di ponsel, 2 di tablet, 3 di layar lebar --}}
    <div {{ $attributes->class(['row', 'row-cols-1', 'row-cols-md-2', 'row-cols-xl-3', 'g-4']) }}>
        @foreach ($cards as $item)
            <div class="col">
                <x-stat :card="$item" />
            </div>
        @endforeach
    </div>
@elseif ($card !== null)
    {{-- 2. Satu kartu lengkap --}}
    @php $delta = $card->delta; @endphp

    <div {{ $attributes->class(['card', 'h-100']) }}>
        <div class="card-body p-3">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex flex-shrink-0 align-items-center justify-content-center rounded-3 bg-{{ $card->tone }}-subtle text-{{ $card->tone }}-emphasis"
                    style="width: 2.5rem; height: 2.5rem" aria-hidden="true">
                    <i data-feather="{{ $card->icon }}"></i>
                </span>

                <div class="flex-grow-1">
                    <div class="fw-medium lh-sm">{{ $card->label }}</div>
                    <div class="text-body-secondary small lh-sm">{{ $card->caption }}</div>
                </div>

                @if ($delta)
                    <span @class([
                        'fw-semibold', 'small', 'text-nowrap',
                        'text-success' => $delta['good'] === true,
                        'text-danger' => $delta['good'] === false,
                        'text-body-secondary' => $delta['good'] === null,
                    ])>
                        @if ($delta['arrow'])
                            <span aria-hidden="true">{{ $delta['arrow'] }}</span><span class="visually-hidden">{{ $delta['direction'] }}</span>
                        @endif
                        {{ $delta['pct'] }}
                    </span>
                @endif
            </div>

            <div @class(['fs-3', 'fw-bold', 'lh-1', 'mt-3', 'mb-2' => $delta])>{{ Rupiah::format($card->value) }}</div>

            @if ($delta)
                <div class="d-flex justify-content-between small text-body-secondary mb-1">
                    <span>Perubahan</span>
                    <span class="fw-semibold text-body">{{ $delta['change'] }}</span>
                </div>
                <div class="progress" style="height: 0.25rem" role="progressbar"
                    aria-label="Perbandingan {{ $card->label }} dengan periode sebelumnya"
                    aria-valuenow="{{ $delta['fill'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div @class(['progress-bar', 'bg-dark' => $delta['good'] !== false, 'bg-danger' => $delta['good'] === false])
                        style="width: {{ $delta['fill'] }}%"></div>
                </div>
            @endif
        </div>
    </div>
@else
    {{-- 3. Kartu sederhana (cara lama, tidak berubah) --}}
    <div {{ $attributes->class(['card', 'h-100']) }}>
        <div class="card-body">
            <div class="text-body-secondary">{{ $label }}</div>
            <div class="text-display mt-2 mb-1">{{ $value }}</div>
            @if ($caption)
                <div class="text-xs text-body-secondary">{{ $caption }}</div>
            @endif
        </div>
    </div>
@endif