@use('App\Support\Rupiah')

<x-app-layout>

    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Dompet" title="Dompet" subtitle="Saldo uang tunai dan riwayat penarikan">
            <x-slot:actions>
                <a href="{{ route('wallet.coins.index') }}" class="btn btn-outline-secondary">
                    <i data-feather="archive"></i> Tabungan recehan
                </a>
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
        @elseif (session('status') === 'transfer-deleted')
            <x-alert type="success">Setoran dihapus.</x-alert>
        @endif

        @foreach (['transaction', 'transfer'] as $key)
            @if ($errors->has($key))
                <x-alert type="danger">{{ $errors->first($key) }}</x-alert>
            @endif
        @endforeach

        @unless ($hasCash)
            <div class="alert alert-info mb-0" role="alert">
                <strong>Belum ada uang tunai.</strong> Pembelian langsung baru bisa dicatat setelah Anda menarik tunai.
                Isi form Tarik tunai di bawah untuk memulai.
            </div>
        @endunless

        {{-- Ringkasan: data dihitung di WalletController::cards() --}}
        <x-stat :cards="$cards" />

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
                            :value="old('amount')" required placeholder="500.000" wrapper-class="" x-money="{}"
                            x-on:input="amount = parseInt($event.target.value.replace(/\D/g, '')) || 0" />

                        <x-form.input name="note" label="Catatan" :value="old('note')" maxlength="255"
                            placeholder="Contoh: ATM BCA" wrapper-class="" />

                        <div>
                            <x-form.input name="admin_fee" label="Biaya admin (opsional)" inputmode="numeric" autocomplete="off"
                                :value="old('admin_fee')" placeholder="6.500" wrapper-class="" x-money="{}" />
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
                @include('transactions.coins.ledger', [
                    'label' => 'Buku kas tunai',
                    'resetRoute' => 'wallet.index',
                    'emptyText' => 'Belum ada catatan tunai. Mulai dengan menarik tunai.',
                ])

                <p class="text-body-secondary mt-3 mb-0">
                    Biaya admin tidak tampil di sini karena dibayar dari rekening. Lihat di
                    <a href="{{ route('transactions.index') }}" class="link-primary">Daftar transaksi</a>.
                    Uang yang disetor ke recehan tampil sebagai uang keluar bertanda Pemindahan.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>