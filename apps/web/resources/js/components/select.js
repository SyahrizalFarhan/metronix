import TomSelect from 'tom-select';

// Pakai: <select x-select> atau <select x-select="{ maxOptions: 50 }">. Harus di dalam elemen ber-x-data.
// Mengubah <select> menjadi pilihan yang bisa dicari. Event "change" asli tetap dikirim,
// jadi <form x-data="autoSubmit"> dan validasi Laravel tetap bekerja.
document.addEventListener('alpine:init', () => {
    Alpine.directive('select', (el, { expression }, { evaluate, cleanup }) => {
        const options = expression ? evaluate(expression) : {};

        // Tom Select menyalin kelas <select> ke pembungkusnya. Lepas "form-select" supaya hanya
        // .ts-control yang menggambar kotak (lihat components/select.css).
        el.classList.remove('form-select');

        const instance = new TomSelect(el, {
            plugins: ['dropdown_input'], // kotak cari di dalam daftar: kontrol tidak berubah ukuran saat dibuka
            allowEmptyOption: true,      // opsi value="" ("Semua kategori") tetap bisa dipilih
            dropdownParent: 'body',      // daftar tidak terpotong oleh kartu
            maxOptions: null,
            ...options,
        });

        cleanup(() => instance.destroy());
    });
});