<?php // app/Enums/TransactionMethod.php

namespace App\Enums;

enum TransactionMethod: string
{
    case Online = 'online';
    case Cash = 'cash';
    case Coins = 'coins';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Cash => 'Langsung',
            self::Coins => 'Recehan',
        };
    }

    /** Gaya tag: pri (warna aksen) atau line (netral). */
    public function tone(): string
    {
       return match ($this) {
            self::Online => 'pri',
            self::Cash => 'line',
            self::Coins => 'warn',
        };
    }
}