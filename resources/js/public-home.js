import '../css/public-home.css';

const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('#mobile-nav');

const hero = document.querySelector('[data-hero]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (hero && !reduceMotion) {
    const visual = hero.querySelector('[data-hero-visual]');
    hero.addEventListener('pointermove', (event) => {
        const rect = hero.getBoundingClientRect();
        hero.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
        hero.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
        if (!visual || event.pointerType === 'touch') return;
        const x = (event.clientX - rect.left) / rect.width - 0.5;
        const y = (event.clientY - rect.top) / rect.height - 0.5;
        visual.querySelectorAll('[data-parallax]').forEach((layer) => {
            layer.style.transform = `translate3d(${x * Number(layer.dataset.parallax)}px, ${y * Number(layer.dataset.parallax)}px, 0)`;
        });
    });
    hero.addEventListener('pointerleave', () => {
        visual?.querySelectorAll('[data-parallax]').forEach((layer) => { layer.style.transform = ''; });
    });
}

const process = document.querySelector('[data-process]');
const processLine = process?.querySelector('.process-line span');
if (process && processLine && !reduceMotion) {
    const updateProcess = () => {
        const rect = process.getBoundingClientRect();
        const progress = Math.min(1, Math.max(0, (window.innerHeight * 0.72 - rect.top) / rect.height));
        if (window.innerWidth <= 520) processLine.style.height = `${progress * 100}%`;
        else processLine.style.width = `${progress * 100}%`;
    };
    window.addEventListener('scroll', updateProcess, { passive: true });
    window.addEventListener('resize', updateProcess);
    updateProcess();
}

document.querySelectorAll('[data-tilt]').forEach((card) => {
    card.addEventListener('pointermove', (event) => {
        if (reduceMotion || event.pointerType === 'touch') return;
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mouse-x', `${event.clientX - rect.left}px`);
        card.style.setProperty('--mouse-y', `${event.clientY - rect.top}px`);
    });
});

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
