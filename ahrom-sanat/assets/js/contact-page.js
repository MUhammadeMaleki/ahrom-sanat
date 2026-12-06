/* Native POST remains available without JS; enhanced sends preserve input on errors. */
(() => {
  document.querySelectorAll('.faq-list').forEach(list => {
    list.querySelectorAll('details').forEach(item => item.addEventListener('toggle', () => {
      if (item.open) list.querySelectorAll('details').forEach(other => {if (other !== item) other.open=false;});
    }));
  });
  document.querySelectorAll('[data-contact-map]').forEach(canvas => {
    const button=canvas.querySelector('[data-map-load]'), card=canvas.querySelector('.map-pin-card');
    if (!button || !card) return;
    button.hidden=false;
    button.addEventListener('click', () => {
      if (canvas.querySelector('iframe')) return;
      const url=new URL(canvas.dataset.mapUrl);
      if (url.protocol!=='https:' || !['www.google.com','google.com','www.openstreetmap.org','openstreetmap.org'].includes(url.hostname)) return;
      const frame=document.createElement('iframe'); frame.title='نقشه نشانی دفتر مرکزی'; frame.loading='lazy';
      frame.referrerPolicy='strict-origin-when-cross-origin'; frame.setAttribute('sandbox','allow-scripts allow-same-origin allow-popups allow-forms');
      frame.src=url.href; frame.tabIndex=0;
      frame.addEventListener('error', () => {frame.remove();card.hidden=false;button.textContent='تلاش دوباره برای نمایش نقشه';});
      canvas.append(frame);card.hidden=true;frame.focus();
    });
  });
  document.querySelectorAll('[data-inquiry-form]').forEach(form => {
    const submit = form.querySelector('[type=submit]'), status = form.querySelector('.form-status-msg'), file = form.querySelector('[type=file]');
    const remove = form.querySelector('.inquiry-remove-file'), label = form.querySelector('[data-file-label]');
    if (!submit || !status || !file || !remove || !label || submit.disabled) return;
    const defaultLabel = label.textContent; let busy = false;
    const fieldError = (key, message) => {
      const input = form.elements.namedItem(key), error = form.querySelector(`#inquiry-${key}-error`);
      if (input) { if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid'); }
      if (error) { error.textContent = message || ''; error.hidden = !message; }
    };
    const fileChanged = () => {
      const selected = file.files[0]; label.textContent = selected ? selected.name : defaultLabel; remove.hidden = !selected;
      const tooLarge = selected && selected.size > Number(form.dataset.fileLimit); file.setCustomValidity(tooLarge ? 'پیوست بزرگ‌تر از حد مجاز است.' : ''); fieldError('attachment', tooLarge ? 'پیوست بزرگ‌تر از حد مجاز است.' : '');
    };
    file.addEventListener('change', fileChanged);
    remove.addEventListener('click', () => { file.value = ''; fileChanged(); file.focus(); });
    form.addEventListener('input', event => { if (event.target !== file) fieldError(event.target.name, ''); });
    const announce = (message, failed) => { status.textContent = message; status.hidden = false; status.classList.toggle('is-error', failed); status.focus({preventScroll:true}); status.scrollIntoView({block:'nearest'}); };
    form.addEventListener('submit', async event => {
      event.preventDefault(); if (busy) return; if (!form.reportValidity()) return;
      const body = new FormData(form), controls = [...form.elements].map(input => [input,input.disabled]);
      const controller = new AbortController(), timer = setTimeout(() => controller.abort(), 30000);
      busy = true; controls.forEach(([input]) => {input.disabled=true;}); form.setAttribute('aria-busy', 'true'); status.hidden = true;
      ['full_name','company','phone','email','message','attachment'].forEach(key => fieldError(key, ''));
      try {
        const tokenUrl = new URL(form.dataset.tokenEndpoint); tokenUrl.searchParams.set('_', String(Date.now()));
        const tokenResponse = await fetch(tokenUrl, {credentials:'same-origin', cache:'no-store', signal:controller.signal});
        if (!tokenResponse.ok) throw new Error('آماده‌سازی فرم ممکن نشد. دوباره تلاش کنید.');
        const token = await tokenResponse.json(); form.elements.inquiry_nonce.value = token.nonce; body.set('inquiry_nonce', token.nonce);
        const response = await fetch(form.dataset.endpoint, {method:'POST', body, credentials:'same-origin', cache:'no-store', signal:controller.signal});
        const result = await response.json();
        if (!response.ok || !result.ok) {
          Object.entries(result.errors || {}).forEach(([key,value]) => fieldError(key,value));
          announce(result.message || 'ارسال درخواست ممکن نشد. دوباره تلاش کنید.', true);
          const invalid = form.querySelector('[aria-invalid=true]'); if (invalid) {invalid.disabled=false;invalid.focus();} return;
        }
        form.reset(); fileChanged();
        // A new key only follows a confirmed saved result; retries retain the previous key.
        if (crypto.randomUUID) form.elements.request_key.value = crypto.randomUUID();
        else form.elements.request_key.value = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {const r=crypto.getRandomValues(new Uint8Array(1))[0]&15;return(c==='x'?r:(r&3)|8).toString(16);});
        const notification = result.email_sent ? '' : ' اطلاع‌رسانی ایمیلی هنوز تأیید نشده است؛ درخواست در مدیریت سایت موجود است.';
        announce(`${result.message} کد پیگیری: ${result.reference}.${notification}`, false);
      } catch (_) { announce('ارتباط با سرور کامل نشد. اطلاعات فرم حفظ شده است؛ دوباره تلاش کنید.', true); }
      finally { clearTimeout(timer); busy = false; controls.forEach(([input,disabled]) => {input.disabled=disabled;}); form.removeAttribute('aria-busy'); }
    });
  });
})();
