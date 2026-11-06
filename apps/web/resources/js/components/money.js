// Pakai: <input x-money> (di dalam elemen ber-x-data). Menampilkan angka dengan pemisah ribuan
// ("1.500.000") saat mengetik, tetapi yang terkirim ke server tetap angka murni ("1500000").
// Pilihan: x-money="{ maxDigits: 9 }" (bawaan 12 digit).
document.addEventListener('alpine:init', () => {
    Alpine.directive('money', (el, { expression }, { evaluate, cleanup }) => {
        const maxDigits = (expression ? evaluate(expression) : {}).maxDigits ?? 12;

        // Kolom yang terlihat hanya untuk tampilan; angka murni dikirim lewat input tersembunyi bernama sama
        const fieldName = el.name;
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = fieldName;
        el.removeAttribute('name');
        el.after(hidden);

        const format = () => {
            // Hitung berapa digit di kiri kursor, supaya kursor bisa dikembalikan setelah diformat
            const caret = el.selectionStart ?? el.value.length;
            const digitsBeforeCaret = el.value.slice(0, caret).replace(/\D/g, '').length;

            const digits = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, maxDigits);

            el.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            hidden.value = digits;

            if (document.activeElement === el) {
                let position = 0;
                let seen = 0;
                while (position < el.value.length && seen < digitsBeforeCaret) {
                    if (/\d/.test(el.value[position])) seen++;
                    position++;
                }
                el.setSelectionRange(position, position);
            }
        };

        // Tempel: buang desimal di akhir ("45000.00" atau "45.000,00") agar tidak terbaca 100 kali lebih besar
        const onPaste = (event) => {
            event.preventDefault();
            const text = (event.clipboardData || window.clipboardData).getData('text').replace(/[.,]\d{1,2}\s*$/, '');
            el.setRangeText(text, el.selectionStart, el.selectionEnd, 'end');
            format();
        };

        // Setelah form di-reset, tampilan dan nilai murni disamakan lagi dengan nilai awal
        const onReset = () => setTimeout(format);

        el.addEventListener('input', format);
        el.addEventListener('paste', onPaste);
        el.form?.addEventListener('reset', onReset);

        format(); // nilai awal: old(...) atau data yang sedang diubah, yang dikirim server sebagai angka murni

        cleanup(() => {
            el.removeEventListener('input', format);
            el.removeEventListener('paste', onPaste);
            el.form?.removeEventListener('reset', onReset);
            el.name = fieldName;
            hidden.remove();
        });
    });
});