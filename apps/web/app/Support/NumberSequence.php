<?php // app/Support/NumberSequence.php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Nomor urut per kunci, aman dari permintaan bersamaan.
 * Contoh: NumberSequence::generate('TRX') => "TRX-202610-0001" (urutan direset tiap bulan)
 */
final class NumberSequence
{
    public static function generate(string $prefix, int $width = 4): string
    {
        $period = now()->format('Ym');

        return sprintf('%s-%s-%0'.$width.'d', $prefix, $period, self::next($prefix.'-'.$period));
    }

    public static function next(string $key): int
    {
        return DB::transaction(function () use ($key) {
            DB::table('number_sequences')->insertOrIgnore(['key' => $key, 'last_number' => 0]);

            // Kunci baris sampai transaksi selesai, sehingga dua permintaan tidak mendapat nomor yang sama
            $current = (int) DB::table('number_sequences')->where('key', $key)->lockForUpdate()->value('last_number');
            $next = $current + 1;

            DB::table('number_sequences')->where('key', $key)->update(['last_number' => $next]);

            return $next;
        });
    }
}
