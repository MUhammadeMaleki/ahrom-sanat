const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const errors = []; page.on('pageerror', e => errors.push(e.message));
  await page.goto('http://127.0.0.1:8080/article-header-rich-ci.html');
  await page.evaluate(() => document.fonts.ready);
  await page.locator('.article-cover-image').evaluate(el => el.decode());
  await expect(page.locator('main')).toHaveCount(1); await expect(page.locator('h1')).toHaveCount(1);
  await expect(page.locator('.post-doc-code')).toHaveText('ARTICLE // ART-01');
  await expect(page.locator('.post-info-txt')).toContainText('زمان مطالعه: ۶ دقیقه');
  await expect(page.locator('.article-cover-image')).toHaveAttribute('srcset', /\d+w/);
  await expect(page.locator('.cover-insert-frame')).toHaveCSS('clip-path', /polygon/);
  for (const width of [1440, 1025, 1024, 768, 701, 700, 390, 320]) {
    await page.setViewportSize({ width, height: 1000 });
    const outer = await page.locator('.post-header-card').boundingBox();
    const gutter = width <= 700 ? 20 : 32;
    const expectedLeft = Math.max(0, (width - 1280) / 2) + gutter;
    assert.ok(Math.abs(outer.x - expectedLeft) < 1 && Math.abs(width - outer.x - outer.width - expectedLeft) < 1, `Centered reference container/gutters ${width}`);
    const boxes = await page.locator('.hero-info-pane, .hero-cover-pane').evaluateAll(els => els.map(el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width }; }));
    if (width > 1024) { assert.ok(boxes[0].x > boxes[1].x && Math.abs(boxes[0].y - boxes[1].y) < 1, 'RTL desktop columns'); assert.ok(Math.abs(boxes[0].width / boxes[1].width - .96 / 1.04) < .01, 'Reference column ratio'); }
    else { assert.ok(boxes[1].y > boxes[0].y && Math.abs(boxes[0].x - boxes[1].x) < 1, 'Stacked columns'); }
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Header overflow ${width}`);
    if ([1440, 390].includes(width)) { await page.locator('.cover-insert-frame').scrollIntoViewIfNeeded(); await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))); await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/article-header-${width}.png`, fullPage: true }); }
  }
  await page.locator('.article-breadcrumb a').first().focus(); await page.keyboard.press('Tab'); await expect(page.locator('.article-breadcrumb a').nth(1)).toBeFocused();
  for (const selector of ['h1', '.post-doc-code', '.post-info-txt time', '.excerpt-summary-box p', '.cover-top-tag', '.cover-bottom-bar span', '.cover-bottom-bar small', '.article-breadcrumb [aria-current]']) await page.locator(selector).evaluate(el => el.textContent = 'LONGUNBROKENCONTENT'.repeat(30));
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long header text overflow');
  for (const state of ['minimal', 'locked']) {
    await page.goto(`http://127.0.0.1:8080/article-header-${state}-ci.html`);
    await expect(page.locator('.post-header-card.is-text-only')).toHaveCount(1);
    await expect(page.locator('.hero-cover-pane, .excerpt-summary-box, .post-doc-code')).toHaveCount(0);
    if (state === 'locked') { await expect(page.locator('.post-password-form')).toHaveCount(1); assert.ok(!(await page.locator('main').innerText()).includes('SECRET')); }
  }
  const noJS = await browser.newPage({ javaScriptEnabled: false }); await noJS.goto('http://127.0.0.1:8080/article-header-rich-ci.html'); await expect(noJS.locator('.excerpt-summary-box')).toBeVisible();
  assert.deepEqual(errors, []); await browser.close(); console.log('Article header: 320–1440 RTL geometry, native responsive image, metadata, no overflow/long text, keyboard, empty/locked/no-JS states passed.');
})().catch(error => { console.error(error); process.exit(1); });
