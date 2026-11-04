<?php // app/Enums/TransactionType.php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Pemasukan',
            self::Expense => 'Pengeluaran',
        };
    }

    /** Tanda di depan nominal pada daftar. */
    public function sign(): string
    {
        return $this === self::Income ? '+' : '-';
    }

    /** Gaya tag jenis transaksi. */
    public function tone(): string
    {
        return $this === self::Income ? 'ok' : 'bad';
    }
}
