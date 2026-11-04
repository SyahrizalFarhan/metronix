<?php // app/Enums/TransactionMethod.php

namespace App\Enums;

enum TransactionMethod: string
{
    case Online = 'online';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Cash => 'Langsung',
        };
    }

    /** Gaya tag: pri (warna aksen) atau line (netral). */
    public function tone(): string
    {
        return $this === self::Online ? 'pri' : 'line';
    }
}