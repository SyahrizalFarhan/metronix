/*
 * Navigation (topbar) Metronik: state Alpine untuk dropdown, tema, dan jam WIB.
 *
 * Pakai di resources/js/app.js, SEBELUM Alpine.start():
 *
 *   import Alpine from 'alpinejs'
 *   import './navigation'
 *   window.Alpine = Alpine
 *   Alpine.start()
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('navigation', () => ({
        dd: null,          // dropdown aktif: 'notif' | 'prof' | null
        mode: 'light',     // light | dark
        clock: '--:--',

        init() {
            this.mode = document.documentElement.getAttribute('data-bs-theme') || 'light';
            this.tick();
            setInterval(() => this.tick(), 15000);
        },

        tick() {
            this.clock = new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta',
            }).format(new Date()).replace('.', ':');
        },

        setMode(m) {
            this.mode = m;
            document.documentElement.setAttribute('data-bs-theme', m);
            try { localStorage.setItem('mtk-theme', JSON.stringify({ mode: m })); } catch (e) {}
        },
    }));
});

// Terapkan tema tersimpan secepat mungkin (kurangi kedipan saat halaman dimuat)
(function () {
    try {
        const s = JSON.parse(localStorage.getItem('mtk-theme'));
        if (s && /^(light|dark)$/.test(s.mode)) {
            document.documentElement.setAttribute('data-bs-theme', s.mode);
        }
    } catch (e) {}
})();