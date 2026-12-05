const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  fs.mkdirSync('test-results', { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1100 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('http://127.0.0.1:8080/about-ci.html');
  await page.evaluate(() => document.fonts.ready);
  const image = page.locator('#about img');
  await image.evaluate(async image => { image.loading = 'eager'; await image.decode(); });
  await expect(page.locator('#about')).toHaveAttribute('aria-labelledby', 'home-about-title');
  await expect(page.locator('#about h2')).toHaveCount(1);
  await expect(page.locator('#about h2 span')).toHaveCSS('color', 'rgb(0, 122, 135)');
  await expect(page.locator('.as-slot-divider')).toHaveAttribute('aria-hidden', 'true');
  await expect(page.locator('.about-paragraph')).toHaveCount(2);
  await expect(page.locator('.f-stat')).toHaveCount(3);
  await expect(page.locator('.pillar-row')).toHaveCount(2);
  await expect(page.locator('.pillar-badge').first()).toHaveText('01 // R&D');
  await expect(image).toHaveAttribute('srcset', /\d+w/);
  await expect(image).toHaveAttribute('sizes', /522px/);
  await expect(page.locator('.facility-stats-bar')).toHaveCSS('background-color', 'rgb(14, 23, 29)');
  await expect(page.locator('.f-stat dd').first()).toHaveCSS('color', 'rgb(94, 234, 212)');
  await expect(page.locator('.facility-showcase .as-media-frame__visual')).toHaveCSS('clip-path', /polygon/);
  const facility = await page.locator('.facility-showcase').boundingBox();
  const narrative = await page.locator('.about-narrative').boundingBox();
  assert.ok(facility.x > narrative.x, 'RTL desktop facility must be right, narrative left.');
  await page.screenshot({ path: 'test-results/about-desktop.png', fullPage: true });
  for (const width of [320, 390, 700, 701, 768, 1024, 1025]) {
    await page.setViewportSize({ width, height: 1100 });
    await image.evaluate(image => image.decode());
    const columns = await page.locator('.f-stat').evaluateAll(nodes => new Set(nodes.map(node => Math.round(node.getBoundingClientRect().x))).size);
    assert.equal(columns, width <= 700 ? 1 : 3, `Facility stats columns at ${width}.`);
    if (width <= 1024) {
      const top = await page.locator('.facility-showcase').boundingBox();
      const bottom = await page.locator('.about-narrative').boundingBox();
      assert.ok(bottom.y >= top.y + top.height, `About stack order at ${width}.`);
    }
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `About overflow at ${width}.`);
    if (width === 390 || width === 768) {
      await image.scrollIntoViewIfNeeded();
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      await page.evaluate(() => scrollTo(0, 0));
      await page.screenshot({ path: `test-results/about-${width}.png`, fullPage: true });
    }
  }
  for (const selector of ['#about h2', '.about-paragraph', '.f-stat dd bdi', '.f-stat dt', '.pillar-badge', '.pillar-row h3', '.pillar-row p']) {
    await page.locator(selector).first().evaluate(el => { el.textContent = 'UNBROKENLONGCONTENT'.repeat(12); });
  }
  await page.setViewportSize({ width: 320, height: 1100 });
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long about content overflows.');
  await page.goto('http://127.0.0.1:8080/about-text-ci.html');
  await expect(page.locator('.about-grid')).toHaveClass(/text-only/);
  await expect(page.locator('#about h2')).toHaveText('معرفی مجموعه');
  await expect(page.locator('.facility-showcase, .about-pillars')).toHaveCount(0);
  await page.goto('http://127.0.0.1:8080/about-empty-ci.html');
  await expect(page.locator('#about')).toHaveCount(0);
  const plain = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 1100 } });
  await plain.goto('http://127.0.0.1:8080/about-ci.html');
  await expect(plain.locator('.f-stat')).toHaveCount(3);
  await expect(plain.locator('.pillar-row')).toHaveCount(2);
  assert.deepEqual(errors, [], 'About JavaScript errors.');
  await browser.close();
  console.log('About: RTL desktop/mobile layout, 3/1 stats, native image, reference colors/CAD, headings, long content, empty/text-only states and no-JS passed.');
})().catch(error => { console.error(error); process.exit(1); });
