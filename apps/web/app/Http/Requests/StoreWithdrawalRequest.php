<?php

namespace App\Http\Requests;

use App\Support\Rupiah;
use App\Support\WalletBalance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWithdrawalRequest extends FormRequest
{
    /** Semua pengguna yang sudah login boleh mencatat tarik tunai. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transfer_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:255'],
            'admin_fee' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'transfer_date.required' => 'Tanggal wajib diisi.',
            'transfer_date.date' => 'Tanggal tidak valid.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.integer' => 'Jumlah harus berupa angka bulat tanpa titik atau koma.',
            'amount.min' => 'Jumlah minimal Rp 1.',
            'amount.max' => 'Jumlah terlalu besar.',
            'note.max' => 'Catatan maksimal 255 karakter.',
            'admin_fee.integer' => 'Biaya admin harus berupa angka bulat.',
            'admin_fee.min' => 'Biaya admin tidak boleh negatif.',
            'admin_fee.max' => 'Biaya admin terlalu besar.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => Rupiah::normalize($this->input('amount')),
            'admin_fee' => Rupiah::normalize($this->input('admin_fee')),
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Tarik tunai dicatat sebagai transaksi berkategori "Tarik tunai"; kategorinya harus ada dan aktif
                if (! WalletBalance::withdrawalCategory()) {
                    $validator->errors()->add('amount', 'Kategori "Tarik tunai" belum ada atau nonaktif. Buat dulu di halaman Kategori dengan nama Tarik tunai.');
                }

                // Biaya admin dicatat sebagai transaksi berkategori "Biaya admin" (jenis Pengeluaran)
                if ($this->integer('admin_fee') > 0 && ! WalletBalance::adminFeeCategory()) {
                    $validator->errors()->add('admin_fee', 'Kategori "Biaya admin" (jenis Pengeluaran) belum ada. Buat dulu di halaman Kategori, atau kosongkan biaya admin.');
                }
            },
        ];
    }
}