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

        <div class="card">

            {{-- Filter dan Page Length: GET, jadi bisa di-bookmark dan tombol Back berfungsi --}}
            <form method="GET" action="{{ route('transactions.index') }}" role="search" x-data="autoSubmit"
                  class="d-flex flex-wrap align-items-center gap-12 px-4 py-3 border-bottom">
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

                <div class="ms-auto d-flex align-items-center gap-12">
                    @if ($uncategorizedCount > 0)
                        <span class="text-xs text-body-secondary">{{ $uncategorizedCount }} belum dikategorikan</span>
                    @endif
                    <x-page-length :value="$pageLength" />
                </div>

                {{-- Cadangan tanpa JavaScript; tidak terlihat --}}
                <button type="submit" class="visually-hidden">Terapkan filter</button>
            </form>

            <div class="table-responsive" x-data="selectAll">
                <table class="table table-hover align-middle" aria-label="Daftar transaksi">
                    <thead>
                        <tr>
                            <th scope="col">
                                <input type="checkbox" class="form-check-input" aria-label="Pilih semua"
                                       @change="toggle($event.target.checked)">
                            </th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Deskripsi</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Metode</th>
                            <th scope="col" class="text-end">Jumlah</th>
                            <th scope="col"><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $trx)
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
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-body-secondary py-5">
                                    {{ $hasFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Belum ada transaksi.' }}
                                    @if ($hasFilter)
                                        <a href="{{ route('transactions.index') }}" class="link-primary">Reset filter</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-pager :paginator="$transactions" noun="transaksi" />
        </div>
    </div>
</x-app-layout>