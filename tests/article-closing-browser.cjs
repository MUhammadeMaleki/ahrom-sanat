const { chromium, expect } = require('@playwright/test');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.HEADER_BROWSER_EXECUTABLE || undefined });
  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    const errors = []; page.on('pageerror', e => errors.push(e.message));
    const url = name => `http://127.0.0.1:8080/article-closing-${name}-ci.html`;
    await page.goto(url('rich')); await page.evaluate(() => document.fonts.ready);
    await page.locator('.article-cta-section img, .related-grid img').evaluateAll(els => Promise.all(els.map(async el => { el.loading = 'eager'; await el.decode(); })));
    await expect(page.locator('.related-grid .tech-post-card')).toHaveCount(3); await expect(page.locator('.related-grid h3')).toHaveCount(3);
    await expect(page.locator('.related-grid h2')).toHaveCount(0); await expect(page.locator('#article-related-title')).toHaveText('مطالب مرتبط');
    await expect(page.locator('.photo-cta-bg')).toHaveAttribute('alt', ''); await expect(page.locator('.photo-cta-bg')).toHaveAttribute('aria-hidden', 'true'); await expect(page.locator('.photo-cta-bg')).toHaveAttribute('srcset', /\d+w/);
    const ids = await page.locator('[id]').evaluateAll(els => els.map(el => el.id)); assert.equal(new Set(ids).size, ids.length, 'Unique heading/action IDs');
    const ctaLink = page.locator('.article-cta-section .as-button'); await expect(ctaLink).toHaveAccessibleName(/ارتباط با مجموعه و ارسال نقشه/); await expect(ctaLink).toHaveAttribute('href', /page_id=\d+/);
    for (const width of [1440, 1025, 1024, 768, 701, 700, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      const positions = await page.locator('.related-grid .tech-post-card').evaluateAll(els => els.map(el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width }; }));
      assert.equal(new Set(positions.map(r => Math.round(r.x))).size, width > 1024 ? 3 : 1, `Reference three/one columns ${width}`);
      if (width > 1024) assert.ok(positions[0].x > positions[1].x && positions[1].x > positions[2].x, 'RTL card order');
      // Read both rectangles in one frame: scroll anchoring after a resize can
      // otherwise move the viewport between two asynchronous boundingBox calls.
      const { a, b } = await page.evaluate(() => ({
        a: document.querySelector('.fullwidth-article-card').getBoundingClientRect().toJSON(),
        b: document.querySelector('.photo-cta-box').getBoundingClientRect().toJSON(),
      }));
      assert.ok(Math.abs(a.x - b.x) < 1 && Math.abs(a.width - b.width) < 1 && Math.abs(b.y - a.y - a.height - 36) < 1, `CTA alignment/reference 36px gap ${width}: ${JSON.stringify({ a, b })}`);
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `Closing overflow ${width}`);
      if ([1440, 390].includes(width)) { for (const el of await page.locator('.photo-cta-box, .tpc-media-wrap').all()) { await el.scrollIntoViewIfNeeded(); await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))); } await page.evaluate(() => scrollTo(0, 0)); await page.screenshot({ path: `test-results/article-closing-${width}.png`, fullPage: true }); }
    }
    await ctaLink.focus(); await page.keyboard.press('Tab'); await expect(page.locator('.article-archive-link')).toBeFocused(); await page.keyboard.press('Tab'); await expect(page.locator('.related-grid .tpc-footer').first()).toBeFocused();
    await expect(page.locator('.related-grid .tpc-footer').first()).toHaveCSS('box-shadow', /inset/); await expect(page.locator('.related-grid .tpc-footer').first()).toHaveAccessibleName(/ادامه مطلب و بررسی فنی/);
    await page.emulateMedia({ reducedMotion: 'reduce' }); await page.locator('.tech-post-card').first().hover(); await expect(page.locator('.tech-post-card').first()).toHaveCSS('transform', 'none'); await expect(page.locator('.tpc-image').first()).toHaveCSS('transition-duration', '0s');
    for (const selector of ['.photo-cta-pill', '#article-cta-title', '.photo-cta-content p', '.photo-cta-actions .as-button span:first-child', '.tpc-body h3', '.tpc-doc-id', '.tpc-cat-chip', '.article-archive-link span:first-child']) await page.locator(selector).first().evaluate(el => el.textContent = 'LONGUNBROKENCONTENT'.repeat(30));
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Long closing labels overflow');
    await page.goto(url('empty')); await expect(page.locator('.article-cta-section, .related-posts-section')).toHaveCount(0); await expect(page.locator('.article-archive-link')).toBeVisible();
    await page.goto(url('text')); await expect(page.locator('.photo-cta-box--text-only')).toHaveCount(1); await expect(page.locator('.photo-cta-bg, .related-grid')).toHaveCount(0);
    await page.goto(url('no-body')); await expect(page.locator('.post-body-section')).toHaveCount(0); const header = await page.locator('.post-header-card').boundingBox(), cta = await page.locator('.photo-cta-box').boundingBox(); assert.ok(cta.y >= header.y + header.height + 30, 'No-body CTA overlaps header');
    await page.goto(url('locked')); await expect(page.locator('.post-password-form')).toBeVisible(); await expect(page.locator('.article-cta-section, .related-grid')).toHaveCount(0); await expect(page.locator('.article-archive-link')).toBeVisible();
    await page.goto(url('one')); await expect(page.locator('.related-grid .tech-post-card.is-text-only')).toHaveCount(1); await expect(page.locator('.related-grid .tpc-media-wrap')).toHaveCount(0);
    await page.goto(url('no-acf')); await expect(page.locator('.photo-cta-box--text-only')).toHaveCount(1); await expect(page.locator('.related-grid .tech-post-card')).toHaveCount(3);
    const noJS = await browser.newPage({ javaScriptEnabled: false }); await noJS.goto(url('rich')); await expect(noJS.locator('.article-archive-link')).toBeVisible(); await expect(noJS.locator('.tpc-footer')).toHaveCount(3);
    assert.deepEqual(errors, []); console.log('Article closing: shared image/card assets, unique h2/h3/ARIA IDs, reference CTA geometry and 3/1 grid, 320–1440 RTL/long labels, keyboard/reduced motion/no-JS, empty/scarce/locked/no-ACF/no-body layouts passed.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
