const landing = document.querySelector('.po-landing');

if (landing) {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealItems = [...landing.querySelectorAll('.po-reveal')];

  if (!reducedMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

    revealItems.forEach((item) => revealObserver.observe(item));
    landing.classList.add('po-motion-ready');
  } else {
    revealItems.forEach((item) => item.classList.add('is-visible'));
  }

  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  if (finePointer && !reducedMotion) {
    landing.querySelectorAll('[data-tilt]').forEach((card) => {
      card.addEventListener('pointermove', (event) => {
        const bounds = card.getBoundingClientRect();
        const x = (event.clientX - bounds.left) / bounds.width;
        const y = (event.clientY - bounds.top) / bounds.height;
        card.style.setProperty('--tilt-x', `${((0.5 - y) * 5).toFixed(2)}deg`);
        card.style.setProperty('--tilt-y', `${((x - 0.5) * 7).toFixed(2)}deg`);
        card.classList.add('is-tilting');
      }, { passive: true });

      const resetTilt = () => {
        card.style.setProperty('--tilt-x', '0deg');
        card.style.setProperty('--tilt-y', '0deg');
        card.classList.remove('is-tilting');
      };

      card.addEventListener('pointerleave', resetTilt, { passive: true });
      card.addEventListener('blur', resetTilt, true);
    });
  }

  landing.querySelectorAll('.po-mobile-nav nav a').forEach((link) => {
    link.addEventListener('click', () => link.closest('details')?.removeAttribute('open'));
  });
}
