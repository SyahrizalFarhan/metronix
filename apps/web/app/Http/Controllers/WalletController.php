<?php

namespace App\Http\Controllers;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Models\Transaction;
use App\Support\DataTable;
use App\Support\WalletBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $ledger = WalletBalance::ledger($request->user());
        $balance = (int) ($ledger->last()['balance'] ?? 0);

        $filters = [
            'q' => $request->string('q')->trim()->limit(100, '')->toString(),
            'flow' => in_array($request->query('flow'), ['in', 'out'], true) ? $request->query('flow') : '',
        ];

        // Terbaru di atas. Saldo tiap baris sudah dihitung menurut urutan tanggal, jadi tetap benar saat difilter.
        $rows = $ledger->reverse()->values()
            ->when($filters['q'] !== '', function ($rows) use ($filters) {
                $needle = Str::lower($filters['q']);

                return $rows->filter(fn (array $e) => Str::contains(Str::lower($e['title'].' '.$e['category']), $needle));
            })
            ->when($filters['flow'] === 'in', fn ($rows) => $rows->where('in', '>', 0))
            ->when($filters['flow'] === 'out', fn ($rows) => $rows->where('out', '>', 0))
            ->values();

        $perPage = DataTable::pageLength($request);
        $page = Paginator::resolveCurrentPage();

        $entries = (new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        ))->withQueryString();

        // Halaman di luar jangkauan: pindah ke halaman terakhir
        if ($entries->isEmpty() && $page > 1) {
            return redirect()->route('wallet.index', [...$request->query(), 'page' => $entries->lastPage()]);
        }

        // Ringkasan bulan berjalan, dihitung dari buku kas yang sama supaya selalu sinkron
        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();
        $inMonth = $ledger->filter(fn (array $e) => $e['date'] >= $start && $e['date'] <= $end);
        $withdrawals = $inMonth->where('kind', 'withdrawal');
        $expenses = $inMonth->where('kind', 'transaction')->where('out', '>', 0);

        return view('wallet.index', [
            'entries' => $entries,
            'filters' => $filters,
            'balance' => $balance,
            'hasCash' => $ledger->contains(fn (array $e) => $e['in'] > 0),
            'lastDate' => $ledger->last()['date'] ?? null,
            'withdrawn' => ['total' => (int) $withdrawals->sum('in'), 'count' => $withdrawals->count()],
            'spent' => ['total' => (int) $expenses->sum('out'), 'count' => $expenses->count()],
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
}