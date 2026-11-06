<?php

namespace App\Http\Requests;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(TransactionType::class)],
            // Kategori: belum dihapus, jenisnya sama dengan jenis transaksi, dan aktif
            // (atau kategori yang sudah dipakai transaksi ini, saat mengubah).
            'category_id' => [
                'nullable',
                Rule::exists('transaction_categories', 'id')
                    ->whereNull('deleted_at')
                    ->where('type', $this->input('type'))
                    ->where(fn($query) => $query->where('is_active', true)->orWhere('id', $this->route('transaction')?->category_id)),
            ],
            'method' => ['required', Rule::enum(TransactionMethod::class)],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.required' => 'Tanggal wajib diisi.',
            'transaction_date.date' => 'Tanggal tidak valid.',
            'description.required' => 'Deskripsi wajib diisi.',
            'description.max' => 'Deskripsi maksimal 255 karakter.',
            'type.required' => 'Jenis wajib dipilih.',
            'type.enum' => 'Jenis tidak valid.',
            'category_id.exists' => 'Kategori tidak sesuai dengan jenis transaksi, atau sudah nonaktif.',
            'method.required' => 'Metode wajib dipilih.',
            'method.enum' => 'Metode tidak valid.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.integer' => 'Jumlah harus berupa angka bulat tanpa titik atau koma.',
            'amount.min' => 'Jumlah minimal Rp 1.',
            'amount.max' => 'Jumlah terlalu besar.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $amount = trim((string) $this->input('amount'));

        // Titik sebagai pemisah ribuan ("1.500.000") diterima; nilai lain dibiarkan
        // agar validasi 'integer' menolaknya, bukan menebak desimal sebagai ribuan.
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $amount)) {
            $this->merge(['amount' => str_replace('.', '', $amount)]);
        }
    }
}
