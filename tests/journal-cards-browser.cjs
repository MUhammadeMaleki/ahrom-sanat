const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const errors = []; page.on('pageerror', e => errors.push(e.message));
  // Responsive srcset can change while a previous decode is still pending.
  // Retry readiness, but persistently broken media must still fail the test.
  const imagesReady = async () => expect.poll(() => page.locator('.tpc-image').evaluateAll(els => Promise.all(els.map(async el => {
    el.loading = 'eager'; const source = el.currentSrc;
    try { await el.decode(); return el.complete && el.naturalWidth > 0 && el.currentSrc === source; }
    catch { return false; }
  })).then(ready => ready.every(Boolean))), {timeout:10000,message:'All responsive card images must decode successfully'}).toBe(true);
  for (const filtered of [false, true]) {
    await page.goto(`http://127.0.0.1:8080/journal-cards${filtered ? '-filtered' : ''}-ci.html`); await page.evaluate(() => document.fonts.ready); await imagesReady();
    await expect(page.locator('.tech-post-card')).toHaveCount(7); await expect(page.locator('.tech-post-card h2')).toHaveCount(7); await expect(page.locator('.tpc-footer')).toHaveCount(7);
    await expect(page.locator('.tpc-image').first()).toHaveAttribute('srcset', /\d+w/); await expect(page.locator('.tpc-read-badge').first()).toHaveText('۶ دقیقه');
    const card = page.locator('.tech-post-card').first(); await expect(card).toHaveCSS('clip-path', /polygon/);
    for (const width of [1440, 1025, 1024, 768, 701, 700, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      await imagesReady();
      const spans = await page.locator('.tech-post-card').evaluateAll(els => els.map(el => getComputedStyle(el).gridColumnStart));
      const expected = width <= 1024 ? Array(7).fill('span 1') : filtered ? Array(7).fill('span 4') : [7, 5, 4, 4, 4, 5, 7].map(n => `span ${n}`);
      assert.deepEqual(spans, expected, `Grid spans ${width}, filtered=${filtered}`);
      if (width <= 1024 || filtered) { const columns = await page.locator('.tech-post-card').evaluateAll(els => new Set(els.map(el => Math.round(el.getBoundingClientRect().x))).size); assert.equal(columns, width <= 700 ? 1 : width <= 1024 ? 2 : 3, `Real columns ${width}`); }
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Card overflow ${width}`);
      if (width === 1440 && !filtered) {
        const geometry = await page.locator('.tech-post-card').evaluateAll(els => els.map(el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width }; }));
        assert.ok(Math.abs(geometry[0].y - geometry[1].y) < 1); assert.ok(Math.abs(geometry[3].y - geometry[2].y - 16) < 1, 'Stepped middle card offset');
        for (const index of [0, 6]) { const positions = await page.locator('.tech-post-card').nth(index).evaluate(el => ({ media: el.querySelector('.tpc-media-wrap').getBoundingClientRect().x, body: el.querySelector('.tpc-body').getBoundingClientRect().x })); assert.equal(positions.media > positions.body, index === 0, 'Mirrored feature cards'); }
      }
      if ([1440, 390, 768].includes(width)) {
        // Paint clipped off-screen layers before a tall screenshot.
        for (const el of await page.locator('.tpc-media-wrap').all()) { await el.scrollIntoViewIfNeeded(); await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))); }
        await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/journal-cards-${filtered ? 'filtered' : 'editorial'}-${width}.png`, fullPage: true });
      }
    }
  }
  await page.setViewportSize({ width: 1440, height: 1000 });
  const link = page.locator('.tpc-footer').first(); await link.focus(); assert.notEqual(await link.evaluate(el => getComputedStyle(el).boxShadow), 'none');
  await expect(link).toHaveAccessibleName(/ادامه مطلب و بررسی فنی.*QC27/); await page.keyboard.press('Tab'); await expect(page.locator('.tpc-footer').nth(1)).toBeFocused();
  await page.emulateMedia({ reducedMotion: 'reduce' }); await page.locator('.tech-post-card').nth(3).hover(); await expect(page.locator('.tech-post-card').nth(3)).toHaveCSS('transform', 'none'); await expect(page.locator('.tpc-image').nth(3)).toHaveCSS('transition-duration', '0s');
  for (const selector of ['.tpc-doc-id', '.tpc-cat-chip', '.tpc-body h2', '.tpc-body p', '.tpc-read-badge', '.tpc-date-badge', '.tpc-footer > span']) await page.locator(selector).first().evaluate(el => el.textContent = 'UNBROKENLONGCONTENT'.repeat(20));
  await page.setViewportSize({ width: 320, height: 1000 }); assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long card text overflow');
  await page.goto('http://127.0.0.1:8080/journal-cards-minimal-ci.html'); await expect(page.locator('.tech-post-card.is-text-only')).toHaveCount(1); await expect(page.locator('.tpc-media-wrap, .tpc-read-badge, .tpc-doc-id, .tpc-body p')).toHaveCount(0); await expect(page.locator('.tpc-text-meta time')).toHaveCount(1);
  await page.goto('http://127.0.0.1:8080/journal-cards-empty-ci.html'); await expect(page.locator('.empty-filter-msg')).toContainText('هنوز یادداشتی منتشر نشده است.'); await expect(page.locator('.empty-filter-msg a')).toHaveCount(0);
  await page.goto('http://127.0.0.1:8080/journal-cards-no-match-ci.html'); await expect(page.locator('.empty-filter-msg a')).toBeVisible(); await expect(page.locator('.tech-post-card')).toHaveCount(0);
  const plain = await browser.newPage({ javaScriptEnabled: false }); await plain.goto('http://127.0.0.1:8080/journal-cards-ci.html'); await expect(plain.locator('.tpc-footer')).toHaveCount(7);
  assert.deepEqual(errors, []); await browser.close(); console.log('Journal cards: seven-card/mirrored/stepped geometry, filtered 3/2/1 layout, native images, 320–1440, long text, keyboard/accessibility, reduced motion, no-image and both empty/no-JS states passed.');
})().catch(error => { console.error(error); process.exit(1); });
