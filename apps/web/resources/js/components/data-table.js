// Pakai pada <div x-data="dataTable">: mengubah <th data-sort="kolom"> menjadi tautan urut dengan ikon Feather.
// Sort diproses di server lewat App\Support\DataTable; skrip ini hanya membuat tautan dan ikonnya.
document.addEventListener('alpine:init', () => {
    Alpine.data('dataTable', () => ({
        init() {
            const params = new URLSearchParams(location.search);
            const sort = params.get('sort');
            const dir = params.get('dir') === 'desc' ? 'desc' : 'asc';

            this.$el.querySelectorAll('th[data-sort]').forEach((th) => {
                const column = th.dataset.sort;
                const active = sort === column;

                const next = new URL(location.href);
                next.searchParams.set('sort', column);
                next.searchParams.set('dir', active && dir === 'asc' ? 'desc' : 'asc');
                next.searchParams.delete('page'); // ganti urutan = kembali ke halaman 1

                const link = document.createElement('a');
                link.href = next.toString();
                link.className = 'text-reset text-decoration-none d-inline-flex align-items-center gap-1';
                while (th.firstChild) link.appendChild(th.firstChild);

                // Dua ikon Feather berdampingan; yang sesuai arah urutan ditandai class "on"
                const icon = document.createElement('span');
                icon.className = 'dt-sort';
                icon.setAttribute('aria-hidden', 'true');
                icon.innerHTML =
                    `<i data-feather="arrow-up" class="${active && dir === 'asc' ? 'on' : ''}"></i>` +
                    `<i data-feather="arrow-down" class="${active && dir === 'desc' ? 'on' : ''}"></i>`;
                link.appendChild(icon);

                th.appendChild(link);
                th.setAttribute('scope', 'col');
                if (active) th.setAttribute('aria-sort', dir === 'asc' ? 'ascending' : 'descending');
            });

            // Ubah <i data-feather> yang baru dibuat menjadi SVG (feather dimuat setelah komponen ini diinisialisasi)
            this.$nextTick(() => window.feather?.replace());
        },
    }));
});