(() => {
  const header = document.querySelector('[data-site-header]');
  if (!header) return;
  const nav = header.querySelector('#header-navigation');
  const menuButton = header.querySelector('.header-menu-toggle');
  const desktop = window.matchMedia('(min-width: 1024px)');
  const toggles = [...header.querySelectorAll('.submenu-toggle')];
  const setSubmenu = (button, open) => {
    const list = document.getElementById(button.getAttribute('aria-controls'));
    if (!list) return;
    button.setAttribute('aria-expanded', String(open));
    button.parentElement.classList.toggle('is-open', open);
    list.hidden = !open;
  };
  const closeSubmenus = (except) => toggles.forEach(button => {
    if (button !== except) setSubmenu(button, false);
  });
  const setMenu = (open, restoreFocus = false) => {
    menuButton.setAttribute('aria-expanded', String(open));
    nav.hidden = !desktop.matches && !open;
    if (!open) closeSubmenus();
    if (restoreFocus) menuButton.focus();
  };
  header.classList.add('is-enhanced');
  menuButton.hidden = false;
  setMenu(false);
  menuButton.addEventListener('click', () => setMenu(menuButton.getAttribute('aria-expanded') !== 'true'));
  toggles.forEach(button => {
    setSubmenu(button, false);
    button.addEventListener('click', () => {
      const open = button.getAttribute('aria-expanded') !== 'true';
      closeSubmenus(button);
      setSubmenu(button, open);
    });
    button.addEventListener('keydown', event => {
      if (event.key !== 'ArrowDown') return;
      event.preventDefault();
      closeSubmenus(button);
      setSubmenu(button, true);
      document.getElementById(button.getAttribute('aria-controls'))?.querySelector('a')?.focus();
    });
    const item = button.parentElement;
    item.addEventListener('pointerenter', event => {
      if (!desktop.matches || event.pointerType !== 'mouse') return;
      closeSubmenus(button);
      setSubmenu(button, true);
    });
    item.addEventListener('pointerleave', () => {
      if (desktop.matches && !item.contains(document.activeElement)) setSubmenu(button, false);
    });
    item.addEventListener('focusout', event => {
      if (!item.contains(event.relatedTarget)) setSubmenu(button, false);
    });
  });
  header.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const open = toggles.find(button => button.getAttribute('aria-expanded') === 'true' && button.parentElement.contains(event.target));
    if (open) { setSubmenu(open, false); open.focus(); }
    else if (!desktop.matches && !nav.hidden) setMenu(false, true);
  });
  header.addEventListener('click', event => {
    if (!desktop.matches && event.target.closest('a')) setMenu(false, true);
  });
  document.addEventListener('click', event => {
    if (header.contains(event.target)) return;
    const focused = toggles.find(button => button.parentElement.contains(document.activeElement));
    const focusInNav = nav.contains(document.activeElement);
    closeSubmenus();
    if (!desktop.matches) setMenu(false, focusInNav);
    else if (focused) focused.focus();
  });
  const reset = () => setMenu(false);
  if (desktop.addEventListener) desktop.addEventListener('change', reset);
  else desktop.addListener(reset);
})();
