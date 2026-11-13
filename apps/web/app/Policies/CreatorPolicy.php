<?php // app/Policies/CreatorPolicy.php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Aturan bersama: hanya pembuat data yang boleh mengubah atau menghapusnya.
 * Hanya untuk model yang memakai HasAuditColumns.
 * Didaftarkan per model di AppServiceProvider (Gate::policy).
 */
class CreatorPolicy
{
    public function update(User $user, Model $record): bool
    {
        return $record->isCreatedBy($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->update($user, $record);
    }
}