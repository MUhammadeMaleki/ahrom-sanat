/* Progressive project gallery, informational timeline and native comparison range. */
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

  document.querySelectorAll('[data-project-narrative]').forEach(zone => {
    const aside = zone.querySelector('.sticky-timeline-aside');
    const track = zone.querySelector('.decor-tl-track');
    const steps = [...zone.querySelectorAll('.decor-step')];
    const boxes = [...zone.querySelectorAll('[data-narrative-box]')];
    if (!aside || !track || !steps.length || !boxes.length) return;
    const header = document.querySelector('[data-site-header]');
    let frame = 0;
    const update = () => {
      frame = 0;
      const rect = zone.getBoundingClientRect();
      const headerStyle = header ? getComputedStyle(header) : null;
      const top = header && headerStyle.position === 'sticky' ? header.offsetHeight + (parseFloat(headerStyle.top) || 0) + 28 : 104;
      zone.style.setProperty('--project-timeline-top', `${top}px`);
      aside.classList.toggle('is-not-sticky', aside.offsetHeight + top + 24 > innerHeight);
      const progress = Math.max(0, Math.min(1, (innerHeight * .5 - rect.top) / Math.max(rect.height, 1)));
      const active = Math.min(steps.length - 1, Math.floor(progress * steps.length));
      steps.forEach((step, index) => {
        step.classList.toggle('is-current', index === active);
        step.classList.toggle('is-passed', index <= active);
      });
      track.style.setProperty('--timeline-progress', String(progress * .9));
      // Reading emphasis is decorative: no focus moves, live announcements or fake completion state.
      const box = boxes.length === 1 ? 0 : progress >= .48 ? 1 : 0;
      boxes.forEach((item, index) => item.classList.toggle('is-in-view', index === box));
    };
    const schedule = () => { if (!frame) frame = requestAnimationFrame(update); };
    addEventListener('scroll', schedule, {passive:true});
    addEventListener('resize', schedule);
    addEventListener('pageshow', schedule);
    if ('ResizeObserver' in window) { const observer = new ResizeObserver(schedule); [zone, aside, header].filter(Boolean).forEach(el => observer.observe(el)); }
    if (document.fonts) document.fonts.ready.then(schedule);
    update();
  });
  document.querySelectorAll('[data-project-comparison]').forEach(comparison => {
    const stage = comparison.querySelector('.ba-stage'), range = comparison.querySelector('.ba-range');
    const line = comparison.querySelector('.ba-split-line'), status = comparison.querySelector('.ba-status'), retry = comparison.querySelector('.ba-retry');
    const figures = [...comparison.querySelectorAll('.ba-figure')];
    if (!stage || !range || !line || !status || !retry || figures.length !== 2) return;
    const number = new Intl.NumberFormat('fa-IR', {useGrouping:false});
    let revision = 0;
    const split = () => {
      const value = Math.max(0, Math.min(100, Number(range.value)));
      stage.style.setProperty('--ba-split', `${value}%`);
      range.setAttribute('aria-valuetext', `${number.format(value)}٪ تصویر قبل، ${number.format(100 - value)}٪ تصویر بعد`);
    };
    range.addEventListener('input', split);
    const degrade = () => {
      stage.classList.remove('is-enhanced'); range.hidden = true; line.hidden = true;
      figures.forEach(figure => { const image = figure.querySelector('img'); figure.classList.toggle('is-unavailable', image.complete && !image.naturalWidth); });
      status.classList.remove('sr-only'); status.textContent = 'بارگذاری تصاویر مقایسه کامل نشد. از پیوند فایل تصاویر یا تلاش دوباره استفاده کنید.';
      retry.hidden = false;
    };
    const watch = image => image.addEventListener('error', degrade);
    figures.forEach(figure => watch(figure.querySelector('img')));
    const prepare = async () => {
      const request = ++revision;
      // Some engines blur a focused button as soon as disabled is set.
      const restoreFocus = document.activeElement === retry;
      retry.disabled = true; comparison.setAttribute('aria-busy', 'true');
      const loaded = await Promise.allSettled(figures.map(async figure => {
        let image = figure.querySelector('img');
        if (image.complete && !image.naturalWidth) { const clone = image.cloneNode(true); image.replaceWith(clone); image = clone; watch(image); }
        image.loading = 'eager';
        if (image.decode) await image.decode();
        else if (!image.complete) await new Promise((resolve,reject) => {image.addEventListener('load',resolve,{once:true});image.addEventListener('error',reject,{once:true});});
        if (!image.naturalWidth) throw new Error('Comparison image unavailable');
      }));
      if (request !== revision) return;
      retry.disabled = false; comparison.removeAttribute('aria-busy');
      if (loaded.some(result => result.status === 'rejected')) { degrade(); return; }
      figures.forEach(figure => figure.classList.remove('is-unavailable'));
      stage.classList.add('is-enhanced'); range.hidden = false; line.hidden = false; retry.hidden = true;
      status.textContent = ''; status.classList.add('sr-only'); split();
      if (restoreFocus && (document.activeElement === retry || document.activeElement === document.body)) range.focus({preventScroll:true});
    };
    retry.addEventListener('click', prepare);
    prepare();
  });
})();
