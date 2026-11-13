<?php // app/Support/WalletBalance.php

namespace App\Support;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Buku kas tunai per pengguna, dibaca dari transaksi:
 * - kategori "Tarik tunai" (slug tarik-tunai): uang masuk ke tunai, apa pun jenis dan metodenya;
 * - metode Langsung: pemasukan menambah, pengeluaran mengurangi.
 * Aturan: saldo tidak boleh minus di titik mana pun (lihat shortfall()).
 */
final class WalletBalance
{
    /** Nama kategori sistem (huruf kecil). Pencocokan tidak membedakan huruf besar/kecil. */
    public const WITHDRAWAL_NAME = 'tarik tunai';
    public const ADMIN_FEE_NAME = 'biaya admin';

    private const PENDING_ID = 999999999; // urutan terakhir untuk baris yang belum disimpan

    /**
     * Buku kas urut tanggal naik, tiap baris memuat 'balance' (saldo setelah baris itu).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function ledger(User $user, ?int $excludeTransactionId = null): Collection
    {
        $balance = 0;

        return self::sorted(self::entries($user, $excludeTransactionId))
            ->map(function (array $entry) use (&$balance) {
                $balance += $entry['in'] - $entry['out'];

                return $entry + ['balance' => $balance];
            });
    }

    public static function balance(User $user): int
    {
        return (int) (self::ledger($user)->last()['balance'] ?? 0);
    }

    /**
     * Titik pertama saat saldo menjadi minus bila $extra ditambahkan dan transaksi yang dikecualikan dibuang.
     * null = aman. 'no_cash' = belum ada uang masuk sama sekali sebelum titik itu.
     *
     * @param  array<int, array<string, mixed>>  $extra  baris hipotetis dari proposedEntry()
     * @return array{date: string, balance: int, no_cash: bool}|null
     */
    public static function shortfall(User $user, array $extra = [], ?int $excludeTransactionId = null): ?array
    {
        $balance = 0;
        $anyIn = false;

        foreach (self::sorted(self::entries($user, $excludeTransactionId)->concat($extra)) as $entry) {
            $balance += $entry['in'] - $entry['out'];

            if ($balance < 0) {
                return ['date' => $entry['date'], 'balance' => $balance, 'no_cash' => ! $anyIn];
            }

            $anyIn = $anyIn || $entry['in'] > 0;
        }

        return null;
    }

    /**
     * Baris hipotetis untuk shortfall(): dampak transaksi yang akan disimpan terhadap uang tunai.
     * null = transaksi ini tidak menyentuh uang tunai.
     */
    public static function proposedEntry(string $date, string $type, string $method, ?int $categoryId, int $amount): ?array
    {
        $day = Carbon::parse($date);

        if ($categoryId !== null && in_array($categoryId, self::withdrawalCategoryIds(), true)) {
            return self::entry($day, $amount, 0, 'withdrawal', self::PENDING_ID, 'Tarik tunai', null, 'pri', 'Tarik tunai');
        }

        if ($method !== TransactionMethod::Cash->value) {
            return null;
        }

        $income = $type === TransactionType::Income->value;

        return self::entry($day, $income ? $amount : 0, $income ? 0 : $amount, 'transaction', self::PENDING_ID, 'Transaksi baru', null, 'warn', 'Belum dikategorikan');
    }

    /** Transaksi ini tarik tunai (kategori Tarik tunai)? */
    public static function isWithdrawal(Transaction $transaction): bool
    {
        return $transaction->category_id !== null
            && in_array((int) $transaction->category_id, self::withdrawalCategoryIds(), true);
    }

    /** Transaksi ini menyentuh uang tunai (tarik tunai atau metode Langsung)? */
    public static function touchesCash(Transaction $transaction): bool
    {
        return self::isWithdrawal($transaction) || $transaction->method === TransactionMethod::Cash;
    }

    /** Transaksi ini menambah uang tunai? Menghapusnya bisa membuat saldo minus. */
    public static function isInflow(Transaction $transaction): bool
    {
        return self::isWithdrawal($transaction)
            || ($transaction->method === TransactionMethod::Cash && $transaction->type === TransactionType::Income);
    }

