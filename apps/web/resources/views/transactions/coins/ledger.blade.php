@use('App\Support\Rupiah')

{{--
    Buku kas satu dompet (tunai atau recehan).
    Variabel: $entries (paginator dari LedgerTable), $filters, $label, $resetRoute, $emptyText.
    Baris pemindahan uang (kind = transfer) hanya bisa dihapus; baris lain adalah transaksi biasa.
--}}
@php $hasFilter = filled(array_filter($filters)); @endphp

<x-data-table :paginator="$entries" noun="catatan" :label="$label">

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
                @if ($e['kind'] === 'transfer')
                    <form method="POST" action="{{ route('wallet.transfers.destroy', $e['id']) }}" class="d-inline"
                        x-data x-confirm="@js(['title' => 'Hapus setoran?', 'message' => 'Setoran ' . Rupiah::format(max($e['in'], $e['out'])) . ' akan dihapus dan uangnya kembali ke dompet asal.'])">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-icon text-danger" aria-label="Hapus setoran">
                            <i data-feather="trash-2"></i>
                        </button>
                    </form>
                @else
                    <a href="{{ route('transactions.edit', $e['id']) }}" class="btn btn-icon"
                        aria-label="Ubah {{ $e['title'] }}"><i data-feather="edit"></i></a>

                    <form method="POST" action="{{ route('transactions.destroy', $e['id']) }}" class="d-inline"
                        x-data x-confirm="@js(['title' => 'Hapus transaksi?', 'message' => "Transaksi {$e['title']} akan dihapus. Datanya tetap tersimpan di database."])">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-icon text-danger"
                            aria-label="Hapus {{ $e['title'] }}"><i data-feather="trash-2"></i></button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach

    <x-slot:empty>
        {{ $hasFilter ? 'Tidak ada catatan yang cocok dengan filter.' : $emptyText }}
        @if ($hasFilter)
            <a href="{{ route($resetRoute) }}" class="link-primary">Reset filter</a>
        @endif
    </x-slot:empty>
</x-data-table>