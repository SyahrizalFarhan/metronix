// Pakai pada <form x-data="autoSubmit">: kirim otomatis saat radio/select berubah
// (bukan saat mengetik di kolom cari).
document.addEventListener('alpine:init', () => {
    Alpine.data('autoSubmit', () => ({
        init() {
            this.$el.addEventListener('change', (event) => {
                // Abaikan kolom cari dan isian internal pustaka (tanpa name)
                if (!event.target.name || event.target.type === 'search') return;
                this.$el.requestSubmit();
            });
        },
    }));
});