// Pakai: <div x-data="selectAll"> ... <input type="checkbox" @change="toggle($event.target.checked)"> ...
// Mencentang atau melepas semua kotak centang di dalam <tbody>.
document.addEventListener('alpine:init', () => {
    Alpine.data('selectAll', () => ({
        toggle(checked) {
            this.$root.querySelectorAll('tbody input[type="checkbox"]').forEach((box) => (box.checked = checked));
        },
    }));
});