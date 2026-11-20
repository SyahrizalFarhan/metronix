<?php // app/Support/WalletBalance.php

namespace App\Support;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WalletTransfer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Buku kas dompet fisik per pengguna: tunai (Cash) dan recehan (Coins). Rekening (Online) tidak dilacak.
 *
 * Tunai   : transaksi berkategori "Tarik tunai" (uang masuk, apa pun jenis dan metodenya),
 *           transaksi metode Langsung, dan pemindahan uang dari/ke tunai.
 * Recehan : transaksi metode Recehan, dan pemindahan uang dari/ke recehan.
 * Aturan  : saldo tidak boleh minus di titik mana pun (lihat shortfall()).
 */
final class WalletBalance
{
    /** Nama kategori sistem (huruf kecil). Pencocokan tidak membedakan huruf besar/kecil. */
    public const WITHDRAWAL_NAME = 'tarik tunai';
    public const ADMIN_FEE_NAME = 'biaya admin';

    private const PENDING_ID = 999999999; // urutan terakhir untuk baris yang belum disimpan

    /**
     * Dompet yang saldonya dilacak.
     *
     * @return array<int, TransactionMethod>
     */
    public static function wallets(): array
    {
        return [TransactionMethod::Cash, TransactionMethod::Coins];
    }

    /** Nama dompet untuk tampilan (label metode "Langsung" kurang jelas untuk dompet). */
    public static function name(TransactionMethod $wallet): string
    {
        return match ($wallet) {
            TransactionMethod::Online => 'Rekening',
            TransactionMethod::Cash => 'Tunai',
            TransactionMethod::Coins => 'Recehan',
        };
    }

    /**
     * Buku kas satu dompet, urut tanggal naik; tiap baris memuat 'balance' (saldo setelah baris itu).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function ledger(
        User $user,
        ?int $excludeTransactionId = null,
        TransactionMethod $wallet = TransactionMethod::Cash,
        ?int $excludeTransferId = null,
    ): Collection {
        $balance = 0;

        return self::sorted(self::entries($user, $wallet, $excludeTransactionId, $excludeTransferId))
            ->map(function (array $entry) use (&$balance) {
                $balance += $entry['in'] - $entry['out'];

                return $entry + ['balance' => $balance];
            });
    }

    public static function balance(User $user, TransactionMethod $wallet = TransactionMethod::Cash): int
    {
        return (int) (self::ledger($user, wallet: $wallet)->last()['balance'] ?? 0);
    }

    /**
     * Baris buku kas pada rentang tanggal (Y-m-d, batas ikut dihitung).
     *
     * @param  Collection<int, array<string, mixed>>  $ledger  hasil ledger()
     * @param  array{0: string, 1: string}  $range
     * @return Collection<int, array<string, mixed>>
     */
    public static function between(Collection $ledger, array $range): Collection
    {
        return $ledger->filter(fn(array $e) => $e['date'] >= $range[0] && $e['date'] <= $range[1])->values();
    }

    /** Saldo tepat sebelum tanggal itu: saldo baris terakhir yang bertanggal lebih awal. */
    public static function balanceBefore(Collection $ledger, string $date): int
    {
        return (int) ($ledger->filter(fn(array $e) => $e['date'] < $date)->last()['balance'] ?? 0);
    }

    /**
     * Titik pertama saat saldo satu dompet menjadi minus bila $extra ditambahkan dan baris yang dikecualikan dibuang.
     * null = aman. 'no_cash' = belum ada uang masuk sama sekali sebelum titik itu.
     *
     * @param  array<int, array<string, mixed>>  $extra  baris hipotetis untuk dompet ini (proposedEntry / proposedTransfer)
     * @return array{wallet: string, date: string, balance: int, no_cash: bool}|null
     */
    public static function shortfall(
        User $user,
        array $extra = [],
        ?int $excludeTransactionId = null,
        TransactionMethod $wallet = TransactionMethod::Cash,
        ?int $excludeTransferId = null,
    ): ?array {
        $balance = 0;
        $anyIn = false;

        $entries = self::entries($user, $wallet, $excludeTransactionId, $excludeTransferId)->concat($extra);

        foreach (self::sorted($entries) as $entry) {
            $balance += $entry['in'] - $entry['out'];

            if ($balance < 0) {
                return ['wallet' => $wallet->value, 'date' => $entry['date'], 'balance' => $balance, 'no_cash' => ! $anyIn];
            }

            $anyIn = $anyIn || $entry['in'] > 0;
        }

        return null;
    }

