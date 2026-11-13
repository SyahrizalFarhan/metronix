@use('App\Support\Rupiah')

<x-app-layout>
    @php
        $hasFilter = filled(array_filter($filters));
        $lastLabel = $lastDate
            ? 'Per ' . \Illuminate\Support\Carbon::parse($lastDate)->locale('id')->translatedFormat('j F Y')
            : 'Belum ada penarikan';
    @endphp

    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Dompet" title="Dompet" subtitle="Saldo uang tunai dan riwayat penarikan">
            <x-slot:actions>
                @if ($hasCash)
                    <a href="{{ route('wallet.cash-expenses.create') }}" class="btn btn-outline-secondary">
                        <i data-feather="plus"></i> Catat pengeluaran tunai
                    </a>
                @else
                    <span class="btn btn-outline-secondary disabled" aria-disabled="true">
                        <i data-feather="plus"></i> Catat pengeluaran tunai
                    </span>
                @endif
                <a href="#tarik-tunai" class="btn btn-primary"><i data-feather="plus"></i> Tarik tunai</a>
            </x-slot:actions>
        </x-page-header>

        @if (session('status') === 'withdrawal-created')
            <x-alert type="success">
                Penarikan <strong>{{ session('code') }}</strong> dicatat.
                @if (session('fee_code'))
                    Biaya admin dicatat sebagai transaksi pengeluaran <strong>{{ session('fee_code') }}</strong>.
                @endif
            </x-alert>
        @elseif (session('status') === 'cash-expenses-created')
            <x-alert type="success">{{ session('count') }} pengeluaran tunai dicatat.</x-alert>
        @elseif (session('status') === 'transaction-deleted')
            <x-alert type="success">Transaksi <strong>{{ session('code') }}</strong> dihapus.</x-alert>
        @endif

        @if ($errors->has('transaction'))
            <x-alert type="danger">{{ $errors->first('transaction') }}</x-alert>
        @endif

        @unless ($hasCash)
            <div class="alert alert-info mb-0" role="alert">
                <strong>Belum ada uang tunai.</strong> Pembelian langsung baru bisa dicatat setelah Anda menarik tunai.
                Isi form Tarik tunai di bawah untuk memulai.
            </div>
        @endunless

        {{-- Ringkasan --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
            @foreach ([
                ['Saldo tunai', $balance, $lastLabel],
                ['Ditarik bulan ini', $withdrawn['total'], $withdrawn['count'] . ' kali penarikan'],
                ['Dipakai bulan ini', $spent['total'], $spent['count'] . ' pengeluaran tunai'],
            ] as [$label, $value, $caption])
                <div class="col">
                    <x-stat :label="$label" :value="Rupiah::format($value)" :caption="$caption" />
                </div>
            @endforeach
        </div>

        <div class="row g-4 align-items-start">
            {{-- Form tarik tunai --}}
            <div class="col-12 col-xl-4">
                <form id="tarik-tunai" method="POST" action="{{ route('wallet.withdrawals.store') }}" class="card"
                    x-data="{
                        loading: false,
                        now: @js($balance),
                        amount: @js((int) old('amount', 0)),
                        rp(n) { return (n < 0 ? '-' : '') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(n)) },
                    }"
                    @submit="loading = true">
                    @csrf
                    <div class="card-body d-flex flex-column gap-3">
                        <h2 class="mb-0">Tarik tunai</h2>

                        <x-form.input name="transfer_date" label="Tanggal" type="date" :value="old('transfer_date', now()->toDateString())"
                            required wrapper-class="" />

                        <x-form.input name="amount" label="Jumlah (Rp)" inputmode="numeric" autocomplete="off"
                            :value="old('amount')" required placeholder="500.000" wrapper-class="" x-money
                            x-on:input="amount = parseInt($event.target.value.replace(/\D/g, '')) || 0" />

                        <x-form.input name="note" label="Catatan" :value="old('note')" maxlength="255"
                            placeholder="Contoh: ATM BCA" wrapper-class="" />

                        <div>
                            <x-form.input name="admin_fee" label="Biaya admin (opsional)" inputmode="numeric" autocomplete="off"
                                :value="old('admin_fee')" placeholder="6.500" wrapper-class="" x-money />
                            <div class="form-text">Dicatat sebagai transaksi pengeluaran (kategori Biaya admin, metode Online).</div>
                        </div>

                        <div class="rounded-3 bg-primary-subtle px-3 py-3">
                            <div class="d-flex justify-content-between"><span>Sisa tunai sekarang</span><span x-text="rp(now)"></span></div>
                            <div class="d-flex justify-content-between"><span>Tarik tunai</span><span x-text="'+ ' + rp(amount)"></span></div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between fw-semibold text-primary-emphasis">
                                <span>Saldo setelah tarik</span><span x-text="rp(now + amount)"></span>
                            </div>
                        </div>

                        <x-form.submit class="w-100">Simpan penarikan</x-form.submit>
                    </div>
                </form>
            </div>

            {{-- Buku kas tunai --}}
            <div class="col-12 col-xl-8">
                <x-data-table :paginator="$entries" noun="catatan" label="Buku kas tunai">

                    <x-slot:filters>
                        <x-form.search name="q" label="Cari keterangan" :value="$filters['q']" maxlength="100"
                            placeholder="Cari keterangan" />

                        <x-segmented name="flow" label="Arus kas" :options="['' => 'Semua', 'in' => 'Masuk', 'out' => 'Keluar']"
                            :value="$filters['flow']" />
                    </x-slot:filters>

                    <x-slot:head>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th class="text-end">Masuk</th>
                        <th class="text-end">Keluar</th>
                        <th class="text-end">Saldo</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </x-slot:head>

                    @foreach ($entries as $e)
                        <tr>
                            <td class="text-nowrap">{{ $e['short_date'] }}</td>
                            <td>
                                <div class="fw-medium">{{ $e['title'] }}</div>
                                <x-tag :tone="$e['tone']">{{ $e['tag'] }}</x-tag>
                            </td>
                            <td class="text-end tabular-nums text-success-emphasis">{{ $e['in'] ? '+' . Rupiah::format($e['in']) : '' }}</td>
                            <td class="text-end tabular-nums text-danger">{{ $e['out'] ? '-' . Rupiah::format($e['out']) : '' }}</td>
                            <td @class(['text-end', 'tabular-nums', 'fw-medium', 'text-danger' => $e['balance'] < 0])>{{ Rupiah::format($e['balance']) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('transactions.edit', $e['id']) }}" class="btn btn-icon"
                                    aria-label="Ubah {{ $e['title'] }}"><i data-feather="edit"></i></a>

                                <form method="POST" action="{{ route('transactions.destroy', $e['id']) }}" class="d-inline"
                                    x-data x-confirm="@js(['title' => 'Hapus transaksi?', 'message' => "Transaksi {$e['title']} akan dihapus. Datanya tetap tersimpan di database."])">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-icon text-danger"
                                        aria-label="Hapus {{ $e['title'] }}"><i data-feather="trash-2"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:empty>
                        {{ $hasFilter ? 'Tidak ada catatan yang cocok dengan filter.' : 'Belum ada catatan tunai. Mulai dengan menarik tunai.' }}
                        @if ($hasFilter)
                            <a href="{{ route('wallet.index') }}" class="link-primary">Reset filter</a>
                        @endif
                    </x-slot:empty>
                </x-data-table>

                <p class="text-body-secondary mt-3 mb-0">
                    Biaya admin tidak tampil di sini karena dibayar dari rekening. Lihat di
                    <a href="{{ route('transactions.index') }}" class="link-primary">Daftar transaksi</a>.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>