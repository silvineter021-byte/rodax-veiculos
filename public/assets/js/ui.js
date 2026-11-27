(() => {
  const root = document.documentElement, system = matchMedia('(prefers-color-scheme: dark)');
  let chosen = false;
  try { chosen = ['light', 'dark'].includes(localStorage.getItem('rodax-theme')); } catch (_) {}
  function apply(theme) {
    root.dataset.theme = theme;
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      button.setAttribute('aria-pressed', String(theme === 'dark'));
      button.setAttribute('aria-label', theme === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro');
    });
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', theme === 'dark' ? '#142440' : '#0A1F44');
  }
  apply(root.dataset.theme || (system.matches ? 'dark' : 'light'));
  document.querySelectorAll('[data-theme-toggle]').forEach(button => button.addEventListener('click', () => {
    chosen = true;
    apply(root.dataset.theme === 'dark' ? 'light' : 'dark');
    try { localStorage.setItem('rodax-theme', root.dataset.theme); } catch (_) {}
  }));
  system.addEventListener('change', event => { if (!chosen) apply(event.matches ? 'dark' : 'light'); });
  const drawer = document.querySelector('#site-drawer'), opener = document.querySelector('[data-menu-open]');
  opener?.addEventListener('click', () => { drawer.showModal(); opener.setAttribute('aria-expanded', 'true'); document.body.classList.add('drawer-open'); });
  document.querySelector('[data-menu-close]')?.addEventListener('click', () => drawer.close());
  drawer?.addEventListener('click', event => { if (event.target === drawer && event.clientX < drawer.getBoundingClientRect().left) drawer.close(); });
  drawer?.addEventListener('close', () => { document.body.classList.remove('drawer-open'); opener.setAttribute('aria-expanded', 'false'); opener.focus(); });
  document.querySelectorAll('[data-home-search]').forEach(form => form.addEventListener('input', () => {
    form.querySelector('[data-offer-count]').textContent = 'Ver ofertas';
  }));
})();