    /** Pesan untuk pengguna dari hasil shortfall(). */
    public static function message(array $shortfall): string
    {
        $date = Carbon::parse($shortfall['date'])->locale('id')->translatedFormat('j M Y');

        return $shortfall['no_cash']
            ? "Belum ada uang tunai pada {$date}. Tarik tunai dulu di halaman Dompet."
            : "Saldo tunai tidak cukup: pada {$date} saldo menjadi " . Rupiah::format($shortfall['balance']) . '.';
    }

    /** Kategori Tarik tunai yang aktif, atau null bila belum dibuat. */
    public static function withdrawalCategory(): ?TransactionCategory
    {
        return TransactionCategory::query()
            ->active()
            ->whereRaw('LOWER(TRIM(name)) = ?', [self::WITHDRAWAL_NAME])
            ->first();
    }

    /** Kategori biaya admin (jenis Pengeluaran) yang aktif, atau null bila belum dibuat. */
    public static function adminFeeCategory(): ?TransactionCategory
    {
        return TransactionCategory::query()
            ->active()
            ->whereRaw('LOWER(TRIM(name)) = ?', [self::ADMIN_FEE_NAME])
            ->where('type', TransactionType::Expense->value)
            ->first();
    }

    /** @return array<int, int> */
    private static function withdrawalCategoryIds(): array
    {
        return TransactionCategory::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [self::WITHDRAWAL_NAME])
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    /** @return Collection<int, array<string, mixed>> */
    private static function entries(User $user, ?int $excludeTransactionId): Collection
    {
        $withdrawalIds = self::withdrawalCategoryIds();

        return Transaction::query()
            ->createdBy($user)
            ->when($excludeTransactionId, fn($query, $id) => $query->whereKeyNot($id))
            ->where(fn($query) => $query
                ->where('method', TransactionMethod::Cash->value)
                ->when($withdrawalIds, fn($q, $ids) => $q->orWhereIn('category_id', $ids)))
            ->with('category:id,name,type')
            ->get(['id', 'transaction_date', 'description', 'type', 'category_id', 'amount', 'method'])
            ->map(function (Transaction $transaction) use ($withdrawalIds) {
                if ($transaction->category_id !== null && in_array((int) $transaction->category_id, $withdrawalIds, true)) {
                    return self::entry(
                        $transaction->transaction_date,
                        $transaction->amount,
                        0,
                        'withdrawal',
                        $transaction->id,
                        $transaction->description,
                        null,
                        'pri',
                        'Tarik tunai',
                    );
                }

                $income = $transaction->type === TransactionType::Income;

                return self::entry(
                    $transaction->transaction_date,
                    $income ? $transaction->amount : 0,
                    $income ? 0 : $transaction->amount,
                    'transaction',
                    $transaction->id,
                    $transaction->description,
                    $transaction->category?->name,
                    $transaction->category?->tone() ?? 'warn',
                    $transaction->category?->name ?? 'Belum dikategorikan',
                );
            });
    }

    private static function entry(Carbon $date, int $in, int $out, string $kind, int $id, string $title, ?string $category, string $tone, string $tag): array
    {
        $label = $date->copy()->locale('id');

        return [
            'date' => $date->toDateString(),
            'short_date' => $label->translatedFormat($label->isCurrentYear() ? 'j M' : 'j M Y'),
            'in' => $in,
            'out' => $out,
            'kind' => $kind,
            'id' => $id,
            'title' => $title,
            'category' => $category,
            'tone' => $tone,
            'tag' => $tag,
        ];
    }

    /** Urut: tanggal, uang masuk sebelum keluar, lalu id. */
    private static function sorted(Collection $entries): Collection
    {
        return $entries
            ->sortBy(fn(array $e) => sprintf('%s|%d|%s|%010d', $e['date'], $e['out'] > 0 ? 1 : 0, $e['kind'], $e['id']))
            ->values();
    }
}
