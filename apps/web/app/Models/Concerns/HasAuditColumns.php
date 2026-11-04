<?php // app/Models/Concerns/HasAuditColumns.php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * Kolom standar setiap tabel domain: created_at, updated_at, created_by, updated_by, deleted_at.
 * Pasangannya di migration: $table->auditColumns().
 */
trait HasAuditColumns
{
    use SoftDeletes;

    public static function bootHasAuditColumns(): void
    {
        static::creating(function (Model $model) {
            $model->created_by ??= Auth::id();
            $model->updated_by ??= $model->created_by;
        });

        static::updating(function (Model $model) {
            // Perubahan yang hanya menyentuh remember_token (login/logout) bukan perubahan data
            $changed = array_diff(array_keys($model->getDirty()), ['remember_token']);

            // Hanya saat ada pengguna login; proses konsol/queue tidak menimpa dengan null
            if ($changed && Auth::check() && ! $model->isDirty('updated_by')) {
                $model->updated_by = Auth::id();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Data milik pengguna: yang dibuat olehnya. */
    public function scopeCreatedBy(Builder $query, User $user): void
    {
        $query->where($this->qualifyColumn('created_by'), $user->getKey());
    }
}