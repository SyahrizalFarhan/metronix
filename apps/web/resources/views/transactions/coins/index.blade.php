@use('App\Support\Rupiah')

<x-app-layout>
    @php
        $cashEmpty = $cashBalance <= 0;
        $coinsEmpty = $balance <= 0;

        // Tab awal: Pakai bila form Pakai baru saja gagal divalidasi, selain itu Setor
        $startTab = old('spend_date') !== null ? 'pakai' : 'setor';
    @endphp

    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Dompet / Tabungan recehan" title="Tabungan recehan"
            subtitle="Sisa uang kecil yang disimpan terpisah dari uang tunai">
            <x-slot:actions>
                <a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary">Kembali ke Dompet</a>
            </x-slot:actions>
        </x-page-header>

        @if (session('status') === 'deposit-created')
            <x-alert type="success">Setoran <strong>{{ session('code') }}</strong> dicatat.</x-alert>
        @elseif (session('status') === 'spend-created')
            <x-alert type="success">Pengeluaran <strong>{{ session('code') }}</strong> dicatat dari recehan.</x-alert>
        @elseif (session('status') === 'transfer-deleted')
            <x-alert type="success">Setoran dihapus.</x-alert>
        @elseif (session('status') === 'transaction-deleted')
            <x-alert type="success">Transaksi <strong>{{ session('code') }}</strong> dihapus.</x-alert>
        @endif

        @foreach (['transaction', 'transfer'] as $key)
            @if ($errors->has($key))
                <x-alert type="danger">{{ $errors->first($key) }}</x-alert>
            @endif
        @endforeach

        {{-- Ringkasan  Card --}}
        <x-stat :cards="$cards" />

        <div class="row g-4 align-items-start">
            <div class="col-12 col-xl-4">

                {{-- Satu kartu, dua tab: Setor dan Pakai --}}
                <div class="card" x-data="{ tab: @js($startTab) }">
                    <div class="card-body d-flex flex-column gap-3">

                        <div class="d-flex gap-1 rounded-3 bg-body-secondary p-1" role="tablist"
                            aria-label="Setor atau pakai recehan">
                            <button type="button" id="tab-setor" role="tab" aria-controls="setor-recehan"
                                :aria-selected="(tab === 'setor').toString()"
                                class="flex-fill border-0 rounded-2 py-2 px-3 fw-semibold lh-base"
                                :class="tab === 'setor' ? 'bg-body text-primary shadow-sm' :
                                    'bg-transparent text-body-secondary'"
                                @click="tab = 'setor'">Setor</button>
                            <button type="button" id="tab-pakai" role="tab" aria-controls="pakai-recehan"
                                :aria-selected="(tab === 'pakai').toString()"
                                class="flex-fill border-0 rounded-2 py-2 px-3 fw-semibold lh-base"
                                :class="tab === 'pakai' ? 'bg-body text-primary shadow-sm' :
                                    'bg-transparent text-body-secondary'"
                                @click="tab = 'pakai'">Pakai</button>
                        </div>

                        {{--
                            Catatan: x-show TIDAK boleh berada di elemen ber-class d-flex.
                            Bootstrap menulis d-flex sebagai "display: flex !important", sehingga display: none dari x-show kalah.
                            Karena itu form hanya pembungkus, dan tata letak flex ada di <div> di dalamnya.
                        --}}

                        {{-- Tab Setor --}}
                        <form id="setor-recehan" method="POST" action="{{ route('wallet.coins.deposits.store') }}"
                            role="tabpanel" aria-labelledby="tab-setor" x-show="tab === 'setor'" x-cloak
                            x-data="{
                                loading: false,
                                cash: @js($cashBalance),
                                coins: @js($balance),
                                amount: @js((int) old('deposit_amount', 0)),
                                rp(n) { return (n < 0 ? '-' : '') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(n)) },
                            }" @submit="loading = true">
                            @csrf

                            <div class="d-flex flex-column gap-3">
                                <h2 class="mb-0">Setor ke recehan</h2>

                                @if ($cashEmpty)
                                    <div class="alert alert-warning py-2 mb-0" role="alert">Tidak ada uang tunai untuk
                                        disetor.</div>
                                @endif

                                <x-form.input name="deposit_date" label="Tanggal" type="date" :value="old('deposit_date', now()->toDateString())"
                                    required wrapper-class="" :disabled="$cashEmpty" />

                                <div>
                                    <x-form.input name="deposit_amount" id="deposit-amount" label="Jumlah (Rp)"
                                        inputmode="numeric" autocomplete="off" :value="old('deposit_amount')" required
                                        placeholder="1.000" wrapper-class="" x-money="{}" :disabled="$cashEmpty"
                                        x-on:input="amount = parseInt($event.target.value.replace(/\D/g, '')) || 0" />

                                    @unless ($cashEmpty)
                                        <button type="button" class="btn btn-link btn-sm px-0 mt-1 text-decoration-none"
                                            @click="const el = document.getElementById('deposit-amount'); el.value = cash; el.dispatchEvent(new Event('input', { bubbles: true }))">
                                            Setor seluruh sisa tunai ({{ Rupiah::format($cashBalance) }})
                                        </button>
                                    @endunless
                                </div>

                                <x-form.input name="deposit_note" label="Catatan" :value="old('deposit_note')" maxlength="255"
                                    placeholder="Contoh: kembalian laundry" wrapper-class="" :disabled="$cashEmpty" />

                                <div class="rounded-3 px-3 py-3"
                                    :class="cash - amount < 0 ? 'bg-danger-subtle' : 'bg-primary-subtle'">
                                    <div class="d-flex justify-content-between"><span>Saldo recehan sekarang</span><span
                                            x-text="rp(coins)"></span></div>
                                    <div class="d-flex justify-content-between"><span>Setor</span><span
                                            x-text="'+ ' + rp(amount)"></span></div>
                                    <div class="d-flex justify-content-between small text-body-secondary">
                                        <span>Saldo tunai setelah setor</span><span x-text="rp(cash - amount)"></span>
                                    </div>
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between fw-semibold"
                                        :class="cash - amount < 0 ? 'text-danger' : 'text-primary-emphasis'">
                                        <span>Saldo recehan setelah</span><span x-text="rp(coins + amount)"></span>
                                    </div>
                                </div>

                                <x-form.submit class="w-100" disabled-when="cash <= 0 || amount <= 0">Simpan
                                    setoran</x-form.submit>
                            </div>
                        </form>

                        {{-- Tab Pakai --}}
                        <form id="pakai-recehan" method="POST" action="{{ route('wallet.coins.spendings.store') }}"
                            role="tabpanel" aria-labelledby="tab-pakai" x-show="tab === 'pakai'" x-cloak
                            x-data="{
                                loading: false,
                                coins: @js($balance),
                                amount: @js((int) old('spend_amount', 0)),
                                rp(n) { return (n < 0 ? '-' : '') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(n)) },
                            }" @submit="loading = true">
                            @csrf

                            <div class="d-flex flex-column gap-3">
                                <h2 class="mb-0">Pakai recehan</h2>

                                @if ($coinsEmpty)
                                    <div class="alert alert-warning py-2 mb-0" role="alert">Belum ada recehan. Setor
                                        dulu sebelum memakainya.</div>
                                @endif

                                <x-form.input name="spend_date" label="Tanggal" type="date" :value="old('spend_date', now()->toDateString())"
                                    required wrapper-class="" :disabled="$coinsEmpty" />

                                <x-form.input name="spend_description" label="Deskripsi" :value="old('spend_description')"
                                    maxlength="255" required placeholder="Contoh: Beli gorengan" wrapper-class=""
                                    :disabled="$coinsEmpty" />

                                <x-form.select name="spend_category_id" label="Kategori" :disabled="$coinsEmpty">
                                    <option value="">Belum dikategorikan</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('spend_category_id') === (string) $category->id)>
                                            {{ $category->name }}</option>
                                    @endforeach
                                </x-form.select>

                                <x-form.input name="spend_amount" label="Jumlah (Rp)" inputmode="numeric"
                                    autocomplete="off" :value="old('spend_amount')" required placeholder="1.000"
                                    wrapper-class="" x-money="{}" :disabled="$coinsEmpty"
                                    x-on:input="amount = parseInt($event.target.value.replace(/\D/g, '')) || 0" />

                                <div class="rounded-3 px-3 py-3"
                                    :class="coins - amount < 0 ? 'bg-danger-subtle' : 'bg-primary-subtle'">
                                    <div class="d-flex justify-content-between"><span>Saldo recehan
                                            sekarang</span><span x-text="rp(coins)"></span></div>
                                    <div class="d-flex justify-content-between"><span>Dipakai</span><span
                                            x-text="'- ' + rp(amount)"></span></div>
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between fw-semibold"
                                        :class="coins - amount < 0 ? 'text-danger' : 'text-primary-emphasis'">
                                        <span>Saldo recehan setelah</span><span x-text="rp(coins - amount)"></span>
                                    </div>
                                </div>

                                <x-form.submit class="w-100" disabled-when="coins <= 0 || amount <= 0">Simpan
                                    pengeluaran</x-form.submit>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Buku recehan --}}
            <div class="col-12 col-xl-8">
                @include('transactions.coins.ledger', [
                    'label' => 'Buku recehan',
                    'resetRoute' => 'wallet.coins.index',
                    'emptyText' => 'Belum ada catatan recehan. Mulai dengan menyetor dari uang tunai.',
                ])

                <p class="text-body-secondary mt-3 mb-0">
                    Setoran adalah pemindahan uang dari tunai ke recehan. Di kartu, "Pemasukan recehan" berarti total
                    setoran
                    dan "Pengeluaran recehan" berarti total pemakaian. Persentase dan bar membandingkan bulan ini dengan
                    bulan lalu,
                    jadi baru muncul setelah bulan lalu punya data.
                    Pemakaian recehan juga tampil di
                    <a href="{{ route('transactions.index') }}" class="link-primary">Daftar transaksi</a>
                    sebagai pengeluaran bermetode Recehan.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
