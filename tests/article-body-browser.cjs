const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const errors = []; page.on('pageerror', e => errors.push(e.message));
  const url = name => `http://127.0.0.1:8080/article-body-${name}-ci.html`;
  for (let mask = 0; mask < 8; mask++) {
    await page.goto(url(`mask-${mask}`));
    await expect(page.locator('video')).toHaveCount(mask & 1 ? 1 : 0); await expect(page.locator('audio')).toHaveCount(mask & 2 ? 1 : 0);
    await expect(page.locator('.media-file-box')).toHaveCount(mask & 4 ? 1 : 0); await expect(page.locator('.intro-media-stack')).toHaveCount(mask & 3 ? 1 : 0);
    for (const player of await page.locator('video, audio').all()) { await expect(player).toHaveAttribute('controls', ''); await expect(player).toHaveAttribute('preload', 'none'); assert.equal(await player.evaluate(el => el.autoplay), false); }
  }
  await page.goto(url('rich')); await page.evaluate(() => document.fonts.ready);
  await page.locator('.article-prose img').evaluateAll(els => Promise.all(els.map(async el => { el.loading = 'eager'; await el.decode(); })));
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.locator('.article-prose .is-style-tech-callout')).toHaveCSS('border-inline-start-width', '4px');
  await expect(page.locator('.is-style-tech-callout p:first-child > strong:only-child')).toHaveCSS('color', 'rgb(0, 88, 98)');
  await expect(page.locator('.article-prose h2').first()).toHaveCSS('font-size', '21px');
  await expect(page.locator('.article-prose ul')).toHaveCSS('list-style-type', 'disc'); await expect(page.locator('.article-prose ol')).toHaveCSS('list-style-type', 'decimal');
  await expect(page.locator('.article-prose')).toContainText('SHORTCODE-RENDERED');
  for (const width of [1440, 1025, 1024, 768, 701, 700, 390, 320]) {
    await page.setViewportSize({ width, height: 1000 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Article body overflow ${width}`);
    const card = await page.locator('.fullwidth-article-card').boundingBox(); const header = await page.locator('.post-header-card').boundingBox();
    assert.ok(Math.abs(card.x - header.x) < 1 && Math.abs(card.width - header.width) < 1, 'Full-width article alignment');
    for (const selector of ['video', 'audio', '.media-file-box', '.article-prose .wp-block-image']) { const r = await page.locator(selector).boundingBox(); assert.ok(r.x >= card.x && r.x + r.width <= card.x + card.width, `Contained ${selector} ${width}`); }
    if ([1440, 390].includes(width)) { await page.locator('.article-prose img').scrollIntoViewIfNeeded(); await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))); await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/article-body-${width}.png`, fullPage: true }); }
  }
  // Real decoding/playback of synthetic local files, no external media mock.
  for (const selector of ['video', 'audio']) {
    const player = page.locator(selector); await player.scrollIntoViewIfNeeded();
    await player.evaluate(el => el.play());
    await expect.poll(() => player.evaluate(el => el.currentTime), { timeout: 10000 }).toBeGreaterThan(0);
    const state = await player.evaluate(el => { el.pause(); return { duration: el.duration, error: el.error, ready: el.readyState }; });
    assert.ok(state.duration > 0 && state.ready >= 2 && !state.error, `Playback ${selector}`);
  }
  const fileURL = await page.locator('.media-file-box a').getAttribute('href'); const fileResponse = await page.request.get(fileURL); assert.equal(fileResponse.status(), 200); assert.equal(await fileResponse.text(), 'CI article attachment only.\n');
  await page.locator('.article-prose a').focus(); await expect(page.locator('.article-prose a')).toBeFocused();
  // Chromium also tabs through scrollable code/table containers for keyboard access.
  for (let step = 0; step < 8 && !(await page.locator('.media-file-box a').evaluate(el => el === document.activeElement)); step++) await page.keyboard.press('Tab');
  await expect(page.locator('.media-file-box a')).toBeFocused();
  for (const selector of ['.mf-info strong', '.media-file-box a > span:first-child', '.mv-head > span', '.ma-top > strong', '.article-prose h2', '.article-prose figcaption']) await page.locator(selector).first().evaluate(el => el.textContent = 'LONGUNBROKENCONTENT'.repeat(30));
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long prose/media labels overflow');
  await page.goto(url('empty')); await expect(page.locator('.post-body-section, .fullwidth-article-card, .article-prose, .intro-media-stack, .media-file-box')).toHaveCount(0);
  await page.goto(url('media-only')); await expect(page.locator('video')).toHaveCount(1); await expect(page.locator('video')).not.toHaveAttribute('poster'); await expect(page.locator('.article-prose, audio, .media-file-box')).toHaveCount(0);
  await expect(page.locator('.intro-media-stack')).toHaveCSS('margin-bottom', '0px');
  await page.goto(url('locked')); await expect(page.locator('.post-password-form')).toBeVisible(); await expect(page.locator('video,audio,.media-file-box')).toHaveCount(0); assert.ok(!(await page.locator('main').innerText()).includes('SHORTCODE-RENDERED'));
  await page.goto(url('multipage')); await expect(page.locator('.article-prose')).toContainText('SECOND-PAGE-CONTENT'); await expect(page.locator('.article-page-links')).toBeVisible();
  const noJS = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 900 } }); await noJS.goto(url('rich')); await expect(noJS.locator('video[controls],audio[controls]')).toHaveCount(2); await expect(noJS.locator('.media-file-box a')).toBeVisible();
  await page.goto(url('no-acf')); await expect(page.locator('.article-prose')).toBeVisible(); await expect(page.locator('video,audio,.media-file-box')).toHaveCount(0);
  assert.deepEqual(errors, []); await browser.close(); console.log('Article body: eight optional DOM states, 320–1440 RTL/full-width/editor styles/long text, real video+audio playback and file download, keyboard/no-JS, empty/locked/no-ACF/media-only/multi-page content passed.');
})().catch(error => { console.error(error); process.exit(1); });
