/*
 * Navigation (topbar) Metronik: state Alpine untuk dropdown dan jam WIB.
 * Tema dikelola oleh $store.theme (layout/theme.js), bukan di sini.
 *
 * Daftarkan di resources/js/app.js: import './layout/navigation'
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('navigation', () => ({
        dd: null,          // dropdown aktif: 'notif' | 'prof' | null
        clock: '--:--',
        timer: null,

        // Dipanggil otomatis oleh Alpine: jangan tambahkan x-init="init()" di Blade
        init() {
            this.tick();
            this.schedule();
        },

        destroy() {
            clearTimeout(this.timer);
        },

        // Perbarui tepat saat menit berganti, bukan polling
        schedule() {
            const wait = 60000 - (Date.now() % 60000) + 50;
            this.timer = setTimeout(() => {
                this.tick();
                this.schedule();
            }, wait);
        },

        tick() {
            this.clock = new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta',
            }).format(new Date()).replace('.', ':');
        },
    }));
});