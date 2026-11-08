{{--
    Tabel standar: filter (slot), page length, sort (data-sort pada <th>), baris, dan pager bernomor.
    Hitungan (urutan, nomor halaman) ada di App\Support\DataTable; gaya pager di resources/css/components/data-table.css.

    <x-data-table :paginator="$items" noun="produk" label="Daftar produk">
        <x-slot:filters> ...kontrol filter apa saja (name="q", dll.)... </x-slot:filters>
        <x-slot:tools> info tambahan di toolbar, sebelum page length (opsional) </x-slot:tools>
        <x-slot:head>
            <th data-sort="name">Nama</th>
            <th><span class="visually-hidden">Aksi</span></th>
        </x-slot:head>

        @foreach ($items as $item) <tr>...</tr> @endforeach

        <x-slot:empty> Teks saat kosong </x-slot:empty>
    </x-data-table>

    Controller: $items = DataTable::paginate($query, $request, ['name'], fn ($q) => $q->latest());
--}}
@props(['paginator', 'noun' => 'data', 'label' => 'Tabel data', 'side' => 2])

@use('App\Support\DataTable')

<div class="card" x-data="dataTable">

    {{-- Toolbar: filter (slot) + page length. Form GET, jadi bisa di-bookmark dan tombol Back berfungsi. --}}
    <form method="GET" action="{{ url()->current() }}" role="search" x-data="autoSubmit"
        class="d-flex flex-wrap align-items-center gap-12 px-4 py-3 border-bottom">

        {{-- Pertahankan urutan saat filter atau page length berubah --}}
        @if (request()->filled('sort'))
            <input type="hidden" name="sort" value="{{ request('sort') }}">
            <input type="hidden" name="dir" value="{{ DataTable::direction(request()) }}">
        @endif

        {{ $filters ?? '' }}

        <div class="ms-auto d-flex align-items-center gap-12">
            {{ $tools ?? '' }}

            {{-- Page length --}}
            <div class="position-relative" x-data="{ open: false, value: {{ $paginator->perPage() }} }"
                @keydown.escape.window="open = false" @click.outside="open = false">
                <input type="hidden" name="page_length" :value="value">

                <button type="button" class="btn btn-outline-secondary btn-icon"
                    :class="{ active: open, 'border-primary': open }" aria-haspopup="true"
                    :aria-expanded="open.toString()" aria-label="{{ DataTable::LABEL }}: {{ $paginator->perPage() }}"
                    @click="open = !open">
                    <i data-feather="menu"></i>
                </button>

                <div x-show="open" x-cloak x-transition.opacity.duration.100ms role="menu"
                    aria-label="{{ DataTable::LABEL }}" class="dropdown-menu show top-100 end-0 mt-1 px-2">
                    <div class="dropdown-header text-xs px-2">{{ DataTable::LABEL }}</div>

                    @foreach (DataTable::OPTIONS as $option)
                        <button type="button" role="menuitemradio"
                            :aria-checked="(value === {{ $option }}).toString()"
                            class="dropdown-item rounded-2 d-flex align-items-center justify-content-between"
                            :class="{ 'bg-primary-subtle text-primary-emphasis fw-medium': value === {{ $option }} }"
                            @click="value = {{ $option }}; open = false; $nextTick(() => $root.closest('form').requestSubmit())">
                            {{ $option }}
                            <span x-show="value === {{ $option }}"><i data-feather="check"></i></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Cadangan tanpa JavaScript; tidak terlihat --}}
        <button type="submit" class="visually-hidden">Terapkan filter</button>
    </form>

    <div class="table-responsive">
        <table {{ $attributes->class(['table', 'table-hover', 'align-middle']) }} aria-label="{{ $label }}">
            <thead>
                <tr>{{ $head }}</tr>
            </thead>
            <tbody>
                @if ($paginator->isEmpty())
                    <tr>
                        <td colspan="99" class="text-center text-body-secondary py-5">
                            {{ $empty ?? 'Tidak ada data.' }}
                        </td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>

    {{-- Pager bernomor. Selalu tampil; tombol nonaktif bila tidak ada halaman lain. --}}
    @if ($paginator->total() > 0)
        <nav class="d-flex flex-wrap align-items-center justify-content-between gap-3 px-4 py-3 border-top"
            aria-label="Halaman {{ $noun }}">
            <span class="text-body-secondary">
                Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }} dari
                {{ $paginator->total() }} {{ $noun }}
            </span>

            <ul class="pagination dt-pager mb-0">
                {{-- Sebelumnya --}}
                <li @class(['page-item', 'dt-pager-nav', 'disabled' => $paginator->onFirstPage()])>
                    @if ($paginator->onFirstPage())
                        <span class="page-link" aria-disabled="true">
                            <i data-feather="chevron-left"></i> Sebelumnya
                        </span>
                    @else
                        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                            <i data-feather="chevron-left"></i> Sebelumnya
                        </a>
                    @endif
                </li>

                {{-- Nomor halaman dan titik-titik --}}
                @foreach (DataTable::pages($paginator, $side) as $page)
                    @if ($page === '…')
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                    @elseif ($page === $paginator->currentPage())
                        <li class="page-item active"><span class="page-link" aria-current="page">{{ $page }}</span></li>
                    @else
                        <li class="page-item"><a class="page-link" href="{{ $paginator->url($page) }}">{{ $page }}</a></li>
                    @endif
                @endforeach

                {{-- Berikutnya --}}
                <li @class(['page-item', 'dt-pager-nav', 'disabled' => ! $paginator->hasMorePages()])>
                    @if ($paginator->hasMorePages())
                        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">
                            Berikutnya <i data-feather="chevron-right"></i>
                        </a>
                    @else
                        <span class="page-link" aria-disabled="true">
                            Berikutnya <i data-feather="chevron-right"></i>
                        </span>
                    @endif
                </li>
            </ul>
        </nav>
    @endif
</div>