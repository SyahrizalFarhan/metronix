<?php // app/Models/WalletTransfer.php

namespace App\Models;

use App\Enums\TransactionMethod;
use App\Models\Concerns\HasAuditColumns;
use App\Support\NumberSequence;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// code, created_by, dan updated_by diisi sistem, bukan dari input form
#[Fillable(['transfer_date', 'from_method', 'to_method', 'amount', 'note'])]
class WalletTransfer extends Model
{
    use HasAuditColumns;

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'from_method' => TransactionMethod::class,
            'to_method' => TransactionMethod::class,
            'amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WalletTransfer $transfer) {
            $transfer->code ??= NumberSequence::generate('TRF');
        });
    }
}