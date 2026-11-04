<?php // app/Support/PageLength.php

namespace App\Support;

use Illuminate\Http\Request;

/** Jumlah baris per halaman (Page Length) untuk semua tabel. Parameter query: page_length. */
final class PageLength
{
    public const OPTIONS = [10, 25, 50, 100];
    public const DEFAULT = 10;

    public static function resolve(Request $request): int
    {
        $value = $request->integer('page_length', self::DEFAULT);

        return in_array($value, self::OPTIONS, true) ? $value : self::DEFAULT;
    }
}