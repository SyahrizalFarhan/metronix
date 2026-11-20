<?php

namespace App\Http\Controllers;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Http\Requests\StoreCoinDepositRequest;
use App\Http\Requests\StoreCoinSpendRequest;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\WalletTransfer;
use App\Support\LedgerTable;
use App\Support\StatCard;
use App\Support\WalletBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CoinController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $coins = WalletBalance::ledger($user, wallet: TransactionMethod::Coins);
        [$entries, $filters] = LedgerTable::make($coins, $request);

        // Halaman di luar jangkauan: pindah ke halaman terakhir
        if ($entries->isEmpty() && $entries->currentPage() > 1) {
            return redirect()->route('wallet.coins.index', [...$request->query(), 'page' => $entries->lastPage()]);
        }

        $balance = (int) ($coins->last()['balance'] ?? 0);

        return view('transactions.coins.index', [
            'entries' => $entries,
            'filters' => $filters,
            'balance' => $balance,
            'cashBalance' => WalletBalance::balance($user),
            'cards' => $this->cards($coins, $balance),
            'categories' => TransactionCategory::query()
                ->active()
                ->where('type', TransactionType::Expense->value)
                ->whereRaw('LOWER(TRIM(name)) <> ?', [WalletBalance::WITHDRAWAL_NAME]) // tarik tunai bukan pemakaian recehan
                ->ordered()
                ->get(['id', 'name']),
        ]);
    }

    /** Setor: memindahkan uang dari tunai ke recehan. Bukan pemasukan dan bukan pengeluaran. */
    public function deposit(StoreCoinDepositRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $transfer = WalletTransfer::create([
            'transfer_date' => $data['deposit_date'],
            'from_method' => TransactionMethod::Cash,
            'to_method' => TransactionMethod::Coins,
            'amount' => $data['deposit_amount'],
            'note' => $data['deposit_note'] ?? null,
        ]);

        return redirect()->route('wallet.coins.index')
            ->with('status', 'deposit-created')
            ->with('code', $transfer->code);
    }

    /** Pakai recehan: transaksi pengeluaran biasa bermetode Recehan. */
    public function spend(StoreCoinSpendRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $transaction = Transaction::create([
            'transaction_date' => $data['spend_date'],
            'description' => $data['spend_description'],
            'type' => TransactionType::Expense,
            'category_id' => $data['spend_category_id'] ?? null,
            'method' => TransactionMethod::Coins,
            'amount' => $data['spend_amount'],
        ]);

        return redirect()->route('wallet.coins.index')
            ->with('status', 'spend-created')
            ->with('code', $transaction->code);
    }

    /**
     * Kartu ringkasan recehan. Saldo dibanding awal bulan; pemasukan (total setoran) dan
     * pengeluaran (total pemakaian) dibanding bulan lalu.
     *
     * @param  Collection<int, array<string, mixed>>  $coins  buku recehan dari WalletBalance::ledger()
     * @return array<int, StatCard>
     */
    private function cards(Collection $coins, int $balance): array
    {
        $months = StatCard::months();
        $thisMonth = WalletBalance::between($coins, $months['this']);
        $lastMonth = WalletBalance::between($coins, $months['last']);
        $opening = WalletBalance::balanceBefore($coins, $months['this'][0]);

        return [
            // Bar saldo: bagian saldo yang sudah ada sejak awal bulan
            StatCard::make('dollar-sign', 'primary', 'Saldo recehan', 'saldo saat ini', $balance)
                ->compare($opening, upIsGood: true, fill: $opening > 0 ? min(100, (int) round($opening / max($balance, 1) * 100)) : null),

            StatCard::make('arrow-up', 'success', 'Pemasukan recehan', 'dari setoran, bulan ini', (int) $thisMonth->where('kind', 'transfer')->sum('in'))
                ->compare((int) $lastMonth->where('kind', 'transfer')->sum('in'), upIsGood: true),

            StatCard::make('arrow-down', 'danger', 'Pengeluaran recehan', 'dari pemakaian, bulan ini', (int) $thisMonth->where('kind', 'transaction')->sum('out'))
                ->compare((int) $lastMonth->where('kind', 'transaction')->sum('out'), upIsGood: false),
        ];
    }
}