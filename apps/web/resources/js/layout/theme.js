document.addEventListener('alpine:init', () => {
  Alpine.store('theme', {
    current: localStorage.getItem('theme') ?? 'light',

    init() {
      this.apply();
    },

    toggle() {
      this.current = this.current === 'light' ? 'dark' : 'light';
      localStorage.setItem('theme', this.current);
      this.apply();
    },

    apply() {
      document.documentElement.setAttribute('data-bs-theme', this.current);
    },
  });
});