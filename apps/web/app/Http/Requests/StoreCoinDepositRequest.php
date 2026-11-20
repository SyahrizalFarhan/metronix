<?php

namespace App\Http\Requests;

use App\Enums\TransactionMethod;
use App\Support\Rupiah;
use App\Support\WalletBalance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreCoinDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'deposit_date' => ['required', 'date'],
            'deposit_amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'deposit_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'deposit_date.required' => 'Tanggal wajib diisi.',
            'deposit_date.date' => 'Tanggal tidak valid.',
            'deposit_amount.required' => 'Jumlah wajib diisi.',
            'deposit_amount.integer' => 'Jumlah harus berupa angka bulat tanpa titik atau koma.',
            'deposit_amount.min' => 'Jumlah minimal Rp 1.',
            'deposit_amount.max' => 'Jumlah terlalu besar.',
            'deposit_note.max' => 'Catatan maksimal 255 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['deposit_amount' => Rupiah::normalize($this->input('deposit_amount'))]);
    }

    /** Setoran mengurangi tunai dan menambah recehan; saldo kedua dompet tidak boleh minus. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $date = Carbon::parse($this->input('deposit_date'))->toDateString();
                $amount = $this->integer('deposit_amount');

                $extra = [];
                foreach ([TransactionMethod::Cash, TransactionMethod::Coins] as $wallet) {
                    $extra[$wallet->value] = [
                        WalletBalance::proposedTransfer($wallet, TransactionMethod::Cash, TransactionMethod::Coins, $date, $amount),
                    ];
                }

                if ($shortfall = WalletBalance::shortfallAll($this->user(), $extra)) {
                    $validator->errors()->add('deposit_amount', WalletBalance::message($shortfall));
                }
            },
        ];
    }
}