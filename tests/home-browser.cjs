const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('http://127.0.0.1:8080/home-ci.html');
  await page.evaluate(() => document.fonts.ready);
  const image = page.locator('.cnmg-hero-stage img');
  await image.evaluate(image => image.decode());
  await expect(page.locator('h1')).toHaveCount(1);
  await expect(page.locator('main')).toHaveCount(1);
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.locator('body')).toHaveCSS('background-image', /tool-pattern\.svg/);
  await expect(page.locator('h1 span')).toHaveText('ماشین‌کاری سنگین');
  await expect(page.locator('h1 span')).toHaveCSS('color', 'rgb(0, 122, 135)');
  await expect(image).toHaveAttribute('loading', 'eager');
  await expect(image).toHaveAttribute('fetchpriority', 'high');
  await expect(image).toHaveAttribute('srcset', /\d+w/);
  await expect(image).toHaveAttribute('sizes', /544px/);
  await expect(page.locator('.cnmg-cad-wrapper .as-media-frame__visual')).toHaveCSS('clip-path', /polygon/);
  for (const decoration of await page.locator('.hero-bg-watermark, .cnmg-dashed-outline').all()) await expect(decoration).toHaveAttribute('aria-hidden', 'true');
  await expect(page.locator('.hero-cert-strip li')).toHaveCount(3);
  await expect(page.locator('.metric-tile')).toHaveCount(4);
  await expect(page.locator('.m-num bdi').first()).toHaveCSS('direction', 'ltr');
  await expect(page.locator('.hero-actions a').first()).toHaveAttribute('rel', 'noopener noreferrer');
  await expect(page.locator('.hero-actions a').nth(1)).toHaveAttribute('href', '#services');
  const copy = await page.locator('.hero-copy').boundingBox();
  const media = await page.locator('.cnmg-hero-stage').boundingBox();
  assert.ok(copy.x > media.x && Math.abs(copy.y - media.y) < 200, 'Desktop hero must be copy right/image left.');
  await expect(page.locator('.cnmg-spec-badge')).toHaveCSS('position', 'absolute');
  const checkColumns = async count => {
    const positions = await page.locator('.metric-tile').evaluateAll(nodes => nodes.map(node => Math.round(node.getBoundingClientRect().x)));
    assert.equal(new Set(positions).size, count, `Metric columns should be ${count}.`);
  };
  await checkColumns(4);
  await page.screenshot({ path: 'test-results/home-desktop.png', fullPage: true });
  for (const width of [320, 390, 700, 701, 768, 1024, 1025]) {
    await page.setViewportSize({ width, height: 1100 });
    await image.evaluate(image => image.decode());
    await checkColumns(width <= 700 ? 1 : width <= 1024 ? 2 : 4);
    if (width <= 1024) {
      const copyBox = await page.locator('.hero-copy').boundingBox();
      const mediaBox = await page.locator('.cnmg-hero-stage').boundingBox();
      assert.ok(mediaBox.y >= copyBox.y + copyBox.height, `Stacked hero failed at ${width}.`);
    }
    await expect(page.locator('.cnmg-spec-badge')).toHaveCSS('position', width <= 700 ? 'static' : 'absolute');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Homepage overflow at ${width}.`);
    if (width === 390 || width === 768) {
      await image.scrollIntoViewIfNeeded();
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      await page.evaluate(() => scrollTo(0, 0));
      await page.screenshot({ path: `test-results/home-${width}.png`, fullPage: true });
    }
  }
  await page.setViewportSize({ width: 390, height: 1100 });
  await page.keyboard.press('Tab');
  const primary = page.locator('.hero-actions a').first();
  await primary.focus();
  assert.notEqual(await primary.evaluate(el => getComputedStyle(el).boxShadow), 'none', 'Hero focus ring missing.');
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await primary.hover();
  await expect(primary).toHaveCSS('transform', 'none');
  for (const selector of ['h1', '.hero-tag', '.dim-text', '.cnmg-spec-badge strong', '.cnmg-spec-badge small', '.m-num bdi', '.hero-cert-strip li']) {
    await page.locator(selector).first().evaluate(el => { el.textContent = 'LONGUNBROKENCONTENT'.repeat(12); });
  }
  await page.setViewportSize({ width: 320, height: 1100 });
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long home content overflows.');
  await page.goto('http://127.0.0.1:8080/home-empty-ci.html');
  await expect(page.locator('h1')).toHaveText('صفحه اصلی');
  await expect(page.locator('.hero-grid')).toHaveClass(/text-only/);
  await expect(page.locator('.cnmg-hero-stage, .metrics-band, .hero-actions, .hero-cert-strip')).toHaveCount(0);
  const plain = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 1100 } });
  await plain.goto('http://127.0.0.1:8080/home-ci.html');
  await expect(plain.locator('.hero-actions a')).toHaveCount(2);
  await expect(plain.locator('.metric-tile')).toHaveCount(4);
  assert.deepEqual(errors, [], 'Homepage browser errors.');
  await browser.close();
  console.log('Home hero/metrics: RTL geometry, CAD, native eager image/srcset, 4/2/1 columns, mobile plaque, focus, reduced-motion, long text, empty state and no-JS passed.');
})().catch(error => { console.error(error); process.exit(1); });
