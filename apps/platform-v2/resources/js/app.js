const mobileDrawer = document.querySelector('[data-mobile-drawer]');
const homeThemeToggle = document.querySelector('[data-theme-toggle]');
const homeThemeLabel = document.querySelector('[data-theme-label]');
const homeRoot = document.documentElement;

const setHomeTheme = (theme) => {
  const isNight = theme === 'tahajud';
  homeRoot.dataset.theme = isNight ? 'tahajud' : 'dhuha';
  homeThemeToggle?.setAttribute('aria-pressed', String(isNight));
  homeThemeToggle?.setAttribute('aria-label', isNight ? 'Ganti ke tema Dhuha' : 'Ganti ke tema Tahajud');
  if (homeThemeLabel) homeThemeLabel.textContent = isNight ? 'Tahajud' : 'Dhuha';
  document.querySelector('meta[name="theme-color"]')?.setAttribute('content', isNight ? '#0f1215' : '#f6f2e9');
  try { window.localStorage.setItem('po-home-theme', isNight ? 'tahajud' : 'dhuha'); } catch (_) {}
};

if (homeThemeToggle) setHomeTheme(homeRoot.dataset.theme === 'tahajud' ? 'tahajud' : 'dhuha');
homeThemeToggle?.addEventListener('click', () => {
  setHomeTheme(homeRoot.dataset.theme === 'tahajud' ? 'dhuha' : 'tahajud');
});

document.querySelectorAll('.platform-home__mobile-menu nav a').forEach((link) => {
  link.addEventListener('click', () => { link.closest('details')?.removeAttribute('open'); });
});

const drawerToggle = document.querySelector('[data-drawer-toggle]');
const drawerPanel = mobileDrawer?.querySelector('[role="dialog"]');
const shellBackground = [...(document.querySelector('[data-app-shell]')?.querySelectorAll(':scope > .pu-shell__sidebar, :scope > .pu-shell__workspace') ?? [])];
let previousBackgroundInertState = [];
const drawerFocusables = () => [...(drawerPanel?.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])') ?? [])]
  .filter((element) => !element.hidden && element.getAttribute('aria-hidden') !== 'true');

const setShellBackgroundInert = (inert) => {
  if (inert) {
    previousBackgroundInertState = shellBackground.map((element) => [element, element.inert]);
    shellBackground.forEach((element) => { element.inert = true; });
    return;
  }
  previousBackgroundInertState.forEach(([element, wasInert]) => { element.inert = wasInert; });
  previousBackgroundInertState = [];
};

const closeDrawer = (restoreFocus = true) => {
  if (!mobileDrawer || mobileDrawer.hidden) return;
  mobileDrawer.hidden = true;
  drawerToggle?.setAttribute('aria-expanded', 'false');
  document.documentElement.classList.remove('pu-drawer-open');
  setShellBackgroundInert(false);
  if (restoreFocus) drawerToggle?.focus({ preventScroll: true });
};

drawerToggle?.addEventListener('click', () => {
  if (!mobileDrawer || !drawerPanel) return;
  mobileDrawer.hidden = false;
  drawerToggle.setAttribute('aria-expanded', 'true');
  document.documentElement.classList.add('pu-drawer-open');
  setShellBackgroundInert(true);
  (drawerFocusables()[0] ?? drawerPanel).focus({ preventScroll: true });
});

mobileDrawer?.addEventListener('click', (event) => {
  if (event.target.closest('[data-drawer-close]')) closeDrawer();
});

document.addEventListener('keydown', (event) => {
  if (!mobileDrawer || mobileDrawer.hidden) return;
  if (event.key === 'Escape') {
    event.preventDefault();
    closeDrawer();
    return;
  }
  if (event.key !== 'Tab') return;
  const focusables = drawerFocusables();
  if (!focusables.length) {
    event.preventDefault();
    drawerPanel?.focus();
    return;
  }
  const first = focusables[0];
  const last = focusables[focusables.length - 1];
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
});

const platformLoginForm = document.querySelector('[data-platform-login]');
const platformLoginSubmit = platformLoginForm?.querySelector('[data-login-submit]');
const platformLoginLabel = platformLoginSubmit?.querySelector('[data-login-label]');
const platformLoginStatus = platformLoginForm?.querySelector('[data-login-status]');

