const MOBILE_QUERY = '(max-width: 820px)';
const STORAGE_KEY = 'sidebar.collapsed';

// localStorage bisa melempar error (mode privat / penyimpanan diblokir)
const readCollapsed = () => {
  try { return localStorage.getItem(STORAGE_KEY) === '1'; } catch (e) { return false; }
};
const saveCollapsed = (value) => {
  try { localStorage.setItem(STORAGE_KEY, value ? '1' : '0'); } catch (e) { /* abaikan */ }
};

document.addEventListener('alpine:init', () => {
  Alpine.data('sidebar', () => ({
    collapsed: readCollapsed(),
    mobileOpen: false,

    init() {
      // Tutup drawer bila layar melebar melewati breakpoint
      window.matchMedia(MOBILE_QUERY).addEventListener('change', (e) => {
        if (!e.matches) this.mobileOpen = false;
      });
    },

    toggle() {
      // <= 820px: sidebar berperan sebagai drawer
      if (window.matchMedia(MOBILE_QUERY).matches) {
        this.mobileOpen = !this.mobileOpen;
      } else {
        this.collapsed = !this.collapsed;
        saveCollapsed(this.collapsed);
      }
    },

    openMobile() {
      this.mobileOpen = true;
    },

    closeMobile() {
      this.mobileOpen = false;
    },
  }));
});