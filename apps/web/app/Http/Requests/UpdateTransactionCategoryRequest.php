<?php // app/Http/Requests/UpdateTransactionCategoryRequest.php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

class UpdateTransactionCategoryRequest extends StoreTransactionCategoryRequest
{
    // Kesalahan edit ditampilkan terpisah dari form tambah
    protected $errorBag = 'update';

    /** Jenis tidak bisa diubah setelah kategori dibuat. */
    public function rules(): array
    {
        return Arr::except(parent::rules(), 'type');
    }
}