const resetPlatformLogin = () => {
  if (!platformLoginSubmit || !platformLoginLabel) return;
  platformLoginSubmit.disabled = false;
  platformLoginSubmit.removeAttribute('aria-busy');
  platformLoginLabel.textContent = 'Masuk';
  if (platformLoginStatus) platformLoginStatus.textContent = '';
};

platformLoginForm?.addEventListener('submit', () => {
  if (!platformLoginSubmit || !platformLoginLabel) return;
  platformLoginSubmit.disabled = true;
  platformLoginSubmit.setAttribute('aria-busy', 'true');
  platformLoginLabel.textContent = 'Memeriksa akses…';
  if (platformLoginStatus) platformLoginStatus.textContent = 'Memeriksa akses operator.';
});

window.addEventListener('pageshow', (event) => {
  if (event.persisted) resetPlatformLogin();
});

window.matchMedia('(min-width: 48.001rem)').addEventListener('change', (event) => {
  if (!event.matches || !mobileDrawer || mobileDrawer.hidden) return;
  closeDrawer(false);
  document.querySelector('.pu-shell__sidebar a[href], .pu-shell__sidebar button:not([disabled])')?.focus({ preventScroll: true });
});

document.querySelectorAll('[data-onboarding-wizard]').forEach((form) => {
  const panels = [...form.querySelectorAll('[data-wizard-panel]')];
  const indicators = [...document.querySelectorAll('[data-wizard-indicator]')];
  const previous = form.querySelector('[data-wizard-previous]');
  const next = form.querySelector('[data-wizard-next]');
  const submit = form.querySelector('[data-wizard-submit]');
  if (!panels.length || !previous || !next || !submit) return;

  let current = Math.min(panels.length, Math.max(1, Number(form.dataset.errorStep) || 1));
  const typeLabels = {
    pesantren: 'Pesantren',
    yayasan: 'Yayasan',
    organisasi_islam: 'Organisasi Islam',
    majelis_taklim: 'Majelis taklim',
  };

  const updateReview = () => {
    for (const field of ['name', 'official_name', 'organization_type', 'contact_name', 'contact_email', 'contact_phone', 'primary_address', 'canonical_domain', 'public_domain', 'first_admin_email']) {
      const output = form.querySelector(`[data-review="${field}"]`);
      const input = form.elements.namedItem(field);
      if (!output || !input) continue;
      const value = input.value.trim();
      output.textContent = field === 'organization_type'
        ? (typeLabels[value] ?? 'Belum dipilih')
        : (value || (['official_name', 'contact_name', 'contact_email', 'contact_phone', 'primary_address', 'public_domain'].includes(field) ? 'Tidak diisi' : 'Belum diisi'));
    }
  };

  const show = (step, moveFocus = false) => {
    current = step;
    panels.forEach((panel) => { panel.hidden = Number(panel.dataset.wizardPanel) !== current; });
    indicators.forEach((indicator) => {
      if (Number(indicator.dataset.wizardIndicator) === current) indicator.setAttribute('aria-current', 'step');
      else indicator.removeAttribute('aria-current');
    });
    previous.hidden = current === 1;
    next.hidden = current === panels.length;
    submit.hidden = current !== panels.length;
    if (moveFocus) panels[current - 1].focus();
  };

  const invalidField = (panel) => [...panel.querySelectorAll('input, select, textarea')].find((field) => !field.checkValidity());
  const validatePanel = (panel) => {
    const invalid = invalidField(panel);
    if (!invalid) return true;
    invalid.reportValidity();
    invalid.focus();
    return false;
  };

  next.addEventListener('click', () => {
    if (!validatePanel(panels[current - 1])) return;
    updateReview();
    show(Math.min(panels.length, current + 1), true);
  });
  previous.addEventListener('click', () => show(Math.max(1, current - 1), true));
  form.addEventListener('input', updateReview);
  form.addEventListener('change', updateReview);
  form.addEventListener('submit', (event) => {
    for (let index = 0; index < panels.length; index++) {
      const invalid = invalidField(panels[index]);
      if (!invalid) continue;
      event.preventDefault();
      show(index + 1, true);
      invalid?.reportValidity();
      invalid?.focus();
      return;
    }
  });

  updateReview();
  show(current);
});
