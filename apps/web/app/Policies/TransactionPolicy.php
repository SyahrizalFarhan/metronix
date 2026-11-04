<?php // app/Policies/TransactionPolicy.php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /** Hanya pembuat transaksi yang boleh mengubah atau menghapusnya. */
    public function update(User $user, Transaction $transaction): bool
    {
        return (int) $transaction->created_by === (int) $user->id;
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->update($user, $transaction);
    }
}