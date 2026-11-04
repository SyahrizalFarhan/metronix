// Dialog konfirmasi bersama. <dialog id="confirm-dialog"> dipasang sekali di layouts/app.blade.php.
// Pakai pada form: <form x-data x-confirm="@js(['title' => '...', 'message' => '...'])"> (confirmLabel opsional)
document.addEventListener('alpine:init', () => {
    Alpine.store('confirm', {
        title: '',
        message: '',
        confirmLabel: 'Hapus',
        onConfirm: null,

        ask({ title, message, confirmLabel = 'Hapus' }, onConfirm) {
            Object.assign(this, { title, message, confirmLabel, onConfirm });
            document.getElementById('confirm-dialog').showModal();
        },

        accept() {
            const action = this.onConfirm;
            this.close();
            action?.();
        },

        close() {
            document.getElementById('confirm-dialog').close();
            this.onConfirm = null;
        },
    });

    Alpine.directive('confirm', (el, { expression }, { evaluate, cleanup }) => {
        const onSubmit = (event) => {
            event.preventDefault();
            Alpine.store('confirm').ask(evaluate(expression), () => el.submit());
        };

        el.addEventListener('submit', onSubmit);
        cleanup(() => el.removeEventListener('submit', onSubmit));
    });
});