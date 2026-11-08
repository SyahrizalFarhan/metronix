<?php // app/Support/DataTable.php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Sort + Page Length + paginasi untuk semua tabel.
 * Query string: sort, dir (asc|desc), page_length, page.
 */
final class DataTable
{
    public const OPTIONS = [10, 25, 50, 100];
    public const DEFAULT = 10;
    public const LABEL = 'Baris per halaman';

    /**
     * @param  array<int, string>  $sortable  daftar putih kolom yang boleh diurutkan
     * @param  Closure|null  $default  urutan bawaan bila tidak ada sort yang valid
     */
    public static function paginate(Builder $query, Request $request, array $sortable, ?Closure $default = null): LengthAwarePaginator
    {
        $sort = $request->query('sort');

        if (is_string($sort) && in_array($sort, $sortable, true)) {
            $query->orderBy($sort, self::direction($request))->orderBy('id');
        } elseif ($default) {
            $default($query);
        }

        return $query->paginate(self::pageLength($request))->withQueryString();
    }

    /** Arah urutan: desc atau asc (nilai lain menjadi asc). */
    public static function direction(Request $request): string
    {
        return $request->query('dir') === 'desc' ? 'desc' : 'asc';
    }

    /** Jumlah baris per halaman; nilai di luar OPTIONS memakai DEFAULT. */
    public static function pageLength(Request $request): int
    {
        $value = $request->integer('page_length', self::DEFAULT);

        return in_array($value, self::OPTIONS, true) ? $value : self::DEFAULT;
    }

    /**
     * Item nomor halaman untuk pager: angka, atau '…' untuk bagian yang diringkas.
     * Contoh (halaman 5 dari 9, $side 2): [1, '…', 3, 4, 5, 6, 7, '…', 9].
     *
     * @return array<int, int|string>
     */
    public static function pages(LengthAwarePaginator $paginator, int $side = 2): array
    {
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $from = max(1, $current - $side);
        $to = min($last, $current + $side);

        $items = [];

        if ($from > 1) {
            $items[] = 1;
            if ($from > 2) {
                $items[] = '…';
            }
        }

        foreach (range($from, $to) as $page) {
            $items[] = $page;
        }

        if ($to < $last) {
            if ($to < $last - 1) {
                $items[] = '…';
            }
            $items[] = $last;
        }

        return $items;
    }
}