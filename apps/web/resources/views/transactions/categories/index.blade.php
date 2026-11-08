@use('App\Enums\TransactionType')

<x-app-layout>
    @php
        $hasFilter = filled(array_filter($filters));
        $typeOptions =
            ['' => 'Semua'] +
            collect(TransactionType::cases())->mapWithKeys(fn(TransactionType $t) => [$t->value => $t->label()])->all();

        $notice =
            [
                'category-created' => 'Kategori ditambahkan.',
                'category-updated' => 'Perubahan disimpan.',
                'category-deleted' => 'Kategori dihapus.',
            ][session('status')] ?? null;
    @endphp

    <div class="d-flex flex-column gap-4">

        <x-page-header breadcrumb="Keuangan / Transaksi / Kategori" title="Kategori transaksi"
            subtitle="Kategori baru langsung tersedia di filter daftar transaksi." />

        @if ($notice)
            <x-alert type="success">{{ $notice }}</x-alert>
        @endif

        @if ($errors->update->any())
            <x-alert type="danger">
                <strong>Perubahan belum disimpan.</strong>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->update->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Tambah kategori --}}
        <form method="POST" action="{{ route('transactions.categories.store') }}" class="card" x-data="{ loading: false }"
            @submit="loading = true">
            @csrf
            <div class="card-body">
                <h2 class="mb-3">Tambah kategori</h2>

                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <x-form.input name="name" id="category-name" label="Nama" :value="old('name')" maxlength="50"
                            required placeholder="Contoh: Parkir" wrapper-class="" />
                    </div>

                    <div class="col-6 col-md-3">
                        <x-form.select name="type" id="category-type" label="Jenis">
                            @foreach (TransactionType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('type', TransactionType::Expense->value) === $type->value)>{{ $type->label() }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </div>

                    <div class="col-6 col-md-2">
                        <x-form.input name="sort_order" id="category-order" label="Urutan" type="number"
                            :value="old('sort_order')" min="1" max="65535" placeholder="Otomatis" wrapper-class="" />
                    </div>

                    <div class="col-12 col-md-auto">
                        {{-- Label tak terlihat: menjaga tombol sejajar dengan input walau ada pesan error di bawah field --}}
                        <div class="form-label d-none d-md-block invisible" aria-hidden="true">&nbsp;</div>
                        <x-form.submit>Tambah</x-form.submit>
                    </div>
                </div>
            </div>
        </form>

        {{-- Daftar kategori --}}
        <x-data-table :paginator="$categories" noun="kategori" label="Daftar kategori transaksi">

            {{-- Filter: tambah kontrol lain di sini; name-nya dibaca di filters() pada controller --}}
            <x-slot:filters>
                <x-form.search name="q" label="Cari kategori" :value="$filters['q']" maxlength="50"
                    placeholder="Cari nama kategori" />

                <x-segmented name="type" label="Jenis transaksi" :options="$typeOptions" :value="$filters['type']?->value" />
            </x-slot:filters>

            {{-- data-sort = nama kolom di daftar putih DataTable::paginate() pada controller --}}
            <x-slot:head>
                <th data-sort="name">Nama</th>
                <th data-sort="type">Jenis</th>
                <th data-sort="sort_order" class="text-end">Urutan</th>
                <th data-sort="transactions_count" class="text-end">Dipakai</th>
                <th data-sort="is_active">Status</th>
                <th><span class="visually-hidden">Aksi</span></th>
            </x-slot:head>

            @foreach ($categories as $category)
                <tr x-data="inlineEdit" @keydown.escape="cancel()">
                    <td>
                        <span x-show="!editing" class="fw-medium">{{ $category->name }}</span>
                        <input x-show="editing" x-cloak type="text" name="name" form="edit-{{ $category->id }}"
                            value="{{ $category->name }}" maxlength="50" required class="form-control"
                            aria-label="Nama kategori {{ $category->name }}">
                    </td>

                    <td><x-tag :tone="$category->type->tone()">{{ $category->type->label() }}</x-tag></td>

                    <td class="text-end tabular-nums">
                        <span x-show="!editing">{{ $category->sort_order }}</span>
                        <input x-show="editing" x-cloak type="number" name="sort_order"
                            form="edit-{{ $category->id }}" value="{{ $category->sort_order }}" min="1"
                            max="65535" class="form-control text-end w-num ms-auto"
                            aria-label="Urutan {{ $category->name }}">
                    </td>

                    <td class="text-end tabular-nums">{{ $category->transactions_count }}</td>

                    <td>
                        <x-tag :tone="$category->is_active ? 'pri' : 'line'" x-show="!editing">
                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-tag>
                        <span x-show="editing" x-cloak>
                            <label class="d-inline-flex align-items-center gap-2 mb-0">
                                <input type="checkbox" class="form-check-input" name="is_active" value="1"
                                    form="edit-{{ $category->id }}" @checked($category->is_active)>
                                Aktif
                            </label>
                        </span>
                    </td>

                    <td class="text-end text-nowrap">
                        {{-- Mode lihat: ubah di baris dan hapus --}}
                        <span x-show="!editing">
                            <button type="button" class="btn btn-icon" @click="start()"
                                aria-label="Ubah kategori {{ $category->name }}"><i data-feather="edit"></i></button>

                            <form method="POST" action="{{ route('transactions.categories.destroy', $category) }}"
                                class="d-inline" x-data x-confirm="@js(['title' => 'Hapus kategori?', 'message' => "Kategori {$category->name} akan dihapus. Transaksi lama tetap menampilkan kategori ini."])">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-icon text-danger"
                                    aria-label="Hapus kategori {{ $category->name }}"><i
                                        data-feather="trash-2"></i></button>
                            </form>
                        </span>

                        {{-- Mode ubah --}}
                        <span x-show="editing" x-cloak>
                            <x-form.submit form="edit-{{ $category->id }}">Simpan</x-form.submit>
                            <button type="button" class="btn btn-outline-secondary" @click="cancel()">Batal</button>
                        </span>

                        {{-- Form kosong yang tersembunyi; input di baris menyatu lewat atribut form="..." --}}
                        <form x-ref="form" id="edit-{{ $category->id }}" method="POST" hidden
                            action="{{ route('transactions.categories.update', $category) }}"
                            @submit="loading = true">
                            @csrf
                            @method('PATCH')
                        </form>
                    </td>
                </tr>
            @endforeach

            <x-slot:empty>
                {{ $hasFilter ? 'Tidak ada kategori yang cocok dengan filter.' : 'Belum ada kategori. Tambahkan kategori pertama di atas.' }}
                @if ($hasFilter)
                    <a href="{{ route('transactions.categories.index') }}" class="link-primary">Reset filter</a>
                @endif
            </x-slot:empty>
        </x-data-table>
    </div>
</x-app-layout>