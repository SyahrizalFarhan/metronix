<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionCategoryRequest;
use App\Http\Requests\UpdateTransactionCategoryRequest;
use App\Models\TransactionCategory;
use App\Support\PageLength;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionCategoryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $pageLength = PageLength::resolve($request);

        $categories = TransactionCategory::query()
            ->ordered()
            ->withCount('transactions')
            ->paginate($pageLength)
            ->withQueryString();

        if ($categories->isEmpty() && $categories->currentPage() > 1) {
            return redirect()->route('transactions.categories.index', [...$request->query(), 'page' => $categories->lastPage()]);
        }

        return view('transactions.categories.index', [
            'categories' => $categories,
            'pageLength' => $pageLength,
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
     */
    public function destroy(TransactionCategory $transactionCategory): RedirectResponse
    {
        $transactionCategory
            ->forceFill(['slug' => Str::limit($transactionCategory->slug, 38, '') . '-x' . $transactionCategory->getKey()])
            ->save();

        $transactionCategory->delete();

        return back()->with('status', 'category-deleted');
    }

    /** Nomor urut berikutnya pada satu jenis: yang terbesar + 1 (mulai dari 1). */
    private function nextOrder(string $type): int
    {
        return (int) TransactionCategory::query()->where('type', $type)->max('sort_order') + 1;
    }
}
