const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = []; page.on('pageerror', e => errors.push(e.message));
  await page.goto('http://127.0.0.1:8080/projects-ci.html'); await page.evaluate(() => document.fonts.ready);
  const cards = page.locator('#projects .project-card');
  await expect(cards).toHaveCount(3); await expect(page.locator('#projects h2')).toHaveCount(1);
  await expect(cards.locator('h3')).toHaveCount(3);
  assert.deepEqual(await cards.locator('.prj-code-badge').allTextContents(), ['PRJ-CI-03', 'PRJ-CI-01', 'PRJ-CI-02']);
  assert.deepEqual(await cards.locator('.prj-meta-mini dt').allTextContents(), ['متریال', 'سختی سطح', 'متریال', 'تلرانس ثبت‌شده', 'متریال', 'تیراژ تحویلی']);
  await expect(page.locator('#projects a')).toHaveCount(3);
  await expect(cards.first().locator('.as-media-frame__visual')).toHaveCSS('clip-path', /polygon/);
  await expect(cards.first().locator('img')).toHaveAttribute('srcset', /\d+w/);
  await expect(cards.first().locator('.prj-code-badge')).toHaveCSS('background-color', 'rgb(0, 122, 135)');
  for (const width of [1440, 320, 390, 700, 768, 1024, 1025]) {
    await page.setViewportSize({ width, height: 1100 });
    for (const image of await cards.locator('img').all()) { await image.scrollIntoViewIfNeeded(); await image.evaluate(async el => { el.loading = 'eager'; await el.decode(); }); await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))); }
    const columns = await cards.evaluateAll(nodes => new Set(nodes.map(el => Math.round(el.getBoundingClientRect().x))).size);
    assert.equal(columns, width <= 1024 ? 1 : 3, `Project columns at ${width}`);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Project overflow at ${width}`);
    if ([1440, 390, 768].includes(width)) { await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/projects-${width}.png`, fullPage: true }); }
  }
  const first = cards.first(), link = first.locator('a');
  await page.keyboard.press('Tab'); await link.focus();
  assert.notEqual(await link.evaluate(el => getComputedStyle(el).boxShadow), 'none');
  await expect(first).toHaveCSS('border-top-color', 'rgb(0, 122, 135)');
  await expect(link).toHaveAttribute('aria-label', /بررسی پرونده فنی پروژه — پروژه/);
  await first.hover(); await expect(first).toHaveCSS('transform', 'matrix(1, 0, 0, 1, 0, -4)');
  await page.emulateMedia({ reducedMotion: 'reduce' }); await expect(first).toHaveCSS('transform', 'none');
  for (const selector of ['.prj-code-badge', '.prj-cat', '.prj-content h3', '.prj-meta-mini dd bdi']) await page.locator(selector).first().evaluate(el => { el.textContent = 'LONGUNBROKENCONTENT'.repeat(12); });
  await page.setViewportSize({ width: 320, height: 1100 }); assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long project content overflow');
  await page.goto('http://127.0.0.1:8080/projects-minimal-ci.html'); await expect(page.locator('.project-card')).toHaveCount(1); await expect(page.locator('.prj-media, .prj-cat')).toHaveCount(0); await expect(page.locator('.prj-code-fallback')).toHaveCount(1);
  await page.goto('http://127.0.0.1:8080/projects-empty-ci.html'); await expect(page.locator('#projects')).toHaveCount(0);
  const plain = await browser.newPage({ javaScriptEnabled: false }); await plain.goto('http://127.0.0.1:8080/projects-ci.html'); await expect(plain.locator('#projects a')).toHaveCount(3);
  assert.deepEqual(errors, []); await browser.close(); console.log('Selected projects: order, 3/1 layout, clipping, native media, custom metadata, unique links/no archive, focus/hover, reduced-motion, long text and empty/no-JS states passed.');
})().catch(error => { console.error(error); process.exit(1); });
