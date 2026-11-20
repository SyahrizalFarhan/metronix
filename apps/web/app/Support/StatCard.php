<?php // app/Support/StatCard.php

namespace App\Support;

use InvalidArgumentException;

/**
 * Data satu kartu ringkasan: ikon, nilai rupiah, dan (opsional) perbandingan dengan periode sebelumnya.
 * Semua angka dihitung di sini; tampilannya ada di resources/views/components/stat-card.blade.php.
 *
 * Pemakaian:
 *   StatCard::make('arrow-up', 'success', 'Pemasukan', 'bulan ini', $sekarang)
 *       ->compare($bulanLalu, upIsGood: true);
 *
 * Tampil di view: <x-stat-card :card="$card" /> atau banyak sekaligus: <x-stat-cards :cards="$cards" />
 */
final class StatCard
{
    /** Warna tema Bootstrap yang didukung (bg-*-subtle dan text-*-emphasis). */
    public const TONES = ['primary', 'success', 'danger', 'warning', 'info', 'secondary'];

    /**
     * @param  array{arrow: string, direction: ?string, pct: string, good: ?bool, change: string, fill: int}|null  $delta  perbandingan; null = kartu tanpa pembanding
     */
    public function __construct(
        public readonly string $icon,   // nama ikon Feather
        public readonly string $tone,
        public readonly string $label,
        public readonly string $caption,
        public readonly int $value,     // rupiah
        public readonly ?array $delta = null,
    ) {
        if (! in_array($tone, self::TONES, true)) {
            throw new InvalidArgumentException("Warna kartu tidak dikenal: {$tone}");
        }
    }

    public static function make(string $icon, string $tone, string $label, string $caption, int $value): self
    {
        return new self($icon, $tone, $label, $caption, $value);
    }

    /**
     * Rentang tanggal bulan ini dan bulan lalu (Y-m-d, batas ikut dihitung).
     *
     * @return array{this: array{0: string, 1: string}, last: array{0: string, 1: string}}
     */
    public static function months(): array
    {
        $last = now()->subMonthNoOverflow();

        return [
            'this' => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            'last' => [$last->copy()->startOfMonth()->toDateString(), $last->copy()->endOfMonth()->toDateString()],
        ];
    }

    /**
     * Bandingkan nilai kartu dengan pembanding ($before), mis. bulan lalu atau saldo awal bulan.
     *
     * @param  bool|null  $upIsGood  true: naik = kabar baik (hijau); false: naik = kabar buruk (merah); null: netral (abu-abu)
     * @param  int|null  $fill  isi bar 0-100; bawaan: nilai dibanding pembanding (penuh bila sama atau lebih)
     */
    public function compare(int $before, ?bool $upIsGood = true, ?int $fill = null): self
    {
        $change = $this->value - $before;

        if ($before > 0) {
            $arrow = $change === 0 ? '' : ($change > 0 ? '▲' : '▼');
            $direction = $change === 0 ? null : ($change > 0 ? 'naik' : 'turun');
            $pct = rtrim(rtrim(number_format(abs($change) / $before * 100, 1, ',', '.'), '0'), ',').'%';
            $good = ($change === 0 || $upIsGood === null) ? null : (($change > 0) === $upIsGood);
            $fill ??= (int) max(0, min(100, round($this->value / $before * 100)));
        } else {
            // Tanpa pembanding: persentase tidak bisa dihitung, jadi kartu tampil netral dengan bar kosong
            $arrow = '';
            $direction = null;
            $good = null;
            $fill = 0;
            $pct = ($before === 0 && $this->value !== 0) ? 'bulan pertama' : '–';
        }

        return new self($this->icon, $this->tone, $this->label, $this->caption, $this->value, [
            'arrow' => $arrow,
            'direction' => $direction,
            'pct' => $pct,
            'good' => $good, // true = hijau, false = merah, null = netral
            'change' => ($change >= 0 ? '+' : '-').Rupiah::format(abs($change)),
            'fill' => $fill,
        ]);
    }
}