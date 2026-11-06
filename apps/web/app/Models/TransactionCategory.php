<?php // app/Models/TransactionCategory.php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

// slug dibuat otomatis dari nama dan tidak berubah saat nama diubah
#[Fillable(['name', 'type', 'sort_order', 'is_active'])]
class TransactionCategory extends Model
{
    use HasAuditColumns;

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TransactionCategory $category) {
            $category->slug ??= Str::slug($category->name);
        });
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'category_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('type')->orderBy('sort_order')->orderBy('name');
    }

    /** Gaya tag di daftar: hijau untuk kategori pemasukan, selain itu netral. */
    public function tone(): string
    {
        return $this->type === TransactionType::Income ? 'ok' : 'bad';
    }
}