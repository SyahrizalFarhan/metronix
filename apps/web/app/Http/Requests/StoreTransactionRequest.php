<?php

namespace App\Http\Requests;

use App\Enums\TransactionMethod;
use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\WalletBalance;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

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

    /** Saldo tunai dan recehan tidak boleh minus di titik mana pun (lihat WalletBalance). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $current = $this->route('transaction'); // null saat mencatat baru
                $owner = $current?->creator ?? $this->user();
                $date = Carbon::parse($this->input('transaction_date'))->toDateString();

                // Dampak transaksi yang akan disimpan, per dompet
                $extra = [];
                foreach (WalletBalance::wallets() as $wallet) {
                    $entry = WalletBalance::proposedEntry(
                        $wallet,
                        $date,
                        (string) $this->input('type'),
                        (string) $this->input('method'),
                        $this->filled('category_id') ? $this->integer('category_id') : null,
                        $this->integer('amount'),
                    );

                    if ($entry) {
                        $extra[$wallet->value] = [$entry];
                    }
                }

                // Tidak menyentuh dompet mana pun, baik sebelum maupun sesudah perubahan: tidak perlu dicek
                if ($extra === [] && ! ($current && WalletBalance::touchesAny($current))) {
                    return;
                }

                $shortfall = WalletBalance::shortfallAll($owner, $extra, $current?->getKey());

                if ($shortfall) {
                    $validator->errors()->add('amount', WalletBalance::message($shortfall));
                }
            },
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
