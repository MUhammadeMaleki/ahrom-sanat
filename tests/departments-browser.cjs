const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = []; page.on('pageerror', e => errors.push(e.message));
  await page.goto('http://127.0.0.1:8080/departments-ci.html');
  await page.evaluate(() => document.fonts.ready);
  const cards = page.locator('.dept-horizontal-card');
  await expect(cards).toHaveCount(2);
  await expect(page.locator('#services h2')).toHaveCount(1);
  await expect(page.locator('#services h3')).toHaveCount(2);
  await expect(cards.first().locator('a')).toHaveCount(1);
  await expect(cards.nth(1).locator('a')).toHaveCount(0);
  await expect(cards.first()).toHaveCSS('border-right-color', 'rgb(0, 122, 135)');
  await expect(cards.nth(1)).toHaveCSS('border-left-color', 'rgb(0, 122, 135)');
  assert.notEqual(await cards.first().evaluate(el => getComputedStyle(el).clipPath), await cards.nth(1).evaluate(el => getComputedStyle(el).clipPath));
  for (const width of [1440, 320, 390, 700, 701, 768, 1024, 1025]) {
    await page.setViewportSize({ width, height: 1100 });
    for (let i = 0; i < 2; i++) {
      const card = cards.nth(i), image = card.locator('img');
      await image.scrollIntoViewIfNeeded();
      await image.evaluate(async el => { el.loading = 'eager'; await el.decode(); });
      const media = await card.locator('.dept-media').boundingBox(), copy = await card.locator('.dept-content').boundingBox();
      if (width > 1024) assert.ok(i === 0 ? media.x > copy.x : media.x < copy.x, `Real zigzag failed at ${width}, row ${i}`);
      else assert.ok(copy.y >= media.y + media.height, `Mobile media must precede text: ${width}, row ${i}`);
      const count = await card.locator('.d-spec-box').evaluateAll(nodes => new Set(nodes.map(n => Math.round(n.getBoundingClientRect().x))).size);
      assert.equal(count, width <= 700 ? 1 : 3);
    }
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Department overflow at ${width}`);
    if ([1440, 390, 768].includes(width)) { await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/departments-${width}.png`, fullPage: true }); }
  }
  const link = cards.first().locator('a');
  await page.keyboard.press('Tab'); await link.focus();
  assert.notEqual(await link.evaluate(el => getComputedStyle(el).boxShadow), 'none');
  await page.emulateMedia({ reducedMotion: 'reduce' }); await cards.first().hover();
  await expect(cards.first()).toHaveCSS('transform', 'none');
  await expect(cards.first()).toHaveCSS('transition-duration', '0s');
  for (const selector of ['.dept-badge-tag', '.dept-sub-en', '.dept-description', '.dept-content h3', '.d-spec-box dd bdi', '.dept-processes']) await page.locator(selector).first().evaluate(el => { el.textContent = 'LONGUNBROKENCONTENT'.repeat(12); });
  await page.setViewportSize({ width: 320, height: 1100 });
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long department content overflow');
  await page.goto('http://127.0.0.1:8080/departments-text-ci.html');
  await expect(page.locator('.dept-horizontal-card')).toHaveClass(/is-reversed dept-card--text-only/);
  await expect(page.locator('.dept-media, .dept-specs-grid, .dept-action-row')).toHaveCount(0);
  await page.goto('http://127.0.0.1:8080/departments-empty-ci.html'); await expect(page.locator('#services')).toHaveCount(0);
  const plain = await browser.newPage({ javaScriptEnabled: false }); await plain.goto('http://127.0.0.1:8080/departments-ci.html'); await expect(plain.locator('.dept-horizontal-card')).toHaveCount(2);
  assert.deepEqual(errors, []); await browser.close();
  console.log('Departments: true RTL zigzag, reversed clipping/borders, mobile order, 3/1 specs, dual readiness, focus, reduced-motion, long text and empty/no-JS states passed.');
})().catch(error => { console.error(error); process.exit(1); });
