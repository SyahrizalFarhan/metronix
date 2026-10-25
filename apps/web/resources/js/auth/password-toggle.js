import feather from 'feather-icons';

const ICON_ATTRS = { width: 18, height: 18, 'aria-hidden': 'true' };

document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('password');
    const button = document.getElementById('togglePassword');

    if (!input || !button) {
        return;
    }

    const render = (visible) => {
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.innerHTML = feather.icons[visible ? 'eye-off' : 'eye'].toSvg(ICON_ATTRS);
    };

    render(false);

    button.addEventListener('click', () => {
        render(input.type === 'password');
    });
});