/*
 * Store tema: palet warna + mode (light | dark | system).
 *   $store.theme.set({ palette: 'tosca' })     $store.theme.set({ mode: 'dark' })
 *   $store.theme.reset()                       $store.theme.color('chart')   // untuk grafik
 * Tema langsung diterapkan saat file ini dimuat (tanpa menunggu Alpine), jadi
 * tidak perlu skrip inline di layout. Event window "theme:changed" dikirim tiap perubahan.
 */
const KEY = 'mtk-theme';
const DEFAULT = { palette: 'biru', mode: 'system' };
const MODES = ['light', 'dark', 'system'];
const root = document.documentElement;
const media = matchMedia('(prefers-color-scheme: dark)');

const isPalette = (v) => /^[a-z]+$/.test(v);

function load() {
    try {
        const s = JSON.parse(localStorage.getItem(KEY)) || {};
        return {
            palette: isPalette(s.palette) ? s.palette : DEFAULT.palette,
            mode: MODES.includes(s.mode) ? s.mode : DEFAULT.mode,
        };
    } catch (e) {
        return { ...DEFAULT };
    }
}

/** Pasang atribut di <html>; mengembalikan mode yang benar-benar tampil. */
function render({ palette, mode }) {
    const resolved = mode === 'system' ? (media.matches ? 'dark' : 'light') : mode;
    root.dataset.palette = palette;
    root.setAttribute('data-bs-theme', resolved);
    return resolved;
}

const initial = load();
render(initial);                                  // jalan segera saat modul dimuat

document.addEventListener('alpine:init', () => {
    Alpine.store('theme', {
        ...initial,
        resolved: root.getAttribute('data-bs-theme'),

        init() {
            media.addEventListener('change', () => this.mode === 'system' && this.apply());
        },

        set(next) {
            if (next.mode && !MODES.includes(next.mode)) return;
            if (next.palette && !isPalette(next.palette)) return;

            Object.assign(this, next);
            this.apply();
            try {
                localStorage.setItem(KEY, JSON.stringify({ palette: this.palette, mode: this.mode }));
            } catch (e) { /* mode privat: tema tetap berlaku di sesi ini */ }
        },

        reset() {
            this.set(DEFAULT);
        },

        color(token = 'primary') {
            return getComputedStyle(root).getPropertyValue(`--mtk-${token}`).trim();
        },

        apply() {
            this.resolved = render(this);
            window.dispatchEvent(new CustomEvent('theme:changed', {
                detail: { palette: this.palette, mode: this.mode, resolved: this.resolved },
            }));
        },
    });
});