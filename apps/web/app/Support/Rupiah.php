<?php

namespace App\Support;

class Rupiah
{
    public static function format(int $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
    }

    /** "1.500.000" menjadi "1500000"; nilai lain dibiarkan agar validasi 'integer' menolaknya. */
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        return preg_match('/^\d{1,3}(\.\d{3})+$/', $value) ? str_replace('.', '', $value) : $value;
    }
}