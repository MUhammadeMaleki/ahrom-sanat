/* Gallery only; timeline/comparison are independent enhancements in later tasks. */
(() => {
  document.querySelectorAll('[data-project-gallery]').forEach(gallery => {
    const links = [...gallery.querySelectorAll('[data-gallery-target]')];
    const status = gallery.querySelector('.project-gallery-status');
    const panels = links.map(link => document.getElementById(link.dataset.galleryTarget));
    if (links.length < 2 || !status || panels.some(panel => !panel || !gallery.contains(panel))) return;
    let active = 0, revision = 0;
    links.forEach((link, index) => { link.setAttribute('role', 'button'); link.setAttribute('aria-pressed', String(index === active)); link.removeAttribute('aria-current'); });
    const select = async index => {
      const request = ++revision;
      status.textContent = ''; status.classList.add('sr-only');
      if (index === active) { gallery.removeAttribute('aria-busy'); return; }
      gallery.setAttribute('aria-busy', 'true');
      try {
        let image = panels[index].querySelector('img');
        if (image.complete && !image.naturalWidth) { const retry = image.cloneNode(true); image.replaceWith(retry); image = retry; }
        image.loading = 'eager';
        if (image.decode) await image.decode();
        else if (!image.complete) await new Promise((resolve, reject) => { image.addEventListener('load', resolve, {once:true}); image.addEventListener('error', reject, {once:true}); });
        if (!image.naturalWidth) throw new Error('Image unavailable');
        if (request !== revision) return;
        panels.forEach((panel, i) => { panel.hidden = i !== index; links[i].classList.toggle('active', i === index); links[i].setAttribute('aria-pressed', String(i === index)); });
        active = index;
        status.textContent = `تصویر ${index + 1} از ${links.length} نمایش داده شد.`;
      } catch (_) {
        if (request !== revision) return;
        status.classList.remove('sr-only'); status.textContent = 'بارگذاری تصویر ممکن نشد. ';
        const fallback = document.createElement('a'); fallback.href = links[index].href; fallback.textContent = 'باز کردن فایل تصویر'; status.append(fallback);
      } finally { if (request === revision) gallery.removeAttribute('aria-busy'); }
    };
    links.forEach((link, index) => {
      link.addEventListener('click', event => { if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return; event.preventDefault(); select(index); });
      link.addEventListener('keydown', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        let next;
        const rtl = getComputedStyle(gallery).direction === 'rtl';
        if (event.key === ' ') next = index;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = links.length - 1;
        else if (event.key === 'ArrowLeft') next = (index + (rtl ? 1 : links.length - 1)) % links.length;
        else if (event.key === 'ArrowRight') next = (index + (rtl ? links.length - 1 : 1)) % links.length;
        else return;
        event.preventDefault(); links[next].focus(); select(next);
      });
    });
  });
})();
