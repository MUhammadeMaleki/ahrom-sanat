const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = []; page.on('pageerror', e => errors.push(e.message));
  await page.goto('http://127.0.0.1:8080/closing-ci.html'); await page.evaluate(() => document.fonts.ready);
  await expect(page.locator('#workflow h2, #cta h2')).toHaveCount(2);
  await expect(page.locator('.wf-step-card h3')).toHaveCount(4);
  assert.deepEqual(await page.locator('.wf-step-num').allTextContents(), ['۰۱', '۰۲', '۰۳', '۰۴']);
  await expect(page.locator('.wf-steps-grid')).toHaveAttribute('role', 'list');
  await expect(page.locator('.workflow-band')).toHaveCSS('border-top-color', 'rgb(0, 122, 135)');
  await expect(page.locator('.photo-cta-box')).toHaveCSS('clip-path', /polygon/);
  await expect(page.locator('.photo-cta-box')).toHaveCSS('min-height', '390px');
  await expect(page.locator('.photo-cta-content h2')).toHaveCSS('color', 'rgb(255, 255, 255)');
  assert.match(await page.locator('.photo-cta-box').evaluate(el => getComputedStyle(el, '::after').backgroundImage), /linear-gradient/);
  const image = page.locator('.photo-cta-bg'); await expect(image).toHaveAttribute('alt', ''); await expect(image).toHaveAttribute('aria-hidden', 'true'); await expect(image).toHaveAttribute('srcset', /\d+w/);
  for (const width of [1440, 320, 390, 700, 768, 1024, 1025]) {
    await page.setViewportSize({ width, height: 1100 }); await image.scrollIntoViewIfNeeded(); await image.evaluate(async el => { el.loading = 'eager'; await el.decode(); });
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    const columns = await page.locator('.wf-step-card').evaluateAll(nodes => new Set(nodes.map(el => Math.round(el.getBoundingClientRect().x))).size); assert.equal(columns, width <= 1024 ? 1 : 4);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Closing overflow at ${width}`);
    if ([1440, 390, 768].includes(width)) { await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/closing-${width}.png`, fullPage: true }); }
  }
  const link = page.locator('.photo-cta-actions a'); await page.keyboard.press('Tab'); await link.focus(); assert.notEqual(await link.evaluate(el => getComputedStyle(el).boxShadow), 'none');
  await link.click(); await expect(page).toHaveURL(/#workflow$/);
  await page.emulateMedia({ reducedMotion: 'reduce' }); await link.hover(); await expect(link).toHaveCSS('transform', 'none');
  for (const selector of ['.wf-step-card h3', '.wf-step-card p', '#home-workflow-title', '.photo-cta-pill', '#home-cta-title', '.photo-cta-content p']) await page.locator(selector).first().evaluate(el => { el.textContent = 'LONGUNBROKENCONTENT'.repeat(12); });
  await page.setViewportSize({ width: 320, height: 1100 }); assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long closing text overflows');
  await page.goto('http://127.0.0.1:8080/closing-text-ci.html'); await expect(page.locator('.wf-step-card')).toHaveCount(1); await expect(page.locator('.wf-step-num')).toHaveText('۰۲'); await expect(page.locator('.photo-cta-box')).toHaveClass(/text-only/); await expect(page.locator('.photo-cta-box')).toHaveCSS('min-height', '0px'); await expect(page.locator('.photo-cta-bg, .photo-cta-actions, .photo-cta-pill')).toHaveCount(0);
  await page.goto('http://127.0.0.1:8080/closing-empty-ci.html'); await expect(page.locator('#workflow, #cta')).toHaveCount(0);
  const plain = await browser.newPage({ javaScriptEnabled: false }); await plain.goto('http://127.0.0.1:8080/closing-ci.html'); await expect(plain.locator('.wf-step-card')).toHaveCount(4); await expect(plain.locator('.photo-cta-actions a')).toHaveCount(1);
  assert.deepEqual(errors, []); await browser.close(); console.log('Closing: 4/1 workflow layout, native photo/overlay/clipping, CTA focus/click, mobile and long text, reduced-motion, partial/text-only/empty and no-JS passed.');
})().catch(error => { console.error(error); process.exit(1); });
