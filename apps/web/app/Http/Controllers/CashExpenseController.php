<?php

namespace App\Http\Controllers;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Http\Requests\StoreCashExpensesRequest;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Support\WalletBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashExpenseController extends Controller
{
    public function create(Request $request): View
    {
        $ledger = WalletBalance::ledger($request->user());

        return view('transactions.wallet.cash-expenses', [
            'categories' => TransactionCategory::query()
                ->active()
                ->where('type', TransactionType::Expense->value)
                ->whereRaw('LOWER(TRIM(name)) <> ?', [WalletBalance::WITHDRAWAL_NAME]) // tarik tunai bukan pengeluaran tunai
                ->ordered()
                ->get(['id', 'name']),
            'balance' => (int) ($ledger->last()['balance'] ?? 0),
            'hasCash' => $ledger->contains(fn (array $e) => $e['in'] > 0),
        ]);
    }

    /** Beberapa pengeluaran tunai sekaligus: jadi transaksi biasa (jenis Pengeluaran, metode Langsung). */
    public function store(StoreCashExpensesRequest $request): RedirectResponse
    {
        $date = $request->validated('transaction_date');
        $items = $request->validated('items');

        DB::transaction(function () use ($date, $items) {
            foreach ($items as $item) {
                Transaction::create([
                    'transaction_date' => $date,
                    'description' => $item['description'],
                    'type' => TransactionType::Expense,
                    'category_id' => $item['category_id'] ?? null,
                    'method' => TransactionMethod::Cash,
                    'amount' => $item['amount'],
                ]);
            }
        });

        return redirect()->route('wallet.index')
            ->with('status', 'cash-expenses-created')
            ->with('count', count($items));
    }
}