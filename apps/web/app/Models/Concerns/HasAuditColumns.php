<?php // app/Models/Concerns/HasAuditColumns.php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak setiap data: created_at/created_by, updated_at/updated_by, deleted_at/deleted_by.
 * Pasangannya di migration: $table->auditColumns().
 *
 * Hapus  : soft delete, deleted_at dan deleted_by terisi.
 * Pulih  : $model->restore(), deleted_at dan deleted_by dikosongkan, updated_by berisi pemulihnya.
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

        // Siapa yang menghapus: dicatat sebelum soft delete berjalan.
        // saveQuietly agar updated_by tidak ikut berubah.
        static::deleting(function (Model $model) {
            if (! $model->isForceDeleting() && Auth::check() && static::hasDeletedByColumn($model)) {
                $model->forceFill(['deleted_by' => Auth::id()])->saveQuietly();
            }
        });

        // Data dipulihkan: jejak penghapusan dibersihkan. updated_by otomatis berisi pemulihnya,
        // karena restore() menyimpan perubahan lewat hook "updating" di atas.
        static::restoring(function (Model $model) {
            if (static::hasDeletedByColumn($model)) {
                $model->deleted_by = null;
            }
        });
    }

    /** Kolom deleted_by sudah ada di tabel ini? Hasilnya disimpan per tabel selama request berjalan. */
    protected static function hasDeletedByColumn(Model $model): bool
    {
        static $known = [];

        return $known[$model->getTable()] ??= Schema::hasColumn($model->getTable(), 'deleted_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /** Data milik pengguna: yang dibuat olehnya. */
    public function scopeCreatedBy(Builder $query, User $user): void
    {
        $query->where($this->qualifyColumn('created_by'), $user->getKey());
    }

    public function isCreatedBy(User $user): bool
    {
        return (int) $this->created_by === (int) $user->getKey();
    }
}