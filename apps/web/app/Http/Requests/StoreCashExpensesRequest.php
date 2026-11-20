<?php

namespace App\Http\Requests;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use App\Support\Rupiah;
use App\Support\WalletBalance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCashExpensesRequest extends FormRequest
{
    /** Semua pengguna yang sudah login boleh mencatat pengeluaran tunai. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.category_id' => [
                'nullable',
                Rule::exists('transaction_categories', 'id')
                    ->whereNull('deleted_at')
                    ->where('type', TransactionType::Expense->value)
                    ->where('is_active', true)
                    // tarik tunai bukan pengeluaran tunai (dikenali dari nama, tanpa membedakan huruf besar/kecil)
                    ->where(fn ($query) => $query->whereRaw('LOWER(TRIM(name)) <> ?', [WalletBalance::WITHDRAWAL_NAME])),
            ],
            'items.*.amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.required' => 'Tanggal wajib diisi.',
            'transaction_date.date' => 'Tanggal tidak valid.',
            'items.required' => 'Isi minimal satu pengeluaran.',
            'items.min' => 'Isi minimal satu pengeluaran.',
            'items.max' => 'Maksimal 20 pengeluaran sekali simpan.',
            'items.*.description.required' => 'Deskripsi wajib diisi.',
            'items.*.description.max' => 'Deskripsi maksimal 255 karakter.',
            'items.*.category_id.exists' => 'Kategori tidak valid atau sudah nonaktif.',
            'items.*.amount.required' => 'Jumlah wajib diisi.',
            'items.*.amount.integer' => 'Jumlah harus berupa angka bulat.',
            'items.*.amount.min' => 'Jumlah minimal Rp 1.',
            'items.*.amount.max' => 'Jumlah terlalu besar.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Baris yang deskripsi dan jumlahnya sama-sama kosong dibuang; kunci baris dipertahankan
        $items = collect($this->input('items', []))
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item) => [...$item, 'amount' => Rupiah::normalize($item['amount'] ?? null)])
            ->reject(fn (array $item) => blank($item['description'] ?? null) && blank($item['amount'] ?? null))
            ->all();

        $this->merge(['items' => $items]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $date = Carbon::parse($this->input('transaction_date'))->toDateString();
                $extra = [];

                // Tambahkan baris satu per satu, berhenti di baris pertama yang membuat saldo tunai minus
                foreach ($this->input('items') as $key => $item) {
                    $extra[] = WalletBalance::proposedEntry(
                        TransactionMethod::Cash,
                        $date,
                        TransactionType::Expense->value,
                        TransactionMethod::Cash->value,
                        null,
                        (int) $item['amount'],
                    );

                    if ($shortfall = WalletBalance::shortfall($this->user(), $extra)) {
                        $validator->errors()->add("items.{$key}.amount", 'Saldo tunai tidak cukup untuk baris ini.');
                        $validator->errors()->add('items', 'Pengeluaran belum disimpan. '.WalletBalance::message($shortfall));

                        return;
                    }
                }
            },
        ];
    }
}