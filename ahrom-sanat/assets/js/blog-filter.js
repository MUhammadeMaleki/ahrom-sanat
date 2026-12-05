/* Progressive enhancement: the URL and server-rendered WordPress query are the source of truth. */
(() => {
  'use strict';
  const main = document.querySelector('.journal-archive');
  if (!main?.querySelector('#journal-catalog .journal-search') || !window.fetch || !window.AbortController || !window.DOMParser || !history.pushState) return;
  let timer, controller, revision = 0, composing = false;
  const catalog = () => main.querySelector('#journal-catalog');
  const field = () => main.querySelector('#journal-search');
  const cancel = () => { clearTimeout(timer); controller?.abort(); revision += 1; catalog()?.removeAttribute('aria-busy'); };
  const safeURL = value => { const url = new URL(value, location.href); if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) throw new Error('Invalid journal URL'); return url; };
  function filterURL(category) {
    const section = catalog();
    const id = category ?? (section.querySelector('input[name=cat]')?.value || '0');
    const term = field().value.trim();
    if (!term) return safeURL(section.querySelector(`.cat-btn[data-category-id="${id}"]`)?.dataset.categoryUrl || section.dataset.indexUrl);
    const url = safeURL(section.dataset.searchUrl);
    url.searchParams.set('s', term); url.searchParams.set('post_type', 'post'); url.searchParams.set('journal_search', '1');
    if (id !== '0') url.searchParams.set('cat', id);
    return url;
  }
  async function navigate(target, mode, category) {
    cancel();
    const request = revision;
    const section = catalog(), status = main.querySelector('#journal-status');
    let url;
    try { url = safeURL(target); } catch { return; }
    controller = new AbortController();
    section.setAttribute('aria-busy', 'true');
    status.classList.add('sr-only'); status.textContent = 'در حال دریافت یادداشت‌ها…';
    try {
      const response = await fetch(url.href, { signal: controller.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } });
      if (!response.ok) throw new Error('Journal request failed');
      const html = await response.text();
      if (request !== revision) return;
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const next = doc.querySelector('#journal-catalog');
      if (!next?.querySelector('.journal-response')) throw new Error('Journal fragment missing');
      const resolved = safeURL(response.url);
      const active = document.activeElement === field();
      const cursor = active ? [field().selectionStart, field().selectionEnd] : null;
      section.replaceWith(document.importNode(next, true));
      document.title = doc.title;
      if (mode !== 'history' && resolved.href !== location.href) history.pushState({ journal: true }, '', resolved.href);
      const updated = catalog(), result = updated.querySelector('.journal-response');
      status.textContent = result.dataset.resultMessage;
      if (mode === 'search') {
        field().focus({ preventScroll: true });
        if (cursor) field().setSelectionRange(...cursor);
      } else if (mode === 'category') {
        updated.querySelector(`.cat-btn[data-category-id="${category}"]`)?.focus({ preventScroll: true });
      } else if (mode === 'page' || mode === 'clear') {
        result.focus({ preventScroll: true }); result.scrollIntoView({ block: 'start', behavior: 'auto' });
      } else if (active) field().focus({ preventScroll: true });
    } catch (error) {
      if (request !== revision || error.name === 'AbortError') return;
      status.classList.remove('sr-only');
      status.textContent = 'دریافت نتیجه ممکن نشد؛ نتایج قبلی تغییر نکردند. ';
      const fallback = document.createElement('a'); fallback.href = url.href; fallback.dataset.journalFallback = 'true'; fallback.textContent = 'باز کردن نسخهٔ ساده'; status.append(fallback);
    } finally {
      if (request === revision) catalog()?.removeAttribute('aria-busy');
    }
  }
  function schedule() {
    cancel();
    if (composing) return;
    timer = setTimeout(() => navigate(filterURL(), 'search'), 300);
  }
  main.addEventListener('compositionstart', event => { if (event.target.id === 'journal-search') { composing = true; cancel(); } });
  main.addEventListener('compositionend', event => { if (event.target.id === 'journal-search') { composing = false; schedule(); } });
  main.addEventListener('input', event => { if (event.target.id === 'journal-search') schedule(); });
  main.addEventListener('submit', event => { if (!event.target.matches('.journal-search')) return; event.preventDefault(); if (!composing) navigate(filterURL(), 'search'); });
  main.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a');
    if (!link || link.target || link.hasAttribute('download') || link.dataset.journalFallback) return;
    if (link.matches('.cat-btn')) { event.preventDefault(); navigate(filterURL(link.dataset.categoryId), 'category', link.dataset.categoryId); }
    else if (link.closest('.pagination-bar')) {
      event.preventDefault();
      const url = safeURL(link.href);
      navigate(field().value.trim() === (url.searchParams.get('s') || '') ? url : filterURL(), 'page');
    } else if (link.closest('.empty-filter-msg')) { event.preventDefault(); navigate(link.href, 'clear'); }
  });
  window.addEventListener('popstate', () => navigate(location.href, 'history'));
})();
