document.addEventListener('alpine:init', () => {
  Alpine.data('sidebar', () => ({
    collapsed: localStorage.getItem('sidebar.collapsed') === '1',
    mobileOpen: false,

    toggle() {
      // <= 820px: sidebar berperan sebagai drawer
      if (window.matchMedia('(max-width: 820px)').matches) {
        this.mobileOpen = !this.mobileOpen;
      } else {
        this.collapsed = !this.collapsed;
        localStorage.setItem('sidebar.collapsed', this.collapsed ? '1' : '0');
      }
    },

    closeMobile() {
      this.mobileOpen = false;
    },
  }));
});