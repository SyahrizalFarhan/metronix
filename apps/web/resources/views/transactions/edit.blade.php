@use('App\Enums\TransactionMethod')
@use('App\Enums\TransactionType')

<x-app-layout>
    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Transaksi / Ubah" title="Ubah transaksi" :subtitle="'Kode ' . $transaction->code . ' tidak dapat diubah.'">
            <x-slot:actions>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </x-slot:actions>
        </x-page-header>

        <form method="POST" action="{{ route('transactions.update', $transaction) }}" class="card"
            x-data="{ loading: false }" @submit="loading = true">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <x-form.input name="transaction_date" label="Tanggal" type="date" :value="old('transaction_date', $transaction->transaction_date->toDateString())" required
                            wrapper-class="" />
                    </div>

                    <div class="col-12 col-md-8">
                        <x-form.input name="description" label="Deskripsi" :value="old('description', $transaction->description)" maxlength="255" required
                            placeholder="Contoh: Bensin Pertamax" wrapper-class="" />
                    </div>

                    <div class="col-12 col-md-4">
                        <x-form.select name="type" label="Jenis">
                            @foreach (TransactionType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $transaction->type->value) === $type->value)>{{ $type->label() }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </div>

                    <div class="col-12 col-md-4">
                        <x-form.select name="category_id" label="Kategori">
                            <option value="">Belum dikategorikan</option>
                            @foreach ($categories->groupBy(fn($category) => $category->type->value)->sortKeys() as $typeValue => $group)
                                <optgroup label="{{ TransactionType::from($typeValue)->label() }}">
                                    @foreach ($group as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('category_id', $transaction->category_id) === (string) $category->id)>
                                            {{ $category->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-form.select>
                    </div>

                    <div class="col-12 col-md-4">
                        <x-form.select name="method" label="Metode">
                            @foreach (TransactionMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected(old('method', $transaction->method->value) === $method->value)>{{ $method->label() }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </div>

                    <div class="col-12 col-md-4">
                        <x-form.input name="amount" label="Jumlah (Rp)" inputmode="numeric" autocomplete="off"
                            :value="old('amount', $transaction->amount)" required wrapper-class="" x-money />
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <x-form.submit>Simpan perubahan</x-form.submit>
                    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
