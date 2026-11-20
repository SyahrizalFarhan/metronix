<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Http\Requests\StoreTransactionCategoryRequest;
use App\Http\Requests\UpdateTransactionCategoryRequest;
use App\Models\TransactionCategory;
use App\Support\DataTable;
use App\Support\WalletBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionCategoryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $query = TransactionCategory::query()
            ->filter($filters = $this->filters($request))
            ->withCount('transactions');

        $categories = DataTable::paginate(
            $query,
            $request,
            ['name', 'type', 'sort_order', 'transactions_count', 'is_active'], // daftar putih kolom urut
            fn ($q) => $q->ordered(), // urutan bawaan: per jenis, lalu nomor urut
        );

        // Halaman di luar jangkauan (mis. setelah menghapus baris terakhir): pindah ke halaman terakhir
        if ($categories->isEmpty() && $categories->currentPage() > 1) {
            return redirect()->route('transactions.categories.index', [...$request->query(), 'page' => $categories->lastPage()]);
        }

        return view('transactions.categories.index', [
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function store(StoreTransactionCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        TransactionCategory::create([
            'name' => $data['name'],
            'type' => $data['type'],
            'sort_order' => $data['sort_order'] ?? $this->nextOrder($data['type']),
            'is_active' => true,
        ]);

        return back()->with('status', 'category-created');
    }

    public function update(UpdateTransactionCategoryRequest $request, TransactionCategory $transactionCategory): RedirectResponse
    {
        // Kategori sistem tidak boleh diganti namanya: fitur Dompet mengenalinya dari nama.
        // Mengubah nama kategori lain menjadi nama sistem ditolak oleh validasi nama unik (berdasarkan slug).
        if (
            WalletBalance::isSystemCategory($transactionCategory)
            && Str::lower(trim($request->validated('name'))) !== Str::lower(trim($transactionCategory->name))
        ) {
            return back()->withErrors(
                ['category' => 'Nama kategori ini dipakai oleh fitur Dompet dan tidak boleh diganti.'],
                'update',
            );
        }

        $transactionCategory->update([
            'name' => $request->validated('name'),
            'sort_order' => $request->validated('sort_order') ?? $transactionCategory->sort_order,
            'is_active' => $request->boolean('is_active'), // kotak centang tidak dicentang = tidak terkirim
        ]);

        return back()->with('status', 'category-updated');
    }

    /**
     * Soft delete. Transaksi lama tetap menampilkan nama kategori ini (relasi withTrashed).
     * Indeks unik slug tetap menghitung baris yang di-soft-delete, jadi slug dilepas dulu
     * agar nama yang sama bisa dibuat lagi. Batas 38 karakter menjaga slug tetap muat di kolom (50).
     * Nomor urut tidak perlu dilepas: validasi dan nextOrder mengabaikan baris yang sudah dihapus.
     */
    public function destroy(TransactionCategory $transactionCategory): RedirectResponse
    {
        // Kategori ini dipakai fitur Dompet; menghapusnya merusak saldo tunai
        if (WalletBalance::isSystemCategory($transactionCategory)) {
            return back()->withErrors(
                ['category' => 'Kategori ini dipakai oleh fitur Dompet dan tidak bisa dihapus. Nonaktifkan saja bila tidak diperlukan.'],
                'update',
            );
        }

        $transactionCategory
            ->forceFill(['slug' => Str::limit($transactionCategory->slug, 38, '').'-x'.$transactionCategory->getKey()])
            ->save();

        $transactionCategory->delete();

        return back()->with('status', 'category-deleted');
    }

    /**
     * enum() menghasilkan null untuk nilai kosong atau tidak dikenal, jadi query string yang
     * salah diabaikan (tanpa redirect error).
     */
    private function filters(Request $request): array
    {
        return [
            'q' => $request->string('q')->trim()->limit(50, '')->toString(),
            'type' => $request->enum('type', TransactionType::class),
        ];
    }

    /** Nomor urut berikutnya pada satu jenis: yang terbesar + 1 (mulai dari 1). */
    private function nextOrder(string $type): int
    {
        return (int) TransactionCategory::query()->where('type', $type)->max('sort_order') + 1;
    }
}