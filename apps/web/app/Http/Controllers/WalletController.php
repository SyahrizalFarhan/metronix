<?php

namespace App\Http\Controllers;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Models\Transaction;
use App\Models\WalletTransfer;
use App\Support\LedgerTable;
use App\Support\StatCard;
use App\Support\WalletBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $ledger = WalletBalance::ledger($request->user());
        [$entries, $filters] = LedgerTable::make($ledger, $request);

        // Halaman di luar jangkauan: pindah ke halaman terakhir
        if ($entries->isEmpty() && $entries->currentPage() > 1) {
            return redirect()->route('wallet.index', [...$request->query(), 'page' => $entries->lastPage()]);
        }

        $balance = (int) ($ledger->last()['balance'] ?? 0);

        return view('transactions.wallet.index', [
            'entries' => $entries,
            'filters' => $filters,
            'balance' => $balance,
            'hasCash' => $ledger->contains(fn (array $e) => $e['in'] > 0),
            'cards' => $this->cards($ledger, $balance),
        ]);
    }

    /**
     * Tarik tunai = transaksi berkategori "Tarik tunai" (metode Online, dari rekening).
     * Hasilnya sama dengan mencatatnya lewat form Catat transaksi. Biaya admin (bila diisi)
     * menjadi transaksi pengeluaran terpisah.
     */
    public function withdraw(StoreWithdrawalRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $fee = (int) ($data['admin_fee'] ?? 0);

        $category = WalletBalance::withdrawalCategory();
        $feeCategory = WalletBalance::adminFeeCategory();

        [$withdrawal, $feeTransaction] = DB::transaction(function () use ($data, $fee, $category, $feeCategory) {
            $withdrawal = Transaction::create([
                'transaction_date' => $data['transfer_date'],
                'description' => trim('Tarik tunai '.($data['note'] ?? '')),
                'type' => $category->type,
                'category_id' => $category->getKey(),
                'method' => TransactionMethod::Online, // dari rekening
                'amount' => $data['amount'],
            ]);

            $feeTransaction = $fee > 0
                ? Transaction::create([
                    'transaction_date' => $data['transfer_date'],
                    'description' => 'Biaya admin tarik tunai '.$withdrawal->code,
                    'type' => TransactionType::Expense,
                    'category_id' => $feeCategory->getKey(),
                    'method' => TransactionMethod::Online, // dipotong dari rekening, bukan dari uang tunai
                    'amount' => $fee,
                ])
                : null;

            return [$withdrawal, $feeTransaction];
        });

        return redirect()->route('wallet.index')
            ->with('status', 'withdrawal-created')
            ->with('code', $withdrawal->code)
            ->with('fee_code', $feeTransaction?->code);
    }

    /** Hapus setoran (pemindahan uang). Ditolak bila uangnya sudah terpakai, yaitu saldo salah satu dompet akan minus. */
    public function destroyTransfer(Request $request, WalletTransfer $walletTransfer): RedirectResponse
    {
        $shortfall = WalletBalance::shortfallAll(
            $walletTransfer->creator ?? $request->user(),
            excludeTransferId: $walletTransfer->getKey(),
        );

        if ($shortfall) {
            return back()->withErrors([
                'transfer' => 'Setoran tidak bisa dihapus karena uangnya sudah terpakai. '.WalletBalance::message($shortfall),
            ]);
        }

        $walletTransfer->delete();

        return back()->with('status', 'transfer-deleted');
    }

    /**
     * Kartu ringkasan tunai. Saldo dibanding awal bulan; penarikan dan pemakaian dibanding bulan lalu.
     * Setoran ke recehan bukan pengeluaran, jadi tidak masuk "Dipakai".
     *
     * @param  Collection<int, array<string, mixed>>  $ledger
     * @return array<int, StatCard>
     */
    private function cards(Collection $ledger, int $balance): array
    {
        $months = StatCard::months();
        $thisMonth = WalletBalance::between($ledger, $months['this']);
        $lastMonth = WalletBalance::between($ledger, $months['last']);
        $opening = WalletBalance::balanceBefore($ledger, $months['this'][0]);

        $withdrawn = $thisMonth->where('kind', 'withdrawal');
        $spent = $thisMonth->where('kind', 'transaction')->where('out', '>', 0);

        return [
            // Bar saldo: bagian saldo yang sudah ada sejak awal bulan
            StatCard::make('dollar-sign', 'primary', 'Saldo tunai', 'saldo saat ini', $balance)
                ->compare($opening, upIsGood: true, fill: $opening > 0 ? min(100, (int) round($opening / max($balance, 1) * 100)) : null),

            // Penarikan lebih banyak atau sedikit tidak bisa dinilai baik atau buruk: netral
            StatCard::make('arrow-up', 'success', 'Ditarik bulan ini', $withdrawn->count().' kali penarikan', (int) $withdrawn->sum('in'))
                ->compare((int) $lastMonth->where('kind', 'withdrawal')->sum('in'), upIsGood: null),

            StatCard::make('arrow-down', 'danger', 'Dipakai bulan ini', $spent->count().' pengeluaran tunai', (int) $spent->sum('out'))
                ->compare((int) $lastMonth->where('kind', 'transaction')->sum('out'), upIsGood: false),
        ];
    }
}