<?php

namespace App\Http\Requests;


use App\Enums\TransactionType;
use App\Models\TransactionCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreTransactionCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', $this->uniqueName()],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'sort_order' => ['nullable', 'integer', 'between:0,65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 50 karakter.',
            'type.required' => 'Jenis wajib dipilih.',
            'type.enum' => 'Jenis tidak valid.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.between' => 'Urutan harus antara 0 dan 65535.',
        ];
    }

    /** Nama harus unik berdasarkan slug-nya ("Bensin" dan "bensin" dianggap sama). */
    protected function uniqueName(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $slug = Str::slug($value);

            if ($slug === '') {
                $fail('Nama kategori harus memuat huruf atau angka.');

                return;
            }

            $exists = TransactionCategory::query()
                ->where('slug', $slug)
                ->when($this->route('transaction_category'), fn ($query, $category) => $query->whereKeyNot($category->getKey()))
                ->exists();

            if ($exists) {
                $fail('Nama kategori sudah dipakai.');
            }
        };
    }
}
