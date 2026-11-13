@use('App\Enums\TransactionMethod')
@use('App\Enums\TransactionType')
@use('App\Support\Rupiah')

<x-app-layout>
    @php
        $hasFilter = filled(array_filter($filters));
        $monthLabel = now()->locale('id')->translatedFormat('F Y');
        $typeOptions = ['' => 'Semua'] + collect(TransactionType::cases())
            ->mapWithKeys(fn (TransactionType $t) => [$t->value => $t->label()])->all();
        $notice = [
            'transaction-created' => 'dicatat.',
            'transaction-updated' => 'diperbarui.',
            'transaction-deleted' => 'dihapus.',
        ][session('status')] ?? null;
    @endphp

    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Transaksi" title="Daftar transaksi"
                       subtitle="Semua pemasukan dan pengeluaran Anda">
            <x-slot:actions>
                <x-action route="transactions.import"><i data-feather="download"></i> Impor mutasi</x-action>
                <x-action route="transactions.export" :params="request()->query()"><i data-feather="download"></i> Ekspor</x-action>
                <x-action route="transactions.create" variant="primary"><i data-feather="plus"></i> Catat transaksi</x-action>
            </x-slot:actions>
        </x-page-header>

        @if ($notice)
            <x-alert type="success">Transaksi <strong>{{ session('code') }}</strong> {{ $notice }}</x-alert>
        @endif
            @if ($errors->has('transaction'))
            <x-alert type="danger">{{ $errors->first('transaction') }}</x-alert>
        @endif

        {{-- Ringkasan bulan berjalan --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
            @foreach ([
                ['Pemasukan', $summary['income'], $monthLabel],
                ['Pengeluaran', $summary['expense'], $monthLabel],
                ['Selisih', $summary['balance'], 'Pemasukan dikurangi pengeluaran'],
            ] as [$label, $value, $caption])
                <div class="col">
                    <x-stat :label="$label" :value="Rupiah::format($value)" :caption="$caption" />
                </div>
            @endforeach
        </div>

        {{-- Daftar transaksi --}}
        <x-data-table :paginator="$transactions" noun="transaksi" label="Daftar transaksi" x-data="selectAll">

            <x-slot:filters>
                <x-form.search name="q" label="Cari transaksi" :value="$filters['q']" maxlength="100"
                               placeholder="Cari deskripsi atau kode" />

                <x-segmented name="type" label="Jenis transaksi" :options="$typeOptions" :value="$filters['type']?->value" />

                <select name="category" class="form-select w-select" aria-label="Kategori" x-select>
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected($filters['category']?->is($category))>{{ $category->name }}</option>
                    @endforeach
                </select>

                <select name="method" class="form-select w-select" aria-label="Metode" x-select>
                    <option value="">Semua metode</option>
                    @foreach (TransactionMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected($filters['method'] === $method)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:tools>
                @if ($uncategorizedCount > 0)
                    <span class="text-xs text-body-secondary">{{ $uncategorizedCount }} belum dikategorikan</span>
                @endif
            </x-slot:tools>

            <x-slot:head>
                <th scope="col">
                    <input type="checkbox" class="form-check-input" aria-label="Pilih semua"
                           @change="toggle($event.target.checked)">
                </th>
                <th data-sort="transaction_date">Tanggal</th>
                <th data-sort="description">Deskripsi</th>
                <th>Kategori</th>
                <th data-sort="method">Metode</th>
                <th data-sort="amount" class="text-end">Jumlah</th>
                <th><span class="visually-hidden">Aksi</span></th>
            </x-slot:head>

            @foreach ($transactions as $trx)
                <tr>
                    <td><input type="checkbox" class="form-check-input" aria-label="Pilih {{ $trx->description }}"></td>
                    <td class="text-nowrap">{{ $trx->short_date }}</td>
                    <td>
                        <div class="fw-medium">{{ $trx->description }}</div>
                        <div class="text-xs text-body-secondary">{{ $trx->code }}</div>
                    </td>
                    <td>
                        <x-tag :tone="$trx->category?->tone() ?? 'warn'">{{ $trx->category?->name ?? 'Belum dikategorikan' }}</x-tag>
                    </td>
                    <td><x-tag :tone="$trx->method->tone()">{{ $trx->method->label() }}</x-tag></td>
                    <td @class(['text-end', 'tabular-nums', 'text-success-emphasis' => $trx->type === TransactionType::Income])>
                        {{ $trx->type->sign() }}{{ Rupiah::format($trx->amount) }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('transactions.edit', $trx) }}" class="btn btn-icon"
                           aria-label="Ubah {{ $trx->code }}"><i data-feather="edit"></i></a>

                        <form method="POST" action="{{ route('transactions.destroy', $trx) }}" class="d-inline"
                              x-data x-confirm="@js(['title' => 'Hapus transaksi?', 'message' => "Transaksi {$trx->code} ({$trx->description}) akan dihapus. Datanya tetap tersimpan di database."])">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-icon text-danger"
                                    aria-label="Hapus {{ $trx->code }}"><i data-feather="trash-2"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach

            <x-slot:empty>
                {{ $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Belum ada transaksi.' }}
                @if ($hasFilter)
                    <a href="{{ route('transactions.index') }}" class="link-primary">Reset filter</a>
                @endif
            </x-slot:empty>
        </x-data-table>
    </div>
</x-app-layout>