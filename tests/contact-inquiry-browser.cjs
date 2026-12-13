/* Real WordPress HTTP: JS/native multipart intake and authenticated private download. */
const {chromium} = require('@playwright/test');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const {url, id} = JSON.parse(fs.readFileSync('test-results/contact-inquiry-route-ci.json', 'utf8'));
const origin = 'http://127.0.0.1:8080';
if (!url.startsWith(origin + '/')) throw new Error('Loopback fixture required.');
const rest = route => `${origin}/?rest_route=/ahrom-sanat/v1/${route}`;
const pdf = Buffer.from('%PDF-1.4\n% Synthetic CI-only attachment\n%%EOF\n');
(async () => {
  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({viewport:{width:1440,height:1000}}), page = await context.newPage();
    const errors = []; page.on('pageerror', e => errors.push(e.message));
    await page.goto(url); await page.locator('[data-inquiry-form]').waitFor();
    assert.equal(await page.locator('.studio-visual-pane').count(), 1);
    assert.equal(await page.locator('h1').count(), 1);
    assert(!(await page.content()).includes('intake@example.test'));
    const cookies = await context.cookies(); const cookie = cookies.find(c => c.name === 'ahrom_inquiry_visitor');
    assert(cookie?.httpOnly && cookie.sameSite === 'Lax');
    for (const width of [1440,1024,768,390,320]) {
      await page.setViewportSize({width,height:1000});
      await page.evaluate(async () => { await document.fonts.ready; await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))); });
      assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `Horizontal overflow at ${width}`);
      const [first, company] = await page.locator('#inquiry-full_name, #inquiry-company').evaluateAll(elements => elements.map(el => el.getBoundingClientRect().toJSON()));
      assert(width <= 700 ? company.y > first.y : Math.abs(first.y-company.y) < 2, `Form grid at ${width}`);
      assert((await page.locator('[type=submit]').boundingBox()).height >= 44);
      if ([1440,390].includes(width)) await page.screenshot({path:`test-results/contact-inquiry-${width}.png`,fullPage:true});
    }
    await page.setViewportSize({width:1024,height:1000});
    const fill = async (target, message = 'CI_ONLY: synthetic request, not customer data.') => {
      await target.locator('#inquiry-full_name').fill('نام آزمون فنی');
      await target.locator('#inquiry-phone').fill('۰۹۱۲۲۲۶۲۱۸۷');
      await target.locator('#inquiry-message').fill(message);
    };
    await fill(page);
    await page.locator('#inquiry-attachment').setInputFiles({name:'drawing.pdf',mimeType:'application/pdf',buffer:pdf});
    assert.equal(await page.locator('[data-file-label]').textContent(), 'drawing.pdf');
    const key = await page.locator('[name=request_key]').inputValue();
    const submitted = page.waitForResponse(r => r.request().method() === 'POST' && r.url().includes('inquiries'));
    await page.locator('[type=submit]').click(); const response = await submitted, result = await response.json();
    assert.equal(response.status(),201); assert(result.ok && result.email_sent && /^[A-F0-9]{12}$/.test(result.reference));
    await page.waitForFunction(() => !document.querySelector('[data-inquiry-form]').hasAttribute('aria-busy'));
    assert.equal(await page.locator('#inquiry-message').inputValue(), '');
    assert.notEqual(await page.locator('[name=request_key]').inputValue(), key);
    assert((await page.locator('.form-status-msg').textContent()).includes(result.reference));
    const token = await (await context.request.get(rest('inquiry-token'))).json();
    const data = {page_id:String(id),request_key:key,inquiry_nonce:token.nonce,full_name:'نام آزمون فنی',phone:'09122262187',message:'Same confirmed request retried'};
    const duplicate = await context.request.post(rest('inquiries'), {multipart:data}); assert.equal(duplicate.status(),200); assert.equal((await duplicate.json()).reference,result.reference);
    const denied = await context.request.get(rest(`inquiry-record&reference=${result.reference}`)); assert.equal(denied.status(),401);
    const invalid = await context.request.post(rest('inquiries'), {multipart:{...data,request_key:crypto.randomUUID(),inquiry_nonce:'wrong'}}); assert.equal(invalid.status(),403);
    const badFile = await context.request.post(rest('inquiries'), {multipart:{...data,request_key:crypto.randomUUID(),attachment:{name:'fake.pdf',mimeType:'application/pdf',buffer:Buffer.from('<?php echo 1;')}}}); assert.equal(badFile.status(),400); assert((await badFile.json()).errors.attachment);
    // Transport failure leaves the user's text and UUID intact for a safe retry.
    await fill(page, 'CI_ONLY network failure input'); const retained = await page.locator('[name=request_key]').inputValue();
    await page.route('**/*', route => route.request().method()==='POST' && route.request().url().includes('inquiries') ? route.abort('failed') : route.continue());
    await page.locator('[type=submit]').click(); await page.waitForFunction(() => !document.querySelector('[data-inquiry-form]').hasAttribute('aria-busy'));
    assert.equal(await page.locator('#inquiry-message').inputValue(), 'CI_ONLY network failure input'); assert.equal(await page.locator('[name=request_key]').inputValue(), retained); await page.unroute('**/*');
    await fill(page, 'CI_MAIL_FAIL: synthetic transport failure');
    const failureResponse = page.waitForResponse(r => r.request().method()==='POST' && r.url().includes('inquiries')); await page.locator('[type=submit]').click(); const failed = await (await failureResponse).json();
    assert(failed.ok && !failed.email_sent && failed.notification_status==='failed');
    await page.waitForFunction(() => !document.querySelector('[data-inquiry-form]').hasAttribute('aria-busy'));
    assert((await page.locator('.form-status-msg').textContent()).includes('در مدیریت سایت موجود است'));
    // No-JS PRG path, including a real uploaded file and opaque feedback URL.
    const native = await browser.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}}), nativePage = await native.newPage(); await nativePage.goto(url); await fill(nativePage, 'CI_ONLY native form request');
    await nativePage.locator('#inquiry-attachment').setInputFiles({name:'native.step',mimeType:'application/step',buffer:Buffer.from('ISO-10303-21;\nEND-ISO-10303-21;')});
    await Promise.all([nativePage.waitForURL(/inquiry_notice=[a-f0-9]{48}/),nativePage.locator('[type=submit]').click()]);
    assert((await nativePage.locator('.form-status-msg').textContent()).includes('درخواست شما در مدیریت سایت ثبت شد'));
    assert(!nativePage.url().includes('0912') && !nativePage.url().includes('CI_ONLY'));
    await native.close();
    // Real admin cookie session, metadata read permission and nonce-protected byte-exact download.
    const admin = await browser.newContext(), adminPage = await admin.newPage(); await adminPage.goto(`${origin}/wp-login.php?redirect_to=${encodeURIComponent(origin+'/wp-admin/index.php')}`);
    await adminPage.locator('#user_login').fill('runner_admin'); await adminPage.locator('#user_pass').fill(process.env.AHROM_CI_ADMIN_PASSWORD);
    await Promise.all([adminPage.waitForURL(/wp-admin/),adminPage.locator('#wp-submit').click()]);
    const nonce = (await (await admin.request.get(`${origin}/wp-admin/admin-ajax.php?action=rest-nonce`)).text()).trim();
    const recordResponse = await admin.request.get(rest(`inquiry-record&reference=${result.reference}`), {headers:{'X-WP-Nonce':nonce}}); assert.equal(recordResponse.status(),200); const record = await recordResponse.json();
    assert.equal(record.file.sha256,require('node:crypto').createHash('sha256').update(pdf).digest('hex')); assert(!('data' in record.file)); assert.equal(record.values.phone,'09122262187');
    await adminPage.goto(`${origin}/wp-admin/post.php?post=${record.id}&action=edit`);
    const link = await adminPage.locator('a[href*="action=ahrom_inquiry_download"]').getAttribute('href'); assert(link);
    const privateFile = await admin.request.get(link); assert.equal(privateFile.status(),200); assert.deepEqual(await privateFile.body(),pdf); assert(privateFile.headers()['content-disposition'].startsWith('attachment;')); assert.equal(privateFile.headers()['x-content-type-options'],'nosniff');
    const anonymousFile = await context.request.get(link); assert.notEqual(anonymousFile.status(),200);
    const badNonceFile = await admin.request.get(link.replace(/_wpnonce=[^&]+/,'_wpnonce=invalid')); assert.equal(badNonceFile.status(),403);
    const publicType = await context.request.get(`${origin}/?rest_route=/wp/v2/ahrom_inquiry/${record.id}`); assert.equal(publicType.status(),404);
    await admin.close(); await context.close(); assert.deepEqual(errors,[]);
    console.log('Inquiry HTTP: responsive RTL 320–1440, real JS/native multipart, private bytes, administrator-only download, nonce, dedupe, error preservation and mail-failure storage passed.');
  } finally { await browser.close(); }
})().catch(error => {console.error(error);process.exit(1);});
