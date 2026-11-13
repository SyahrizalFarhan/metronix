<?php

namespace App\Http\Controllers;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Support\DataTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Support\WalletBalance;

class TransactionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $query = Transaction::query()
            ->createdBy($user)
            ->with('category:id,name,type')
            ->filter($filters = $this->filters($request));

        $transactions = DataTable::paginate(
            $query,
            $request,
            ['transaction_date', 'description', 'method', 'amount'], // daftar putih kolom urut
            fn($q) => $q->latest('transaction_date')->latest('id'), // urutan bawaan
        );

        // Halaman di luar jangkauan (mis. setelah menghapus baris terakhir): pindah ke halaman terakhir
        if ($transactions->isEmpty() && $transactions->currentPage() > 1) {
            return redirect()->route('transactions.index', [...$request->query(), 'page' => $transactions->lastPage()]);
        }

        return view('transactions.index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'categories' => TransactionCategory::query()->active()->ordered()->get(['id', 'name', 'slug', 'type']),
            'summary' => $this->monthlySummary($user),
            'uncategorizedCount' => Transaction::createdBy($user)->whereNull('category_id')->count(),
        ]);
    }

    public function create(): View
    {
        return view('transactions.create', ['categories' => $this->formCategories()]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $transaction = Transaction::create($request->validated());

        return redirect()->route('transactions.index')
            ->with('status', 'transaction-created')
            ->with('code', $transaction->code);
    }

    public function edit(Transaction $transaction): View
    {

        return view('transactions.edit', [
            'transaction' => $transaction,
            'categories' => $this->formCategories(),
        ]);
    }

    /** Aturan validasi sama dengan store, jadi memakai request yang sama. */
    public function update(StoreTransactionRequest $request, Transaction $transaction): RedirectResponse
    {

        $transaction->update($request->validated());

        return redirect()->route('transactions.index')
            ->with('status', 'transaction-updated')
            ->with('code', $transaction->code);
    }

    /** Soft delete: baris tetap ada di database, lengkap dengan deleted_at dan deleted_by. */
    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        // Menghapus uang masuk tunai (tarik tunai atau pemasukan Langsung) bisa membuat saldo minus
        if (WalletBalance::isInflow($transaction)) {
            $shortfall = WalletBalance::shortfall(
                $transaction->creator ?? $request->user(),
                excludeTransactionId: $transaction->getKey(),
            );

            if ($shortfall) {
                return back()->withErrors([
                    'transaction' => 'Transaksi tidak bisa dihapus karena uangnya sudah terpakai. ' . WalletBalance::message($shortfall),
                ]);
            }
        }

        $transaction->delete();

        return back()
            ->with('status', 'transaction-deleted')
            ->with('code', $transaction->code);
    }

    /** Ekspor CSV mengikuti filter yang sedang aktif. */
    public function export(Request $request): StreamedResponse
    {
        $query = Transaction::query()
            ->createdBy($request->user())
            ->with('category:id,name')
            ->filter($this->filters($request))
            ->latest('transaction_date')
            ->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            // Pemisah ";" agar kolom terpisah di Excel dengan pengaturan regional Indonesia
            fputcsv($out, ['Kode', 'Tanggal', 'Deskripsi', 'Jenis', 'Kategori', 'Metode', 'Jumlah'], ';', '"', '');

            foreach ($query->lazy(500) as $trx) {
                fputcsv($out, [
                    $trx->code,
                    $trx->transaction_date->format('Y-m-d'),
                    $this->csvSafe($trx->description),
                    $trx->type->label(),
                    $this->csvSafe($trx->category?->name ?? 'Belum dikategorikan'),
                    $trx->method->label(),
                    $trx->amount,
                ], ';', '"', '');
            }

            fclose($out);
        }, 'transaksi-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Kategori aktif untuk form catat dan ubah. */
    private function formCategories()
    {
        return TransactionCategory::query()->active()->ordered()->get(['id', 'name', 'type']);
    }

    /**
     * enum() menghasilkan null untuk nilai kosong atau tidak dikenal, jadi query string yang
     * salah diabaikan (tanpa redirect error).
     */
    private function filters(Request $request): array
    {
        $slug = $request->string('category')->toString();

        return [
            'q' => $request->string('q')->trim()->limit(100, '')->toString(),
            'type' => $request->enum('type', TransactionType::class),
            'method' => $request->enum('method', TransactionMethod::class),
            'category' => $slug === '' ? null : TransactionCategory::query()->active()->where('slug', $slug)->first(),
        ];
    }

    /** Total pemasukan dan pengeluaran bulan berjalan (tidak terpengaruh filter). */
    private function monthlySummary(User $user): array
    {
        $totals = Transaction::query()
            ->createdBy($user)
            ->whereDoesntHave('category', fn($query) => $query->whereRaw('LOWER(TRIM(name)) = ?', [WalletBalance::WITHDRAWAL_NAME]))
            ->whereBetween('transaction_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw('type, SUM(amount) AS total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $income = (int) ($totals[TransactionType::Income->value] ?? 0);
        $expense = (int) ($totals[TransactionType::Expense->value] ?? 0);

        return ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense];
    }

    /** Cegah injeksi rumus di Excel: teks yang diawali = + - @ diberi tanda kutip di depannya. */
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