    /**
     * Seperti shortfall(), tetapi memeriksa semua dompet. Mengembalikan kekurangan pertama yang ditemukan.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $extraByWallet  baris hipotetis, kuncinya nilai dompet ('cash', 'coins')
     */
    public static function shortfallAll(
        User $user,
        array $extraByWallet = [],
        ?int $excludeTransactionId = null,
        ?int $excludeTransferId = null,
    ): ?array {
        foreach (self::wallets() as $wallet) {
            $found = self::shortfall($user, $extraByWallet[$wallet->value] ?? [], $excludeTransactionId, $wallet, $excludeTransferId);

            if ($found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Baris hipotetis: dampak transaksi yang akan disimpan terhadap satu dompet.
     * null = transaksi ini tidak menyentuh dompet itu.
     */
    public static function proposedEntry(TransactionMethod $wallet, string $date, string $type, string $method, ?int $categoryId, int $amount): ?array
    {
        $day = Carbon::parse($date);

        // Tarik tunai: uang masuk ke tunai, apa pun jenis dan metodenya
        if ($wallet === TransactionMethod::Cash && $categoryId !== null && in_array($categoryId, self::withdrawalCategoryIds(), true)) {
            return self::entry($day, $amount, 0, 'withdrawal', self::PENDING_ID, 'Tarik tunai', null, 'pri', 'Tarik tunai');
        }

        if ($method !== $wallet->value) {
            return null;
        }

        $income = $type === TransactionType::Income->value;

        return self::entry($day, $income ? $amount : 0, $income ? 0 : $amount, 'transaction', self::PENDING_ID, 'Transaksi baru', null, 'warn', 'Belum dikategorikan');
    }

    /** Baris hipotetis: pemindahan uang $from ke $to. null bila $wallet tidak terlibat. */
    public static function proposedTransfer(TransactionMethod $wallet, TransactionMethod $from, TransactionMethod $to, string $date, int $amount): ?array
    {
        if ($wallet !== $from && $wallet !== $to) {
            return null;
        }

        $incoming = $wallet === $to;

        return self::entry(Carbon::parse($date), $incoming ? $amount : 0, $incoming ? 0 : $amount, 'transfer', self::PENDING_ID, 'Pemindahan baru', null, 'pri', 'Pemindahan');
    }

    /** Transaksi ini tarik tunai (kategori Tarik tunai)? */
    public static function isWithdrawal(Transaction $transaction): bool
    {
        return $transaction->category_id !== null
            && in_array((int) $transaction->category_id, self::withdrawalCategoryIds(), true);
    }

    /** Transaksi ini menyentuh dompet itu? */
    public static function touches(Transaction $transaction, TransactionMethod $wallet): bool
    {
        return match ($wallet) {
            TransactionMethod::Cash => self::isWithdrawal($transaction) || $transaction->method === TransactionMethod::Cash,
            TransactionMethod::Coins => $transaction->method === TransactionMethod::Coins,
            default => false,
        };
    }

    /** Transaksi ini menyentuh salah satu dompet? */
    public static function touchesAny(Transaction $transaction): bool
    {
        foreach (self::wallets() as $wallet) {
            if (self::touches($transaction, $wallet)) {
                return true;
            }
        }

        return false;
    }

    /** Transaksi ini menambah uang ke salah satu dompet? Menghapusnya bisa membuat saldo minus. */
    public static function isInflow(Transaction $transaction): bool
    {
        return self::isWithdrawal($transaction)
            || ($transaction->type === TransactionType::Income
                && in_array($transaction->method, [TransactionMethod::Cash, TransactionMethod::Coins], true));
    }

    /** Pesan untuk pengguna dari hasil shortfall(). */
    public static function message(array $shortfall): string
    {
        $coins = ($shortfall['wallet'] ?? null) === TransactionMethod::Coins->value;
        $date = Carbon::parse($shortfall['date'])->locale('id')->translatedFormat('j M Y');

        if ($shortfall['no_cash']) {
            return $coins
                ? "Belum ada recehan pada {$date}. Setor recehan dulu di halaman Tabungan recehan."
                : "Belum ada uang tunai pada {$date}. Tarik tunai dulu di halaman Dompet.";
        }

        return ($coins ? 'Saldo recehan' : 'Saldo tunai') . " tidak cukup: pada {$date} saldo menjadi " . Rupiah::format($shortfall['balance']) . '.';
    }

    /** Nama ini nama kategori sistem (Tarik tunai atau Biaya admin)? Tanpa membedakan huruf besar/kecil. */
    public static function isSystemName(string $name): bool
    {
        return in_array(Str::lower(trim($name)), [self::WITHDRAWAL_NAME, self::ADMIN_FEE_NAME], true);
    }

    /** Kategori ini dipakai fitur Dompet? Tidak boleh dihapus atau diganti namanya. */
    public static function isSystemCategory(TransactionCategory $category): bool
    {
        return self::isSystemName($category->name);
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
    private static function entries(User $user, TransactionMethod $wallet, ?int $excludeTransactionId, ?int $excludeTransferId): Collection
    {
        // Kategori Tarik tunai hanya berlaku untuk dompet tunai
        $withdrawalIds = $wallet === TransactionMethod::Cash ? self::withdrawalCategoryIds() : [];

        $transfers = WalletTransfer::query()
            ->createdBy($user)
            ->when($excludeTransferId, fn($query, $id) => $query->whereKeyNot($id))
            ->where(fn($query) => $query
                ->where('to_method', $wallet->value)
                ->orWhere('from_method', $wallet->value))
            ->get()
            ->map(function (WalletTransfer $transfer) use ($wallet) {
                $incoming = $transfer->to_method === $wallet;
                $title = ($incoming ? 'Setor dari ' : 'Setor ke ')
                    . self::name($incoming ? $transfer->from_method : $transfer->to_method)
                    . (filled($transfer->note) ? ' · ' . $transfer->note : '');

                return self::entry(
                    $transfer->transfer_date,
                    $incoming ? $transfer->amount : 0,
                    $incoming ? 0 : $transfer->amount,
                    'transfer',
                    $transfer->id,
                    $title,
                    null,
                    'pri',
                    'Pemindahan',
                );
            });

        $transactions = Transaction::query()
            ->createdBy($user)
            ->when($excludeTransactionId, fn($query, $id) => $query->whereKeyNot($id))
            ->where(fn($query) => $query
                ->where('method', $wallet->value)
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

        return $transfers->concat($transactions);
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
