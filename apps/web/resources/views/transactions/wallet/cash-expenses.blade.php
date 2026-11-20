@use('App\Support\Rupiah')

<x-app-layout>
    @php
        $locked = !$hasCash;

        // Baris dari input sebelumnya (setelah validasi gagal), atau dua baris kosong
        $oldItems = old('items');
        $rows =
            is_array($oldItems) && $oldItems
                ? collect($oldItems)->keys()->map(fn($id) => ['id' => (int) $id])->all()
                : [['id' => 1], ['id' => 2]];
        $nextId = max(array_column($rows, 'id')) + 1;
    @endphp

    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Dompet / Catat pengeluaran tunai" title="Catat pengeluaran tunai"
            subtitle="Beberapa pengeluaran sekaligus. Jenis otomatis Pengeluaran, metode otomatis Langsung.">
            <x-slot:actions>
                <a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </x-slot:actions>
        </x-page-header>

        @if ($locked)
            <div class="alert alert-warning mb-0 d-flex flex-wrap align-items-center gap-3" role="alert">
                <span><strong>Belum ada uang tunai.</strong> Tarik tunai dulu sebelum mencatat pembelian
                    langsung.</span>
                <a href="{{ route('wallet.index') }}#tarik-tunai" class="btn btn-primary btn-sm">Tarik tunai</a>
            </div>
        @endif

        @if ($errors->has('items'))
            <x-alert type="danger">{{ $errors->first('items') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('wallet.cash-expenses.store') }}" class="card" x-data="{
            loading: false,
            locked: @js($locked),
            balance: @js($balance),
            nextId: @js($nextId),
            total: 0,
            count: 0,
            template: null,
            init() {
                // Baris cetakan diambil sebelum Alpine menginisialisasi isinya, lalu dipakai untuk 'Tambah baris'
                this.template = this.$el.querySelector('[data-row-template]');
                this.template.remove();
                this.$nextTick(() => this.recalc());
            },
            rows() { return this.$el.querySelectorAll('[data-row]'); },
            recalc() {
                let total = 0,
                    count = 0;
                this.$el.querySelectorAll('[data-row] [data-amount]').forEach((el) => {
                    const n = parseInt(el.value.replace(/\D/g, '')) || 0;
                    total += n;
                    if (n > 0) count++;
                });
                this.total = total;
                this.count = count;
            },
            add() {
                if (this.rows().length >= 20) return;
                const tr = this.template.cloneNode(true);
                tr.innerHTML = tr.innerHTML.replaceAll('__ID__', this.nextId++);
                tr.hidden = false;
                tr.removeAttribute('x-ignore');
                tr.removeAttribute('data-row-template');
                tr.setAttribute('data-row', '');
                this.$refs.body.appendChild(tr);
                this.$nextTick(() => this.recalc());
            },
            remove(button) {
                if (this.rows().length > 1) {
                    button.closest('tr').remove();
                    this.recalc();
                }
            },
            rp(n) { return (n < 0 ? '-' : '') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(n)); },
        }"
            @submit="loading = true" @input="recalc()">
            @csrf

            <div class="card-body d-flex flex-column gap-3">

                {{-- Tanggal di kiri, saldo tunai di kanan --}}
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
                    <div class="flex-grow-1" style="max-width: 15rem">
                        <x-form.input name="transaction_date" label="Tanggal (berlaku untuk semua baris)" type="date"
                            :value="old('transaction_date', now()->toDateString())" required wrapper-class="" :disabled="$locked" />
                    </div>

                    <div
                        class="rounded-3 border border-warning-subtle bg-warning-subtle text-warning-emphasis px-3 py-2">
                        Saldo tunai sekarang <strong>{{ Rupiah::format($balance) }}</strong>
                    </div>
                </div>

                {{-- Baris pengeluaran. Baris terakhir adalah cetakan tersembunyi untuk "Tambah baris". --}}
                <div class="table-responsive" style="margin-inline: -0.3rem; padding-inline: 0.3rem">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="fw-normal text-body-secondary ps-0">Deskripsi</th>
                                <th scope="col" class="fw-normal text-body-secondary" style="width: 15rem">Kategori
                                </th>
                                <th scope="col" class="fw-normal text-body-secondary text-end" style="width: 12rem">
                                    Jumlah (Rp)</th>
                                <th scope="col" style="width: 3rem"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody x-ref="body">
                            @foreach ([...$rows, ['id' => '__ID__']] as $row)
                                @php
                                    $id = $row['id'];
                                    $isTemplate = $id === '__ID__';
                                    $key = "items.{$id}";
                                @endphp

                                <tr
                                    @if ($isTemplate) hidden x-ignore data-row-template @else data-row @endif>
                                    <td class="ps-0 align-top">
                                        <x-form.input :name="'items[' . $id . '][description]'" :id="'items-' . $id . '-description'" label="Deskripsi"
                                            :hide-label="true" :value="old($key . '.description')" maxlength="255" placeholder="Deskripsi"
                                            wrapper-class="" :disabled="$locked" />
                                    </td>

                                    <td class="align-top">
                                        <x-form.select :name="'items[' . $id . '][category_id]'" :id="'items-' . $id . '-category_id'" label="Kategori"
                                            :hide-label="true" :disabled="$locked">
                                            <option value="">Pilih kategori</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}" @selected((string) old($key . '.category_id') === (string) $category->id)>
                                                    {{ $category->name }}</option>
                                            @endforeach
                                        </x-form.select>
                                    </td>

                                    <td class="align-top">
                                        <x-form.input :name="'items[' . $id . '][amount]'" :id="'items-' . $id . '-amount'" label="Jumlah (Rp)"
                                            :hide-label="true" :value="old($key . '.amount')" inputmode="numeric" autocomplete="off"
                                            placeholder="0" wrapper-class="" class="text-end" data-amount x-money="{}"
                                            :disabled="$locked" />
                                    </td>

                                    <td class="text-end align-top">
                                        <button type="button" class="btn btn-icon text-danger" aria-label="Hapus baris"
                                            @click="remove($el)" @disabled($locked)>
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round" aria-hidden="true">
                                                <path d="M18 6L6 18M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>
                    <button type="button" class="btn btn-outline-secondary" @click="add()"
                        @disabled($locked)>
                        <i data-feather="plus"></i> Tambah baris
                    </button>
                </div>

                {{-- Ringkasan --}}
                <div class="rounded-3 px-3 py-3 ms-md-auto w-100" style="max-width: 24rem"
                    :class="balance - total < 0 ? 'bg-danger-subtle' : 'bg-primary-subtle'">
                    <div class="d-flex justify-content-between">
                        <span x-text="'Total ' + count + ' pengeluaran'"></span><span x-text="rp(total)"></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-semibold"
                        :class="balance - total < 0 ? 'text-danger' : 'text-primary-emphasis'">
                        <span>Saldo tunai setelah disimpan</span><span x-text="rp(balance - total)"></span>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <x-form.submit disabled-when="locked || count === 0">Simpan semua</x-form.submit>
                    <a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
