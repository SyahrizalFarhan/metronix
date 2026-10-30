/*
 * Navigation (topbar): state Alpine untuk dropdown, jam WIB, dan pintasan pencarian.
 * Tema: store `theme` (theme.js). Menu mobile: `mobileOpen` milik sidebar.js.
 * Dipakai di Blade sebagai x-data="navigation".
 */
document.addEventListener('alpine:init', () => {
    const formatter = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta',
    });

    Alpine.data('navigation', () => ({
        dd: null,               // dropdown yang terbuka: 'notif' | 'prof' | null
        clock: '--:--',
        timer: null,

        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 15000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        tick() {
            this.clock = formatter.format(new Date()).replace('.', ':');
        },

        toggleMenu(name) {
            this.dd = this.dd === name ? null : name;
        },

        /** Tanpa argumen menutup dropdown apa pun; dengan nama hanya menutup dropdown itu. */
        closeMenu(name) {
            if (!name || this.dd === name) this.dd = null;
        },

        /** Ctrl+K (Windows/Linux) atau Cmd+K (Mac) memfokuskan pencarian. */
        shortcut(event) {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.$refs.search.focus();
            }
        },
    }));
});