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

class StoreCoinSpendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'spend_date' => ['required', 'date'],
            'spend_description' => ['required', 'string', 'max:255'],
            'spend_category_id' => [
                'nullable',
                Rule::exists('transaction_categories', 'id')
                    ->whereNull('deleted_at')
                    ->where('type', TransactionType::Expense->value)
                    ->where('is_active', true)
                    ->where(fn ($query) => $query->whereRaw('LOWER(TRIM(name)) <> ?', [WalletBalance::WITHDRAWAL_NAME])),
            ],
            'spend_amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'spend_date.required' => 'Tanggal wajib diisi.',
            'spend_date.date' => 'Tanggal tidak valid.',
            'spend_description.required' => 'Deskripsi wajib diisi.',
            'spend_description.max' => 'Deskripsi maksimal 255 karakter.',
            'spend_category_id.exists' => 'Kategori tidak valid atau sudah nonaktif.',
            'spend_amount.required' => 'Jumlah wajib diisi.',
            'spend_amount.integer' => 'Jumlah harus berupa angka bulat tanpa titik atau koma.',
            'spend_amount.min' => 'Jumlah minimal Rp 1.',
            'spend_amount.max' => 'Jumlah terlalu besar.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['spend_amount' => Rupiah::normalize($this->input('spend_amount'))]);
    }

    /** Pemakaian recehan tidak boleh membuat saldo recehan minus di titik mana pun. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $entry = WalletBalance::proposedEntry(
                    TransactionMethod::Coins,
                    Carbon::parse($this->input('spend_date'))->toDateString(),
                    TransactionType::Expense->value,
                    TransactionMethod::Coins->value,
                    null,
                    $this->integer('spend_amount'),
                );

                $shortfall = WalletBalance::shortfallAll($this->user(), [TransactionMethod::Coins->value => [$entry]]);

                if ($shortfall) {
                    $validator->errors()->add('spend_amount', WalletBalance::message($shortfall));
                }
            },
        ];
    }
}