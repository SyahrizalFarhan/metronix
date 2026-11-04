<?php // app/Models/Transaction.php

namespace App\Models;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Models\Concerns\HasAuditColumns;
use App\Support\NumberSequence;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// code, created_by, dan updated_by diisi sistem, bukan dari input form
#[Fillable(['transaction_date', 'description', 'type', 'category_id', 'method', 'amount'])]
class Transaction extends Model
{
    use HasAuditColumns;

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'type' => TransactionType::class,
            'method' => TransactionMethod::class,
            'amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            $transaction->code ??= NumberSequence::generate('TRX');
        });
    }

    /** withTrashed(): riwayat tetap menampilkan nama kategori yang sudah dihapus. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class)->withTrashed();
    }

    /** "21 Okt"; tahun ditambahkan bila bukan tahun berjalan. */
    protected function shortDate(): Attribute
    {
        return Attribute::get(fn () => $this->transaction_date
            ->locale('id')
            ->translatedFormat($this->transaction_date->isCurrentYear() ? 'j M' : 'j M Y'));
    }

    /** Filter daftar: q (deskripsi atau kode), type, category, method. Nilai kosong diabaikan. */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $q->where(fn (Builder $q) => $q->where('description', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->when($filters['type'] ?? null, fn (Builder $q, TransactionType $type) => $q->where('type', $type))
            ->when($filters['category'] ?? null, fn (Builder $q, TransactionCategory $category) => $q->where('category_id', $category->getKey()))
            ->when($filters['method'] ?? null, fn (Builder $q, TransactionMethod $method) => $q->where('method', $method));
    }
}