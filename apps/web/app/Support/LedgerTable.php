<?php // app/Support/LedgerTable.php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Buku kas (satu dompet) sebagai tabel: pencarian, filter masuk/keluar, terbaru di atas, paginasi. */
final class LedgerTable
{
    /**
     * Saldo tiap baris sudah dihitung menurut urutan tanggal, jadi tetap benar saat difilter.
     *
     * @return array{0: LengthAwarePaginator, 1: array{q: string, flow: string}}
     */
    public static function make(Collection $ledger, Request $request): array
    {
        $filters = [
            'q' => $request->string('q')->trim()->limit(100, '')->toString(),
            'flow' => in_array($request->query('flow'), ['in', 'out'], true) ? $request->query('flow') : '',
        ];

        $rows = $ledger->reverse()->values()
            ->when($filters['q'] !== '', function ($rows) use ($filters) {
                $needle = Str::lower($filters['q']);

                return $rows->filter(fn (array $e) => Str::contains(Str::lower($e['title'].' '.$e['category']), $needle));
            })
            ->when($filters['flow'] === 'in', fn ($rows) => $rows->where('in', '>', 0))
            ->when($filters['flow'] === 'out', fn ($rows) => $rows->where('out', '>', 0))
            ->values();

        $perPage = DataTable::pageLength($request);
        $page = Paginator::resolveCurrentPage();

        $entries = (new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        ))->withQueryString();

        return [$entries, $filters];
    }
}