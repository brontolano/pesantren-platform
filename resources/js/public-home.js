import '../css/public-home.css';

const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('#mobile-nav');

if (menu && nav) {
    const close = () => {
        nav.hidden = true;
        menu.setAttribute('aria-expanded', 'false');
        menu.setAttribute('aria-label', 'Buka navigasi');
    };

    menu.addEventListener('click', () => {
        const open = nav.hidden;
        nav.hidden = !open;
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
        if (open) nav.querySelector('a')?.focus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !nav.hidden) {
            close();
            menu.focus();
        }
    });

    nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
}
