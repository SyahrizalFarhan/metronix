{{--
    Footer tabel: keterangan + tombol halaman.
    Pemakaian : <x-pager :paginator="$transactions" noun="transaksi" />
    Page Length ada di toolbar (<x-page-length>).
--}}
@props(['paginator', 'noun' => 'data'])

@if ($paginator->total() > 0)
    <nav {{ $attributes->class(['d-flex', 'flex-wrap', 'align-items-center', 'justify-content-between', 'gap-12', 'px-4', 'py-3', 'border-top']) }}
         aria-label="Halaman {{ $noun }}">
        <span class="text-body-secondary">
            Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $noun }}
        </span>

        <div class="d-flex gap-2">
            @if ($paginator->onFirstPage())
                <button type="button" class="btn btn-outline-secondary" disabled>Sebelumnya</button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-outline-secondary">Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-outline-secondary">Berikutnya</a>
            @else
                <button type="button" class="btn btn-outline-secondary" disabled>Berikutnya</button>
            @endif
        </div>
    </nav>
@endif