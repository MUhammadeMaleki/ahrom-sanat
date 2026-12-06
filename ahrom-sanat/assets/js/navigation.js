(() => {
  const header = document.querySelector('[data-site-header]');
  const dialog = document.getElementById('header-drawer');
  if (!header || !dialog || typeof dialog.showModal !== 'function') return;
  const nav = header.querySelector('#header-navigation');
  const menuButton = header.querySelector('.header-menu-toggle');
  const closeButton = dialog.querySelector('.header-drawer-close');
  const drawerSlot = dialog.querySelector('[data-drawer-navigation]');
  const desktop = window.matchMedia('(min-width: 1024px)');
  const origin = document.createComment('header-navigation-position');
  nav.before(origin);
  const toggles = [...nav.querySelectorAll('.submenu-toggle')];
  const setSubmenu = (button, open) => {
    const list = document.getElementById(button.getAttribute('aria-controls'));
    if (!list) return;
    button.setAttribute('aria-expanded', String(open));
    button.parentElement.classList.toggle('is-open', open);
    list.hidden = !open;
  };
  const closeSubmenus = except => toggles.forEach(button => {
    if (button !== except) setSubmenu(button, false);
  });
  const finishClose = restoreFocus => {
    menuButton.setAttribute('aria-expanded', 'false');
    document.documentElement.classList.remove('has-nav-drawer');
    nav.hidden = !desktop.matches;
    closeSubmenus();
    if (restoreFocus && !desktop.matches) menuButton.focus({preventScroll: true});
  };
  const setMenu = (open, restoreFocus = false) => {
    if (desktop.matches || !open) {
      if (dialog.open) dialog.close();
      finishClose(restoreFocus);
      return;
    }
    nav.hidden = false;
    menuButton.setAttribute('aria-expanded', 'true');
    document.documentElement.classList.add('has-nav-drawer');
    if (!dialog.open) dialog.showModal();
    closeButton.focus({preventScroll: true});
  };
  const reset = () => {
    setMenu(false);
    if (desktop.matches) origin.after(nav);
    else drawerSlot.append(nav);
    nav.hidden = !desktop.matches;
  };
  header.classList.add('is-enhanced');
  menuButton.hidden = false;
  menuButton.setAttribute('aria-controls', 'header-drawer');
  reset();
  menuButton.addEventListener('click', () => setMenu(!dialog.open));
  closeButton.addEventListener('click', () => setMenu(false, true));
  dialog.addEventListener('close', () => finishClose(true));
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) return;
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) setMenu(false, true);
  });
  const closeFocusedSubmenu = event => {
    const open = toggles.find(button => button.getAttribute('aria-expanded') === 'true' && button.parentElement.contains(document.activeElement));
    if (!open) return false;
    event.preventDefault();
    setSubmenu(open, false);
    open.focus();
    return true;
  };
  dialog.addEventListener('cancel', closeFocusedSubmenu);
  dialog.addEventListener('keydown', event => {
    if (event.key !== 'Tab') return;
    const items = [...dialog.querySelectorAll('button:not([disabled]), a[href], [tabindex="0"]')]
      .filter(el => el.getClientRects().length && !el.closest('[hidden]'));
    const first = items[0], last = items[items.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault(); last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault(); first?.focus();
    }
  });
  header.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeFocusedSubmenu(event);
  });
  nav.addEventListener('click', event => {
    if (!desktop.matches && event.target.closest('a')) setMenu(false, true);
  });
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
      if (desktop.matches && !item.contains(event.relatedTarget)) setSubmenu(button, false);
    });
  });
  document.addEventListener('click', event => {
    if (header.contains(event.target) || dialog.contains(event.target)) return;
    const focused = toggles.find(button => button.parentElement.contains(document.activeElement));
    closeSubmenus();
    if (focused && desktop.matches) focused.focus();
  });
  if (desktop.addEventListener) desktop.addEventListener('change', reset);
  else desktop.addListener(reset);
})();
