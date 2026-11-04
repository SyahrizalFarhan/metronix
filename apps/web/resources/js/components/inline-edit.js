// Pakai pada <tr x-data="inlineEdit">: mengganti tampilan teks dengan isian di baris yang sama.
// Syarat: ada <form x-ref="form"> di dalam baris, dan tombol Simpan memakai <x-form.submit> (membaca `loading`).
document.addEventListener('alpine:init', () => {
    Alpine.data('inlineEdit', () => ({
        editing: false,
        loading: false,

        start() {
            this.editing = true;
        },

        cancel() {
            this.editing = false;
            this.$refs.form.reset(); // kembalikan isian ke nilai awal
        },
    }));
});