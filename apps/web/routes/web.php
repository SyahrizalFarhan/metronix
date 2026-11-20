<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionCategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CashExpenseController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\CoinController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
});

Route::middleware('auth')
    ->controller(ProfileController::class)
    ->prefix('profile')->name('profile.')
    ->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
    });


/*
|--------------------------------------------------------------------------
| Setting
|--------------------------------------------------------------------------
*/
Route::middleware('auth')
    ->prefix('settings')->name('settings.')
    ->group(function () {
        Route::get('appearance', [SettingsController::class, 'appearance'])->name('appearance');
    });


/*
|--------------------------------------------------------------------------
| Role
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:superadmin'])->group(function () {
    // Route::get('/users', [UserController::class, 'index'])
    //     ->name('users.index');
});


/*
|--------------------------------------------------------------------------
| Transaksi
|--------------------------------------------------------------------------
| Urutan: route statis dulu, route utama, wildcard paling akhir.
*/
Route::middleware(['auth', 'verified'])
    ->prefix('transactions')->name('transactions.')
    ->group(function () {
        // Kategori adalah data bersama. Bila nanti ada banyak pengguna, tambahkan ->middleware('role:superadmin')
        Route::resource('categories', TransactionCategoryController::class)
            ->parameters(['categories' => 'transaction_category'])
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('create', [TransactionController::class, 'create'])->name('create');
        Route::post('/', [TransactionController::class, 'store'])->name('store');
        Route::get('export', [TransactionController::class, 'export'])->name('export');

        Route::get('{transaction}/edit', [TransactionController::class, 'edit'])->name('edit');
        Route::put('{transaction}', [TransactionController::class, 'update'])->name('update');
        Route::delete('{transaction}', [TransactionController::class, 'destroy'])->name('destroy');

        // Wildcard (aktifkan nanti, letakkan paling bawah):
        // Route::get('{transaction}', [TransactionController::class, 'show'])->name('show');
    });


/*
|--------------------------------------------------------------------------
| Dompet (uang tunai)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])
    ->prefix('wallet')->name('wallet.')
    ->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::post('withdrawals', [WalletController::class, 'withdraw'])->name('withdrawals.store');

        Route::get('cash-expenses/create', [CashExpenseController::class, 'create'])->name('cash-expenses.create');
        Route::post('cash-expenses', [CashExpenseController::class, 'store'])->name('cash-expenses.store');

        /*
| Coin (uang tunai)
*/
        Route::delete('transfers/{wallet_transfer}', [WalletController::class, 'destroyTransfer'])->name('transfers.destroy');

        Route::get('coins', [CoinController::class, 'index'])->name('coins.index');
        Route::post('coins/deposits', [CoinController::class, 'deposit'])->name('coins.deposits.store');
        Route::post('coins/spendings', [CoinController::class, 'spend'])->name('coins.spendings.store');
    });



require __DIR__ . '/auth.php';
