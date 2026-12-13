const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  for (const fixture of ['fallback', 'assigned']) {
    await page.goto(`http://127.0.0.1:8080/footer-${fixture}-ci.html`);
    await page.evaluate(() => document.fonts.ready);
    const footer = page.locator('.site-footer');
    await expect(footer).toBeVisible();
    await expect(footer.locator('.footer-grid > *')).toHaveCount(3);
    await expect(footer.locator('nav li')).toHaveCount(4);
    await expect(footer).toHaveCSS('border-top-width', '2px');
    await expect(footer).toHaveCSS('background-color', 'rgb(255, 255, 255)');
    await expect(footer.locator('.footer-value').first()).toHaveCSS('direction', 'ltr');
    await expect(footer.locator('a[href="tel:02166140927"]')).toBeVisible();
    await expect(footer.locator('a[href="tel:+989123044518"]')).toBeVisible();
    await expect(footer.locator('a[href="mailto:info@ahromsanat.ir"]')).toBeVisible();
    const cols = await footer.locator('.footer-grid > *').evaluateAll(nodes => nodes.map(el => el.getBoundingClientRect().width));
    assert.ok(cols[0] > cols[1] && Math.abs(cols[1] - cols[2]) < 2, 'Desktop 1.3/1/1 proportions drifted.');
    await footer.screenshot({ path: `test-results/footer-${fixture}-desktop.png` });
    for (const width of [320, 390, 768, 1024]) {
      await page.setViewportSize({ width, height: 900 });
      await footer.scrollIntoViewIfNeeded();
      const boxes = await footer.locator('.footer-grid > *').evaluateAll(nodes => nodes.map(el => ({ top: el.getBoundingClientRect().top, left: el.getBoundingClientRect().left })));
      assert.ok(boxes[0].top < boxes[1].top && boxes[1].top < boxes[2].top && Math.abs(boxes[0].left - boxes[2].left) < 2, `Footer does not stack at ${width}.`);
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Footer overflow at ${width}.`);
      if (width === 320 || width === 390) await footer.screenshot({ path: `test-results/footer-${fixture}-mobile-${width}.png` });
    }
    // Long administrator-supplied values must wrap, not force a wider viewport.
    await footer.locator('a[href^="mailto:"]').evaluate(el => { el.textContent = 'technical.department.with.a.very.long.name@example-industrial-company.com'; });
    await page.setViewportSize({ width: 320, height: 900 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long email creates overflow.');
    const link = footer.locator('nav a').first();
    await link.focus();
    await expect(link).toBeFocused();
    await expect(link).toHaveCSS('outline-style', 'solid');
    await page.setViewportSize({ width: 1440, height: 900 });
  }
  const plain = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 900 } });
  await plain.goto('http://127.0.0.1:8080/footer-fallback-ci.html');
  await expect(plain.locator('.site-footer nav li')).toHaveCount(4);
  assert.deepEqual(errors, [], 'Footer browser errors.');
  await browser.close();
  console.log('Footer desktop proportions, RTL, mobile stacking, phone/email links, keyboard, long values, no-JS and overflow checks passed.');
})().catch(error => { console.error(error); process.exit(1); });
