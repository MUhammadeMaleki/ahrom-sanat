const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('http://127.0.0.1:8080/components-ci.html');
  await page.evaluate(() => document.fonts.ready);
  // Full-page screenshots must include offscreen lazy images, not unloaded placeholders.
  await page.locator('img').evaluateAll(async images => {
    images.forEach(image => { image.loading = 'eager'; });
    await Promise.all(images.map(image => image.decode()));
  });
  const primary = page.locator('#ci-buttons .as-button--primary').first();
  const outline = page.locator('#ci-buttons .as-button--outline');
  await expect(primary).toHaveCSS('background-color', 'rgb(0, 122, 135)');
  await expect(primary).toHaveCSS('clip-path', /polygon/);
  await expect(outline).toHaveCSS('background-color', 'rgb(255, 255, 255)');
  await primary.hover();
  await expect(primary).toHaveCSS('background-color', 'rgb(0, 88, 98)');
  await expect(primary).toHaveCSS('transform', 'matrix(1, 0, 0, 1, 0, -2)');
  await primary.focus();
  assert.notEqual(await primary.evaluate(el => getComputedStyle(el).boxShadow), 'none', 'Clipped button focus must remain visible.');
  const native = page.locator('.ci-native-button');
  await native.evaluate(el => { window.componentClicks = 0; el.addEventListener('click', () => window.componentClicks++); });
  await native.focus();
  await page.keyboard.press('Enter');
  await page.keyboard.press('Space');
  assert.equal(await page.evaluate(() => window.componentClicks), 2, 'Native button keyboard semantics failed.');
  await expect(page.locator('#ci-buttons button[disabled]')).toBeDisabled();
  await expect(page.locator('#ci-buttons [aria-disabled="true"]')).not.toHaveAttribute('href');
  await expect(page.locator('.as-section-title')).toHaveCount(1);
  await expect(page.locator('.as-slot-divider')).toHaveAttribute('aria-hidden', 'true');
  await expect(page.locator('.as-slot-divider__slots i')).toHaveCount(3);
  const shapes = await page.locator('#ci-frames .as-media-frame__visual').evaluateAll(nodes => nodes.map(el => getComputedStyle(el).clipPath));
  assert.equal(new Set(shapes).size, 8, 'Frame silhouettes lost their individual tokens.');
  await expect(page.locator('#ci-frames img')).toHaveCount(8);
  await expect(page.locator('#ci-frames img').first()).toHaveAttribute('srcset', /\d+w/);
  const cards = page.locator('#ci-cards .as-card');
  await expect(cards).toHaveCount(3);
  await expect(cards.nth(1).locator('figure')).toHaveCount(0);
  await expect(cards.nth(2).locator('a, figure, dl, .as-card__action')).toHaveCount(0);
  await cards.first().locator('a').focus();
  await expect(cards.first()).toHaveCSS('border-top-color', 'rgb(0, 122, 135)');
  await page.evaluate(() => scrollTo(0, 0));
  await page.screenshot({ path: 'test-results/components-desktop.png', fullPage: true });
  for (const width of [320, 390, 700, 1024]) {
    await page.setViewportSize({ width, height: 1000 });
    // Resizing may select a new srcset candidate. Paint clipped layers in the viewport
    // before a tall full-page capture (Chromium can otherwise omit offscreen layers).
    await page.locator('img').evaluateAll(async images => {
      await Promise.all(images.map(image => image.decode()));
    });
    for (const frame of await page.locator('.as-media-frame').all()) {
      await frame.scrollIntoViewIfNeeded();
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    }
    await page.evaluate(() => scrollTo(0, 0));
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Component overflow at ${width}.`);
    if (width === 390) await page.screenshot({ path: 'test-results/components-mobile.png', fullPage: true });
  }
  await page.locator('.as-section-title').evaluate(el => { el.textContent = 'LONGHEADINGWITHOUTBREAKS'.repeat(10); });
  await page.locator('.as-slot-divider__code').evaluate(el => { el.textContent = 'CADCOORDINATE'.repeat(12); });
  await page.setViewportSize({ width: 320, height: 1000 });
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long heading/CAD code creates overflow.');
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await primary.hover();
  await expect(primary).toHaveCSS('transition-duration', '0s');
  await expect(primary).toHaveCSS('transform', 'none');
  const plain = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 1000 } });
  await plain.goto('http://127.0.0.1:8080/components-ci.html');
  await expect(plain.locator('#ci-buttons a')).toHaveCount(3);
  assert.deepEqual(errors, [], 'Component browser JavaScript errors.');
  await browser.close();
  console.log('Components: geometric variants, focus/hover, keyboard/disabled semantics, 8 frames, native images, empty cards, RTL/mobile overflow, reduced motion and no-JS passed.');
})().catch(error => { console.error(error); process.exit(1); });
